<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GovRoService
{
    protected string $baseUrl = 'https://data.gov.ro/api/3/action/datastore_search';

    // Resource IDs for "Firme inregistrate" dataset (updated Dec 2024)
    protected array $resources = [
        'firme_neradiate' => 'a301429d-4683-4033-a345-bd1f1f15b7df',
        // CAEN nomenclator (May 2025 dataset)
        'stare_firma' => '1ac3a154-d9f5-46bd-a007-de95453c6a26',
        'versiune_caen' => '805923db-f0ba-47f6-8d3b-b4e94e8a92ac',
    ];

    /**
     * Search for a firm by name or CUI using data.gov.ro CKAN v2.10 API.
     */
    public function searchFirm(string $query, int $limit = 5): array
    {
        try {
            // Clean query
            $query = trim($query);

            $response = Http::withoutVerifying()
                ->timeout(15)
                ->get($this->baseUrl, [
                    'resource_id' => $this->resources['firme_neradiate'],
                    'q' => $query,
                    'limit' => $limit,
                ]);

            if ($response->failed()) {
                Log::error("GovRo CKAN API failed: " . $response->status());
                return [];
            }

            $result = $response->json()['result'] ?? [];
            $records = $result['records'] ?? [];
            $parsed = [];

            foreach ($records as $record) {
                $firmData = [];

                // CKAN 2.10 sometimes returns records as indexed arrays if the schema is complex
                // Or handles concatenated keys like "DENUMIRE^CUI^..."
                foreach ($record as $key => $value) {
                    if (str_contains($key, '^')) {
                        $keys = explode('^', $key);
                        $values = explode('^', $value);
                        foreach ($keys as $i => $k) {
                            $firmData[trim($k)] = trim($values[$i] ?? '');
                        }
                    } else {
                        $firmData[trim($key)] = trim($value);
                    }
                }

                if (!empty($firmData)) {
                    $parsed[] = [
                        'name' => $firmData['DENUMIRE'] ?? $firmData['denumire'] ?? '',
                        'cui' => $firmData['CUI'] ?? $firmData['cui'] ?? '',
                        'reg_com' => $firmData['COD_INMATRICULARE'] ?? $firmData['cod_inmatriculare'] ?? $firmData['NR_REG_COM'] ?? '',
                        'status' => $firmData['STARE_FIRMA'] ?? $firmData['stare_firma'] ?? '',
                    ];
                }
            }

            // If query looks like a CUI, filter for exact match
            if (is_numeric($query)) {
                $parsed = array_filter($parsed, fn($f) => $f['cui'] === $query);
            }

            return array_values($parsed);
        } catch (\Exception $e) {
            Log::error("GovRo Service Exception: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get firm details by CUI - searches for exact CUI match
     */
    public function getFirmByCui(string $cui): ?array
    {
        $results = $this->searchFirm($cui, 10);

        // Filter for exact CUI match
        foreach ($results as $result) {
            if ($result['cui'] === $cui) {
                return $result;
            }
        }

        return $results[0] ?? null;
    }

    /**
     * Get detailed representatives for a firm.
     * Note: The current data.gov.ro datasets don't include representative data.
     * This method now delegates to getFirmByCui for basic info.
     */
    public function getDetailedRepresentatives(string $cui): array
    {
        // The representative data isn't in the current active datasets
        // Return empty - ONRC service is the better source for this
        Log::info("GovRo: Representative data not available in current dataset. Use ONRC instead.");

        // But we can still get basic firm info (reg_com, status)
        $firm = $this->getFirmByCui($cui);
        if ($firm) {
            return [
                '_firm_data' => $firm, // Pass basic data back
            ];
        }

        return [];
    }
}
