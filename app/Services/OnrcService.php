<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use Illuminate\Support\Facades\Log;

class OnrcService
{
    /**
     * Fetch firm details from ONRC (Oficiul Național al Registrului Comerțului)
     * This is the official Romanian Trade Register - most reliable source
     */
    public function getFirmDetails(string $cui): array
    {
        $cui = preg_replace('/[^0-9]/', '', $cui);
        if (empty($cui)) return [];

        try {
            // ONRC search endpoint
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9',
                    'Referer' => 'https://www.onrc.ro/',
                ])
                ->timeout(30)
                ->get('https://www.onrc.ro/index.php/ro/cautare-firme', [
                    'cui' => $cui,
                ]);

            if ($response->failed()) {
                Log::error("ONRC request failed for CUI $cui: " . $response->status());
                return [];
            }

            $crawler = new Crawler($response->body());
            $details = [];

            // Extract registration number (J number)
            $regNode = $crawler->filter('td:contains("Nr. ordine în registrul comerțului")')->nextAll()->first();
            if ($regNode->count() > 0) {
                $details['reg_com'] = trim($regNode->text());
            }

            // Extract status
            $statusNode = $crawler->filter('td:contains("Stare firmă")')->nextAll()->first();
            if ($statusNode->count() > 0) {
                $statusText = mb_strtolower(trim($statusNode->text()));
                if (str_contains($statusText, 'radiată') || str_contains($statusText, 'dizolvată')) {
                    $details['status'] = 'closed';
                } else {
                    $details['status'] = 'active';
                }
            }

            // Extract legal representatives/administrators
            $admins = [];
            $crawler->filter('table tr')->each(function (Crawler $row) use (&$admins) {
                $text = $row->text();
                if (
                    str_contains(mb_strtolower($text), 'administrator') ||
                    str_contains(mb_strtolower($text), 'reprezentant')
                ) {
                    $cells = $row->filter('td');
                    if ($cells->count() >= 2) {
                        $name = trim($cells->eq(1)->text());
                        if (!empty($name) && strlen($name) > 3) {
                            $admins[] = $name;
                        }
                    }
                }
            });

            if (!empty($admins)) {
                $details['legal_representatives'] = implode(', ', array_unique($admins));
            }

            // Extract address
            $addressNode = $crawler->filter('td:contains("Adresă")')->nextAll()->first();
            if ($addressNode->count() > 0) {
                $details['address'] = trim($addressNode->text());
            }

            // Extract founding date
            $foundedNode = $crawler->filter('td:contains("Data înființării")')->nextAll()->first();
            if ($foundedNode->count() > 0) {
                $details['founded_at'] = trim($foundedNode->text());
            }

            return array_filter($details);
        } catch (\Exception $e) {
            Log::error("ONRC Exception for $cui: " . $e->getMessage());
            return [];
        }
    }
}
