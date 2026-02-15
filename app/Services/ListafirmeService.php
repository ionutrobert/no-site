<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;

class ListafirmeService
{
    /**
     * Search for firms on listafirme.ro and parse the results.
     */
    public function search(string $term): array
    {
        $response = Http::withoutVerifying()
            ->withHeaders([
                'Referer' => 'https://www.listafirme.ro/',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->get('https://www.listafirme.ro/search.asp', [
                'src' => $term,
            ]);

        if ($response->failed()) {
            return [];
        }

        return $this->parseResults($response->body());
    }

    /**
     * Fetch detailed information from a firm's profile page.
     */
    public function getProfileDetails(string $url): array
    {
        if (!str_starts_with($url, 'http')) {
            $url = 'https://www.listafirme.ro' . (str_starts_with($url, '/') ? '' : '/') . $url;
        }

        $response = Http::withoutVerifying()
            ->withHeaders([
                'Referer' => 'https://www.listafirme.ro/',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->get($url);

        if ($response->failed()) {
            return [];
        }

        $crawler = new Crawler($response->body());
        $details = [];

        // 1. Status Detection (Radiata / Dizolvata)
        if (str_contains($response->body(), 'Radiată') || str_contains($response->body(), 'Dizolvată')) {
            $details['status'] = 'closed';
        }

        // 2. Extract identification data
        $crawler->filter('table tr')->each(function (Crawler $row) use (&$details) {
            $cells = $row->filter('td');
            if ($cells->count() >= 2) {
                $label = trim($cells->first()->text());
                $value = trim($cells->last()->text());

                if (str_contains($label, 'CUI')) {
                    $details['cui'] = preg_replace('/[^0-9]/', '', $value);
                } elseif (str_contains($label, 'Data înființării')) {
                    $details['founded_at'] = $value;
                }
            }
        });

        // 3. Extract Activity Description (CAEN description) - more robust
        $caenHeaderText = $crawler->filter('td:contains("Obiect Activitate"), td:contains("Activitate preponderenta")')->each(function (Crawler $node) {
            return $node->text();
        });

        if (!empty($caenHeaderText)) {
            $crawler->filter('td')->each(function (Crawler $cell) use (&$details) {
                $text = $cell->text();
                if (str_contains($text, 'Obiect Activitate') || str_contains($text, 'CAEN')) {
                    $val = trim($cell->nextAll()->filter('td')->first()->text(''));
                    if (!empty($val) && strlen($val) > 10) {
                        $details['activity_description'] = $val;
                    }
                }
            });
        }

        // 4. Extract Legal Representatives (Administrators)
        $admins = [];
        // Look for rows in tables that contain "ADMINISTRATORI"
        $crawler->filter('table tr')->each(function (Crawler $row) use (&$admins) {
            $text = $row->text();
            if (str_contains($text, 'ADMINISTRATOR') || str_contains($text, 'Asociat')) {
                // The name is usually in the same row or child
                $row->filter('td')->each(function (Crawler $td) use (&$admins) {
                    $t = trim($td->text());
                    if (strlen($t) > 3 && !is_numeric($t) && !str_contains($t, 'ADMINISTRATOR')) {
                        $admins[] = $t;
                    }
                });
            }
        });

        if (empty($admins)) {
            $crawler->filter('div#headerPersoaneConducere + div table tr')->each(function (Crawler $row) use (&$admins) {
                $admins[] = trim($row->text());
            });
        }
        $details['legal_representatives'] = implode(', ', array_unique(array_filter($admins)));

        // 5. Extract Financial Summary - More Robust
        $financials = [];
        $finTable = $crawler->filter('div#bilant table, #bilant + div table, div:contains("Informații financiare") + div table')->first();

        if ($finTable->count() === 0) {
            // Fallback: look for table with "Anul" and "Cifra de afaceri"
            $crawler->filter('table')->each(function (Crawler $table) use (&$finTable) {
                if (str_contains($table->text(), 'Cifra de afaceri') && str_contains($table->text(), 'Profit')) {
                    $finTable = $table;
                }
            });
        }

        if ($finTable && $finTable->count() > 0) {
            $finTable->filter('tr')->each(function (Crawler $row) use (&$financials) {
                $cells = $row->filter('td');
                if ($cells->count() >= 4) {
                    $year = trim($cells->eq(0)->text());
                    if (is_numeric($year) && $year > 2000) {
                        $financials[] = [
                            'year' => $year,
                            'turnover' => $this->cleanFinancialValue($cells->eq(1)->text()),
                            'profit' => $this->cleanFinancialValue($cells->eq(2)->text()),
                            'employees' => trim($cells->eq(3)->text()),
                        ];
                    }
                }
            });
        }
        $details['financial_summary'] = array_slice($financials, 0, 8);

        // 6. Capture CAEN code
        $crawler->filter('td')->each(function (Crawler $cell) use (&$details) {
            if (str_contains($cell->text(), 'Cod CAEN preponderent')) {
                $valueNode = $cell->nextAll()->filter('td')->first();
                if ($valueNode->count() > 0) {
                    $details['caen'] = trim($valueNode->text());
                }
            }
        });

        // 7. Contact Info (Phone/Email) from profile
        $crawler->filter('td')->each(function (Crawler $cell) use (&$details) {
            $text = $cell->text();
            if (str_contains($text, 'Telefon')) {
                $details['phone'] = trim($cell->nextAll()->filter('td')->first()->text(''));
            }
            if (str_contains($text, 'Email')) {
                $details['email'] = trim($cell->nextAll()->filter('td')->first()->text(''));
            }
        });

        return array_filter($details);
    }

    /**
     * Parse the HTML results from listafirme.ro
     */
    protected function parseResults(string $html): array
    {
        $crawler = new Crawler($html);
        $results = [];

        $crawler->filter('table.table tr, table tr')->each(function (Crawler $row) use (&$results) {
            $cells = $row->filter('td');
            if ($cells->count() < 2) return;

            // Filter out junk
            $rowText = $row->text();
            if (str_contains($rowText, 'firme pe pagin') || str_contains($rowText, 'Total:')) {
                return;
            }

            $nameLink = $row->filter('td a')->first();
            if ($nameLink->count() === 0) return;

            $name = $nameLink->attr('title') ?? $nameLink->text();
            if (empty($name) || strlen($name) < 3 || is_numeric($name)) return;

            // Extract CUI and RegCom from title or name text
            // Pattern: CUI 1234567 or J40/123/2020
            $cui = null;
            $regCom = null;
            $fullText = $row->text() . ' ' . ($nameLink->attr('title') ?? '');

            if (preg_match('/CUI\s*(\d+)/i', $fullText, $matches)) {
                $cui = $matches[1];
            }

            if (preg_match('/[JFC]\d{2}\/\d+\/\d{4}/i', $fullText, $matches)) {
                $regCom = $matches[0];
            }

            // Detect status: Strikethrough <s> or </s> implies closed
            $isClosed = $nameLink->filter('s')->count() > 0 || str_contains($nameLink->html(), '<s>');

            $profileUrl = $nameLink->attr('href');
            $addressNode = $row->filter('div.small.text-muted');
            $address = $addressNode->count() > 0 ? $addressNode->text() : '';

            $contactCell = $cells->last();

            $hasWebsite = $contactCell->filter('i.fa-globe, i.fa-link, img[src*="globe"], img[src*="www."], img[src*="site"], [title*="web"], [title*="website"], [title*="WWW"]')->count() > 0;
            $hasEmail = $contactCell->filter('i.fa-envelope, i.fa-at, img[src*="envelope"], img[src*="ema"], img[src*="mail"], img[src*="at."], [title*="Email"], [title*="Contact"], [title*="Mail"]')->count() > 0;
            $hasPhone = $contactCell->filter('i.fa-phone, i.fa-mobile, img[src*="phone"], img[src*="tel"], img[src*="mobil"], [title*="Telefon"], [title*="Mobil"], [title*="Tel"]')->count() > 0;

            $results[] = [
                'name' => trim($name),
                'cui' => $cui,
                'reg_com' => $regCom,
                'profile_url' => $profileUrl,
                'location' => trim($address),
                'has_website' => $hasWebsite,
                'status' => $isClosed ? 'closed' : 'active',
                'contacts' => [
                    'email' => $hasEmail,
                    'phone' => $hasPhone,
                ],
                'source' => 'listafirme',
            ];
        });

        return $results;
    }
    protected function cleanFinancialValue($val): string
    {
        $clean = preg_replace('/[^0-9-]/', '', $val);
        if (is_numeric($clean)) {
            return number_format((float)$clean, 0, '.', ',');
        }
        return $val;
    }
}
