<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnafService
{
    /**
     * Official ANAF Web Service (v4)
     * Most reliable source for CUI validation, address, and fiscal status.
     * Documentation: https://static.anaf.ro/static/10/Anaf/Informatii_R/servicii_web/doc_WS_V4.txt
     */
    public function getDetails(string $cui): array
    {
        $cui = preg_replace('/[^0-9]/', '', $cui);
        if (empty($cui)) return [];

        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post('https://webservicesp.anaf.ro/PlatitorTvaRest/api/v4/ws/tva', [
                    [
                        'cui' => $cui,
                        'data' => date('Y-m-d')
                    ]
                ]);

            if ($response->failed()) {
                Log::error("ANAF API failed for $cui: " . $response->status());
                return [];
            }

            $data = $response->json();
            $found = $data['found'][0] ?? null;

            if (!$found) {
                Log::warning("ANAF: CUI $cui not found in registry.");
                return [];
            }

            $details = [
                'name' => $found['date_generale']['denumire'] ?? null,
                'cui' => $found['date_generale']['cui'] ?? null,
                'reg_com' => $found['date_generale']['nrRegCom'] ?? null,
                'address' => $found['date_generale']['adresa'] ?? null,
                'phone' => $found['date_generale']['telefon'] ?? null,
                'status' => ($found['stare_inregistrare'] === 'INREGISTRATA') ? 'active' : 'closed',
            ];

            // Add more details if needed
            if (!empty($found['date_generale']['fax'])) {
                $details['fax'] = $found['date_generale']['fax'];
            }

            return array_filter($details);
        } catch (\Exception $e) {
            Log::error("ANAF Exception for $cui: " . $e->getMessage());
            return [];
        }
    }
}
