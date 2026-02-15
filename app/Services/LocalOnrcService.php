<?php

namespace App\Services;

use App\Models\Firm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LocalOnrcService
{
    protected $firmeCsv;
    protected $repsCsv;
    protected $stareCsv;

    public function __construct()
    {
        $this->firmeCsv = base_path('storage/app/onrc/od_firme.csv');
        $this->repsCsv = base_path('storage/app/onrc/od_reprezentanti_legali.csv');
        $this->stareCsv = base_path('storage/app/onrc/od_stare_firma.csv');

        // Normalize paths for the OS (important for shell commands like findstr)
        $this->firmeCsv = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->firmeCsv);
        $this->repsCsv = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->repsCsv);
        $this->stareCsv = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->stareCsv);
    }

    /**
     * Search firms in the local ONRC dataset (DB first, then CSV on-demand).
     */
    public function search(string $query, int $limit = 10): array
    {
        $query = trim($query);
        if (strlen($query) < 3) return [];

        // 1. Check DB first
        $localResults = DB::table('onrc_firms')
            ->where('name', 'like', "%{$query}%")
            ->orWhere('cui', 'like', "%{$query}%")
            ->limit($limit)
            ->get()
            ->map(fn($f) => (array)$f)
            ->toArray();

        // 2. If results are less than limit, search CSV on-demand
        if (count($localResults) < $limit) {
            $csvResults = $this->searchCsv($query, $limit - count($localResults));

            foreach ($csvResults as $csvFirm) {
                // Save to DB so we don't search CSV again for this firm
                $this->indexFirm($csvFirm);

                // Add to results if not already there
                if (!collect($localResults)->contains('reg_com', $csvFirm['reg_com'])) {
                    $localResults[] = $csvFirm;
                }
            }
        }

        return array_map(function ($firm) {
            return [
                'name' => $firm['name'],
                'cui' => $firm['cui'],
                'reg_com' => $firm['reg_com'],
                'status' => $firm['status'] ?? 'active',
                'location' => ($firm['city'] ?? '') . (($firm['county'] ?? '') ? ", " . $firm['county'] : ""),
                'address' => $firm['address_full'] ?? null,
                'founded_at' => $firm['registration_date'] ?? null,
                'website_url' => $firm['website'] ?? null,
                'source' => 'onrc_local'
            ];
        }, $localResults);
    }

    public function getFullDetails(string $id): array
    {
        $id = trim($id);
        if (empty($id)) return [];

        // Try DB first
        $firm = DB::table('onrc_firms')
            ->where('cui', $id)
            ->orWhere('reg_com', $id)
            ->orWhere('cui', ltrim($id, '0')) // Handle leading zeros
            ->first();

        if (!$firm) {
            $csvMatches = $this->searchCsv($id, 1);
            if (!empty($csvMatches)) {
                $this->indexFirm($csvMatches[0]);
                $firm = DB::table('onrc_firms')->where('reg_com', $csvMatches[0]['reg_com'])->first();
            }
        }

        if (!$firm) return [];

        // Cast stdClass to array if needed
        $firmData = (array)$firm;

        // Get Representatives from CSV on-demand if not in DB
        $reps = DB::table('onrc_representatives')->where('reg_com', $firm->reg_com)->get();
        if ($reps->isEmpty() && !empty($firm->reg_com)) {
            $csvReps = $this->searchRepsCsv($firm->reg_com);
            foreach ($csvReps as $rep) {
                DB::table('onrc_representatives')->insert(array_merge($rep, [
                    'reg_com' => $firm->reg_com,
                    'created_at' => now(),
                    'updated_at' => now()
                ]));
            }
            $reps = DB::table('onrc_representatives')->where('reg_com', $firm->reg_com)->get();
        }

        return $firmData + ['representatives' => $reps->map(fn($r) => (array)$r)->toArray()];
    }

    /**
     * Use findstr (Windows) to find lines in the CSV.
     */
    protected function searchCsv(string $query, int $limit): array
    {
        if (!file_exists($this->firmeCsv)) return [];

        $results = [];
        try {
            // Split query into terms to support "Name City" search
            $terms = explode(' ', trim($query));
            $terms = array_filter($terms, fn($t) => strlen($t) >= 2);

            if (empty($terms)) return [];

            // Build a piped findstr command for multiple terms (findstr Term1 | findstr Term2)
            $command = "";
            foreach ($terms as $index => $term) {
                $escapedTerm = str_replace(['"', '^'], '', $term);
                if ($index === 0) {
                    $command = "findstr /I /C:\"$escapedTerm\" \"{$this->firmeCsv}\"";
                } else {
                    $command .= " | findstr /I /C:\"$escapedTerm\"";
                }
            }

            $output = [];
            exec($command, $output);

            $count = 0;
            foreach ($output as $line) {
                if ($count >= $limit) break;

                $parts = explode('^', $line);
                if (count($parts) < 3) continue;

                $results[] = [
                    'name' => trim($parts[0]),
                    'cui' => trim($parts[1]),
                    'reg_com' => trim($parts[2]),
                    'registration_date' => $this->parseDate($parts[3] ?? null),
                    'euid' => trim($parts[4] ?? ''),
                    'legal_form' => trim($parts[5] ?? ''),
                    'adr_tara' => trim($parts[6] ?? ''),
                    'county' => trim($parts[7] ?? ''),
                    'city' => trim($parts[8] ?? ''),
                    'street' => trim($parts[9] ?? ''),
                    'street_nr' => trim($parts[10] ?? ''),
                    'block' => trim($parts[11] ?? ''),
                    'scara' => trim($parts[12] ?? ''),
                    'etaj' => trim($parts[13] ?? ''),
                    'apartament' => trim($parts[14] ?? ''),
                    'zip_code' => trim($parts[15] ?? ''),
                    'sector' => trim($parts[16] ?? ''),
                    'address_full' => trim($parts[17] ?? ''),
                    'website' => trim($parts[18] ?? ''),
                    'parent_country' => trim($parts[19] ?? ''),
                ];
                $count++;
            }
        } catch (\Exception $e) {
            Log::error("CSV Search Error: " . $e->getMessage());
        }

        return $results;
    }

    protected function searchRepsCsv(string $regCom): array
    {
        if (!file_exists($this->repsCsv)) return [];

        $results = [];
        try {
            $regComSearch = str_replace('"', '', $regCom);
            $command = "findstr /C:\"$regComSearch\" \"{$this->repsCsv}\"";

            $output = [];
            exec($command, $output);

            foreach ($output as $line) {
                $parts = explode('^', $line);
                if (count($parts) < 3) continue;

                if (trim($parts[0]) === $regComSearch) {
                    $results[] = [
                        'name' => trim($parts[1]),
                        'role' => trim($parts[2]),
                        'birth_date' => trim($parts[3] ?? ''),
                        'birth_city' => trim($parts[4] ?? ''),
                        'birth_county' => trim($parts[5] ?? ''),
                        'birth_country' => trim($parts[6] ?? ''),
                        'city' => trim($parts[7] ?? ''),
                        'county' => trim($parts[8] ?? ''),
                        'country' => trim($parts[9] ?? ''),
                    ];
                }
            }
        } catch (\Exception $e) {
            Log::error("Reps CSV Search Error: " . $e->getMessage());
        }

        return $results;
    }

    protected function indexFirm(array $data)
    {
        DB::table('onrc_firms')->updateOrInsert(
            ['reg_com' => $data['reg_com']],
            array_merge($data, [
                'updated_at' => now(),
                'created_at' => now(),
            ])
        );
    }

    protected function parseDate(?string $date): ?string
    {
        if (empty($date)) return null;
        try {
            if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $date, $matches)) {
                return "{$matches[3]}-{$matches[2]}-{$matches[1]}";
            }
            return date('Y-m-d', strtotime($date));
        } catch (\Exception $e) {
            return null;
        }
    }
}
