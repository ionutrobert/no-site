<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class TargetareService
{
    /**
     * Get firm details from Targetare.ro using multiple slug variations.
     */
    public function getDetails(string $name, string $cui): array
    {
        $variations = $this->getNameVariations($name);

        foreach ($variations as $slug) {
            $url = "https://targetare.ro/{$cui}/{$slug}";
            Log::info("Targetare Service attempting: " . $url);

            try {
                $response = Http::withoutVerifying()
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
                        'Accept-Language' => 'ro-RO,ro;q=0.9,en-US;q=0.8,en;q=0.7',
                        'Cache-Control' => 'max-age=0',
                        'Sec-Ch-Ua' => '"Chromium";v="122", "Not(A:Brand";v="24", "Google Chrome";v="122"',
                        'Sec-Ch-Ua-Mobile' => '?0',
                        'Sec-Ch-Ua-Platform' => '"Windows"',
                        'Sec-Fetch-Dest' => 'document',
                        'Sec-Fetch-Mode' => 'navigate',
                        'Sec-Fetch-Site' => 'none',
                        'Sec-Fetch-User' => '?1',
                        'Upgrade-Insecure-Requests' => '1',
                    ])
                    ->timeout(15)
                    ->get($url);

                if ($response->successful()) {
                    $html = $response->body();
                    Log::info("Targetare Response Success for $slug. Length: " . strlen($html));
                    if (str_contains($html, '__NEXT_DATA__')) {
                        $data = $this->extractFromJson($html, $cui);
                        if (!empty($data)) return $data;
                    } else {
                        Log::warning("Targetare: __NEXT_DATA__ not found in HTML for $slug");
                    }
                } else {
                    Log::warning("Targetare Response Failed (" . $response->status() . ") for $slug");
                }
            } catch (\Exception $e) {
                Log::error("Targetare Error for $slug: " . $e->getMessage());
            }
        }

        return [];
    }

    protected function getNameVariations(string $name): array
    {
        $name = mb_strtoupper($name);
        $slugs = [];

        // 1. Standard slug
        $slugs[] = Str::slug($name);

        // 2. Cleaned slug (remove S.R.L., S.A. etc and dots)
        $clean = str_replace(['S.R.L.', 'SRL', 'S.A.', 'SA', 'P.F.A.', 'PFA', '.'], '', $name);
        $slugs[] = Str::slug(trim($clean));

        // 3. Remove S.R.L but keep it as "srl" instead of "s-r-l"
        $withSrl = str_replace(['S.R.L.', 'S.R.L'], 'SRL', $name);
        $slugs[] = Str::slug($withSrl);

        return array_unique($slugs);
    }

    protected function extractFromJson(string $html, string $cui): array
    {
        if (!preg_match('/<script id="__NEXT_DATA__" type="application\/json">(.*?)<\/script>/s', $html, $matches)) {
            return [];
        }

        try {
            $json = json_decode($matches[1], true);
            $apollo = $json['props']['pageProps']['__APOLLO_STATE__'] ?? [];

            $rootQuery = $apollo['ROOT_QUERY'] ?? [];
            $companyRef = null;

            foreach ($rootQuery as $key => $value) {
                if (str_contains($key, 'company(') && str_contains($key, $cui)) {
                    $companyRef = $value;
                    break;
                }
            }

            // Secondary search for any key that looks like a company lookup for this CUI
            if (!$companyRef) {
                foreach ($rootQuery as $key => $value) {
                    if (str_contains($key, 'taxId') && str_contains($key, $cui)) {
                        $companyRef = $value;
                        break;
                    }
                }
            }

            if (!$companyRef && isset($apollo['ROOT_QUERY'])) {
                foreach ($apollo as $key => $value) {
                    if (str_starts_with($key, 'Company:')) {
                        $companyRef = ['__ref' => $key];
                        break;
                    }
                }
            }

            if (!$companyRef) {
                // Last ditch effort: search all keys in apollo for one that matches "Company:ID" or similar
                foreach ($apollo as $key => $value) {
                    if ((str_starts_with($key, 'Company:') || str_starts_with($key, 'Firm:')) && (str_contains($key, $cui) || (isset($value['taxId']) && $value['taxId'] == $cui))) {
                        $companyRef = ['__ref' => $key];
                        break;
                    }
                }
            }

            if (!$companyRef) {
                Log::warning("Targetare: Could not find company reference in Apollo state for CUI $cui");
                return [];
            }

            $node = $this->resolveReferences($companyRef, $apollo);
            return $this->parseCompanyData($node);
        } catch (\Exception $e) {
            Log::error("Targetare Extraction Error: " . $e->getMessage());
            return [];
        }
    }

    protected function resolveReferences($node, array $apollo)
    {
        if (!is_array($node)) return $node;

        if (isset($node['__ref'])) {
            $key = $node['__ref'];
            if (isset($apollo[$key])) {
                return $this->resolveReferences($apollo[$key], $apollo);
            }
            return null;
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->resolveReferences($value, $apollo);
            }
        }

        return $node;
    }

    protected function parseCompanyData(array $data): array
    {
        $details = [];

        $details['name'] = $data['companyName'] ?? null;
        $details['status'] = (isset($data['status']) && ($data['status'] === 'functiune' || $data['status'] === 'active')) ? 'active' : 'closed';
        $details['reg_com'] = $data['companyId'] ?? null;
        $details['cui'] = $data['taxId'] ?? null;
        $details['address'] = $data['fullAddress'] ?? null;
        $details['city'] = $data['locality'] ?? null;
        $details['county'] = $data['county'] ?? null;
        $details['founded_at'] = isset($data['foundingYear']) ? (string)$data['foundingYear'] : null;

        // Contact Info
        $details['phone'] = $data['primaryPhone'] ?? null;
        if ($details['phone'] && str_contains($details['phone'], '*')) {
            $details['phone'] = null;
        }

        $details['email'] = $data['primaryEmail'] ?? null;
        if ($details['email'] && str_contains($details['email'], '*')) {
            $details['email'] = null;
        }

        // Representatives and Stakeholders
        $reps = [];

        // 1. Legal Representatives
        if (!empty($data['legalRepresentative']) && is_array($data['legalRepresentative'])) {
            foreach ($data['legalRepresentative'] as $name) {
                $reps[] = [
                    'name' => $name,
                    'role' => 'Administrator / Reprezentant Legal',
                    'source' => 'targetare'
                ];
            }
        }

        // 2. Founders / Associates
        if (!empty($data['founders']) && is_array($data['founders'])) {
            foreach ($data['founders'] as $name) {
                $reps[] = [
                    'name' => $name,
                    'role' => 'Fondator / Asociat',
                    'source' => 'targetare'
                ];
            }
        }

        if (!empty($data['associates']) && is_array($data['associates'])) {
            foreach ($data['associates'] as $name) {
                $reps[] = [
                    'name' => $name,
                    'role' => 'Asociat',
                    'source' => 'targetare'
                ];
            }
        }

        // 3. Fallback to specific Administrator field if it exists
        if (empty($reps) && !empty($data['administrator'])) {
            $reps[] = [
                'name' => $data['administrator'],
                'role' => 'Administrator',
                'source' => 'targetare'
            ];
        }

        if (!empty($reps)) {
            $details['representatives_json'] = $reps;
        }

        // CAEN
        if (!empty($data['caen']) && is_array($data['caen'])) {
            // Usually the last element is the most specific
            $caenLine = end($data['caen']);
            if (preg_match('/^(\d+)\s*-\s*(.*)$/', $caenLine, $m)) {
                $details['caen'] = $m[1];
                $details['activity_description'] = $m[2];
            } else {
                $details['activity_description'] = $caenLine;
            }
        }

        // Financials - Ensure we get all available years
        $financials = [];
        $finData = $data['financialData'] ?? $data['financials'] ?? $data['balanceSheets'] ?? [];

        if (!empty($finData) && is_array($finData)) {
            // The JSON contains an array of years. We want them in descending order.
            $rawFinancials = $finData;
            usort($rawFinancials, fn($a, $b) => ($b['year'] ?? 0) <=> ($a['year'] ?? 0));

            foreach ($rawFinancials as $f) {
                // Determine employee count with multiple fallbacks
                $empCount = $f['employee'] ?? $f['employees'] ?? $f['employeeCount'] ?? $f['avgEmployee'] ?? 0;

                $financials[] = [
                    'year' => $f['year'] ?? null,
                    'turnover' => $this->formatMoney($f['turnover'] ?? $f['income'] ?? 0),
                    'profit' => $this->formatMoney($f['netProfit'] ?? $f['profit'] ?? $f['netIncome'] ?? 0),
                    'employees' => $empCount,
                    'debt' => $this->formatMoney($f['debt'] ?? $f['datorii'] ?? 0),
                    'assets' => $this->formatMoney($f['fixedAssets'] ?? $f['mijloaceFixe'] ?? 0),
                    'liquidity' => $this->formatMoney($f['liquidity'] ?? $f['lichiditati'] ?? 0),
                ];
            }
        }
        $details['financial_summary'] = $financials;

        // Extract Administrator unmasked if available in secondary apollo nodes
        if (empty($reps) && !empty($apollo)) {
            // Look for any node in apollo that has 'name' and no asterisks
            foreach ($apollo as $nodeKey => $nodeVal) {
                if (is_array($nodeVal) && isset($nodeVal['name']) && is_string($nodeVal['name'])) {
                    $n = $nodeVal['name'];
                    if (strlen($n) > 5 && !str_contains($n, '*') && preg_match('/^[A-Z\s]+$/i', $n)) {
                        // Likely a person name
                        $reps[] = ['name' => $n, 'role' => 'Administrator / Stakeholder', 'source' => 'targetare-deep'];
                    }
                }
            }
            if (!empty($reps)) {
                $details['representatives_json'] = array_slice($reps, 0, 3);
            }
        }

        // Logging for debug
        if (empty($financials)) {
            Log::warning("No financials found for " . ($data['companyName'] ?? 'unknown') . " in Targetare data.");
        }

        // Websites
        if (!empty($data['websitesData']) && is_array($data['websitesData'])) {
            $details['website_url'] = $data['websitesData'][0]['domain'] ?? null;
        }

        // Court Cases
        if (!empty($data['courtCases']) && is_array($data['courtCases'])) {
            $details['legal_records'] = array_map(function ($case) {
                return [
                    'source' => 'targetare',
                    'title' => $case['title'] ?? 'Court Case',
                    'status' => $case['status'] ?? null,
                    'date' => $case['date'] ?? null,
                ];
            }, $data['courtCases']);
        }

        return array_filter($details);
    }

    protected function formatMoney($val): string
    {
        if (!is_numeric($val)) return (string)$val;
        return number_format($val, 0, '.', ',');
    }
}
