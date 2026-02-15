<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class TotalFirmeService
{
    public function getDetails(string $firmName, string $cui): array
    {
        // Try multiple URL patterns since firm name may or may not include legal form
        $baseSlug = Str::slug($firmName);
        $suffixes = ['srl', 'sa', 's-a', 'pfa', 'ii', 's-r-l'];

        $urlsToTry = [
            "https://www.totalfirme.ro/{$baseSlug}-{$cui}", // mlnoffice-33274428
        ];

        // Add versions with legal form suffixes if not already in the name
        $lowerName = mb_strtolower($firmName);
        $hasLegalForm = false;
        foreach ($suffixes as $suffix) {
            if (str_contains($lowerName, ' ' . $suffix) || str_ends_with($lowerName, $suffix)) {
                $hasLegalForm = true;
                break;
            }
        }

        if (!$hasLegalForm) {
            // Try adding common legal forms
            $urlsToTry[] = "https://www.totalfirme.ro/{$baseSlug}-srl-{$cui}";
            $urlsToTry[] = "https://www.totalfirme.ro/{$baseSlug}-sa-{$cui}";
        }

        $response = null;
        $finalUrl = '';

        foreach ($urlsToTry as $url) {
            Log::info("TotalFirme trying: " . $url);

            $attempt = Http::withoutVerifying()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'ro-RO,ro;q=0.9,en-US;q=0.8,en;q=0.7',
                    'Referer' => 'https://www.totalfirme.ro/',
                ])
                ->timeout(15)
                ->get($url);

            if ($attempt->successful() && !str_contains($attempt->body(), 'Not Found') && strlen($attempt->body()) > 10000) {
                $response = $attempt;
                $finalUrl = $url;
                break;
            }
        }

        if (!$response) {
            Log::warning("TotalFirme: All URL patterns failed for {$firmName} ({$cui})");
            return [];
        }

        Log::info("TotalFirme: Success with URL: {$finalUrl}");

        $crawler = new Crawler($response->body());
        $details = [];

        // 1. Detect Status (Radiata / Inactiva)
        $statusNode = $crawler->filter('span:contains("Radiată"), span:contains("Dizolvată"), span:contains("Inactivă")');
        if ($statusNode->count() > 0) {
            $details['status'] = 'closed';
        }

        // 2. Object of Activity (CAEN) - It's usually a <p> or <div> containing "Obiect de activitate:"
        try {
            $activityText = $crawler->filter('p:contains("Obiect de activitate")')->text('');
            if (empty($activityText)) {
                $activityText = $crawler->filter('div:contains("Obiect de activitate")')->last()->text('');
            }
            if (!empty($activityText)) {
                $details['activity_description'] = trim(str_replace('Obiect de activitate:', '', $activityText));
            }
        } catch (\Exception $e) {
        }

        // 3. Financial indicators table
        $financials = [];
        // The table is usually .table-striped or just .table
        $crawler->filter('table tr')->each(function (Crawler $row) use (&$financials) {
            $cells = $row->filter('td, th');
            if ($cells->count() >= 4) {
                $year = trim($cells->eq(0)->text());
                if (is_numeric($year)) {
                    $financials[] = [
                        'year' => $year,
                        'turnover' => trim($cells->eq(1)->text()),
                        'profit' => trim($cells->eq(2)->text()),
                        'employees' => trim($cells->eq($cells->count() - 1)->text()), // Staff is usually last
                    ];
                }
            }
        });

        // 4. Fallback for the latest year summary cards (visible in user screenshot)
        if (empty($financials)) {
            $summaryDiv = $crawler->filter('div:contains("Indicatori financiari")')->last();
            if ($summaryDiv->count() > 0) {
                $latestText = $summaryDiv->text('');
                preg_match('/Indicatori financiari (\d{4})/', $latestText, $matches);
                $year = $matches[1] ?? null;

                if ($year) {
                    $turnover = $summaryDiv->filter('p:contains("Cifră de afaceri")')->text('');
                    $profit = $summaryDiv->filter('p:contains("Profit")')->text('');
                    $employees = $summaryDiv->filter('p:contains("Număr angajați")')->text('');

                    $financials[] = [
                        'year' => $year,
                        'turnover' => trim(explode(':', $turnover)[1] ?? $turnover),
                        'profit' => trim(explode(':', $profit)[1] ?? $profit),
                        'employees' => trim(explode(':', $employees)[1] ?? $employees),
                    ];
                }
            }
        }

        $details['financial_summary'] = $financials;

        // 5. Phone Number Fallback
        $phoneNode = $crawler->filter('a[href^="tel:"]');
        if ($phoneNode->count() > 0) {
            $details['phone'] = trim(str_replace('tel:', '', $phoneNode->first()->attr('href')));
        }

        return $details;
    }
}
