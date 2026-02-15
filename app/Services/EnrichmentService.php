<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use phpWhois\Whois;

class EnrichmentService
{
    public function checkUrl(string $url): bool
    {
        try {
            $response = Http::timeout(5)->head($url);
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getDomainAge(string $url): ?int
    {
        // Placeholder for WHOIS logic
        // If we can't install a whois library, we might use an external API or skip.
        return null;
    }

    public function calculateScore(array $data): int
    {
        // Closed firms are useless as leads
        if (($data['status'] ?? 'active') === 'closed') {
            return 0;
        }

        $score = 0;

        // Base Score: No website is our primary target
        if (!($data['has_website'] ?? false)) {
            $score += 6;
        }

        // Age Factor: Newer firms are often better leads (higher growth potential/less set in ways)
        $foundedAt = $data['founded_at'] ?? null;
        if ($foundedAt) {
            try {
                $year = (int) substr($foundedAt, 0, 4);
                $age = date('Y') - $year;

                if ($age <= 2) {
                    $score += 3;
                } elseif ($age <= 5) {
                    $score += 2;
                } else {
                    $score += 1;
                }
            } catch (\Exception $e) {
                // Ignore parsing errors
            }
        }

        // Contact Presence: Having email/phone but no site is a "Gold Mine"
        $contacts = $data['contacts_json'] ?? [];
        if (!empty($contacts['email']) || !empty($contacts['phone']) || !empty($data['email']) || !empty($data['phone'])) {
            $score += 2;
        }

        // Financial Strength: Higher turnover = better potential client
        if (!empty($data['financial_summary'])) {
            $latest = $data['financial_summary'][0] ?? null;
            if ($latest && isset($latest['turnover'])) {
                $turnover = (float) str_replace([' ', '.'], '', $latest['turnover']);
                if ($turnover > 100000) {
                    $score += 1;
                }
            }
        }

        // Legal Risk: Too many court cases is a red flag
        if (!empty($data['legal_records']) && count($data['legal_records']) > 5) {
            $score -= 2;
        }

        return max(0, min(10, $score));
    }
}
