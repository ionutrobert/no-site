<?php

namespace App\Livewire;

use App\Models\Firm;
use App\Services\EnrichmentService;
use App\Services\GovRoService;
use App\Services\LocalOnrcService;
use App\Services\TargetareService;
use App\Services\ListafirmeService;
use App\Services\JusticeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

class SearchFirms extends Component
{
    use WithPagination;

    public $firmName = '';
    public $city = '';
    public $industry = '';
    public $limit = 10;
    public $showClosed = false;

    public $selectedFirmId = null;
    public $isEnriching = false;
    public $enrichmentProgress = 0;

    protected $queryString = [
        'firmName' => ['except' => ''],
        'city' => ['except' => ''],
        'industry' => ['except' => ''],
    ];

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['firmName', 'city', 'industry', 'limit', 'showClosed'])) {
            $this->resetPage();
        }
    }

    public function search()
    {
        $this->resetPage();
        $this->fetchNewData();
    }

    public function toggleFirm($id)
    {
        if ($this->selectedFirmId === $id) {
            $this->selectedFirmId = null;
        } else {
            $this->selectedFirmId = $id;
            // Enrichment is now triggered via wire:init in Blade, 
            // but we can also trigger it here if needed.
        }
    }

    public function enrichStep1($id)
    {
        $firm = Firm::find($id);
        if (!$firm) return;

        $this->isEnriching = true;
        $onrcLocal = app(LocalOnrcService::class);

        // 1. Force Local ONRC Refresh (only if not recently fetched or forced)
        $idToSearch = ($firm->cui && $firm->cui !== '0') ? $firm->cui : $firm->reg_com;

        // Skip if already enriched in the last 24 hours (unless manually triggered)
        if ($firm->fetched_at && $firm->fetched_at->diffInHours(now()) < 24 && !empty($firm->financial_summary)) {
            $this->isEnriching = false;
            return;
        }

        if ($idToSearch) {
            $onrcData = $onrcLocal->getFullDetails($idToSearch);
            if (!empty($onrcData)) {
                $firm->euid = $onrcData['euid'] ?? $firm->euid;
                $firm->legal_form = $onrcData['legal_form'] ?? $firm->legal_form;
                $firm->parent_country = $onrcData['parent_country'] ?? $firm->parent_country;

                if (empty($firm->representatives_json) && !empty($onrcData['representatives'])) {
                    $firm->representatives_json = $onrcData['representatives'];
                }

                $firm->onrc_metadata = [
                    'street' => $onrcData['street'] ?? null,
                    'street_nr' => $onrcData['street_nr'] ?? null,
                    'block' => $onrcData['block'] ?? null,
                    'scara' => $onrcData['scara'] ?? null,
                    'etaj' => $onrcData['etaj'] ?? null,
                    'apartament' => $onrcData['apartament'] ?? null,
                    'zip_code' => $onrcData['zip_code'] ?? null,
                    'sector' => $onrcData['sector'] ?? null,
                ];
                $firm->save();
            }
        }

        $this->enrichStep2($id);
    }

    public function enrichStep2($id)
    {
        $firm = Firm::find($id);
        if (!$firm) return;

        $govService = app(GovRoService::class);
        $errors = $firm->enrichment_errors ?? [];

        try {
            if ($firm->cui && $firm->cui !== '0') {
                $govData = $govService->getFirmByCui($firm->cui);
                if (!empty($govData)) {
                    $firm->status = $govData['status'] ?? $firm->status;
                    unset($errors['gov']);
                }
            }
        } catch (\Exception $e) {
            $errors['gov'] = $e->getMessage();
        }

        $firm->enrichment_errors = $errors;
        $firm->save();
        $this->enrichStep3($id);
    }

    public function enrichStep3($id)
    {
        $firm = Firm::find($id);
        if (!$firm) return;

        $targetService = app(TargetareService::class);
        $errors = $firm->enrichment_errors ?? [];

        try {
            if ($firm->cui && $firm->cui !== '0') {
                $targetData = $targetService->getDetails($firm->name, $firm->cui);
                if (!empty($targetData)) {
                    $firm->website_url = $targetData['website_url'] ?? $firm->website_url;
                    $firm->has_website = !empty($firm->website_url);

                    if (!empty($targetData['financial_summary'])) {
                        $firm->financial_summary = $targetData['financial_summary'];
                    }

                    $firm->legal_records = $targetData['legal_records'] ?? $firm->legal_records;
                    $firm->phone = $targetData['phone'] ?? $firm->phone;
                    $firm->email = $targetData['email'] ?? $firm->email;
                    $firm->status = $targetData['status'] ?? $firm->status;
                    $firm->caen = $targetData['caen'] ?? $firm->caen;
                    $desc = $targetData['activity_description'] ?? $firm->activity_description;
                    // Clean description from "6311 - " or similar prefixes if seen
                    if ($desc) {
                        $firm->activity_description = preg_replace('/^\d+\s*-\s*/', '', $desc);
                    }

                    if (empty($firm->representatives_json) && !empty($targetData['representatives_json'])) {
                        $firm->representatives_json = $targetData['representatives_json'];
                    }

                    unset($errors['targetare']);
                }
            }
        } catch (\Exception $e) {
            $errors['targetare'] = $e->getMessage();
        }

        // 2. SECONDARY ENRICHMENT: Listafirme Fallback
        $lfService = app(ListafirmeService::class);
        if ($firm->profile_url || (!empty($firm->cui) && $firm->cui !== '0')) {
            try {
                // If we don't have a profile URL yet, try to find it by CUI
                if (!$firm->profile_url) {
                    $searchRes = $lfService->search($firm->cui);
                    if (!empty($searchRes)) {
                        $firm->profile_url = $searchRes[0]['profile_url'] ?? null;
                    }
                }

                if ($firm->profile_url) {
                    $lfData = $lfService->getProfileDetails($firm->profile_url);
                    if (!empty($lfData)) {
                        if (empty($firm->caen)) $firm->caen = $lfData['caen'] ?? $firm->caen;

                        // Only use LF description if current one is garbage/empty
                        $currentDesc = $firm->activity_description;
                        $isGarbage = empty($currentDesc) || strlen($currentDesc) < 6 || preg_match('/^\d+ -+$/', $currentDesc);

                        if ($isGarbage && !empty($lfData['activity_description'])) {
                            $firm->activity_description = $lfData['activity_description'];
                        }

                        if (!empty($lfData['financial_summary']) && empty($firm->financial_summary)) {
                            $firm->financial_summary = $lfData['financial_summary'];
                        }

                        if (empty($firm->founded_at)) $firm->founded_at = $lfData['founded_at'] ?? $firm->founded_at;

                        // Contacts
                        if ($firm->phone === 'Pending Detail...' || empty($firm->phone)) {
                            $firm->phone = $lfData['phone'] ?? $firm->phone;
                        }
                        if ($firm->email === 'Pending Detail...' || empty($firm->email)) {
                            $firm->email = $lfData['email'] ?? $firm->email;
                        }

                        // Admin / Reps
                        if (empty($firm->representatives_json) && !empty($lfData['legal_representatives'])) {
                            $reps = [];
                            foreach (explode(',', $lfData['legal_representatives']) as $name) {
                                $reps[] = ['name' => trim($name), 'role' => 'Administrator', 'source' => 'listafirme'];
                            }
                            $firm->representatives_json = $reps;
                        }

                        unset($errors['listafirme']);
                    }
                }
            } catch (\Exception $e) {
                $errors['listafirme'] = $e->getMessage();
            }
        }

        // 3. Final Cleanup: Clear placeholders if still present
        if ($firm->phone === 'Pending Detail...') $firm->phone = null;
        if ($firm->email === 'Pending Detail...') $firm->email = null;

        // Clean up activity description from weird "equivalent" strings
        if ($firm->activity_description) {
            $firm->activity_description = preg_replace('/\(echivalent cu.*?\)/iu', '', $firm->activity_description);
            // Replace non-breaking spaces and then trim
            $firm->activity_description = str_replace("\xA0", ' ', $firm->activity_description);
            $firm->activity_description = trim(str_replace('- -', '-', $firm->activity_description), " \t\n\r\0\x0B-");

            // If it ends up as just a number and a dash, it's garbage
            if (preg_match('/^\d+\s*-?$/', $firm->activity_description)) {
                $firm->activity_description = null;
            }
        }

        $firm->enrichment_errors = $errors;
        $firm->save();
        $this->enrichStep4($id);
    }

    public function enrichStep4($id)
    {
        $firm = Firm::find($id);
        if (!$firm) return;

        $justiceService = app(JusticeService::class);
        $enService = app(EnrichmentService::class);
        $errors = $firm->enrichment_errors ?? [];

        try {
            $searchId = ($firm->cui && $firm->cui !== '0') ? $firm->cui : $firm->name;
            if ($searchId) {
                $justiceData = $justiceService->search($searchId);
                if (!empty($justiceData)) {
                    $existing = $firm->legal_records ?? [];
                    foreach ($justiceData as $dosar) {
                        $existing[] = [
                            'source' => 'justice_ro',
                            'title' => ($dosar['instanta'] ?? '') . ': ' . ($dosar['numar'] ?? 'Dosar'),
                            'status' => $dosar['stadiu'] ?? null,
                            'date' => $dosar['data'] ?? null,
                        ];
                    }
                    $firm->legal_records = $existing;
                    unset($errors['justice']);
                }
            }
        } catch (\Exception $e) {
            $errors['justice'] = $e->getMessage();
            Log::error("Justice Error for $id: " . $e->getMessage());
        }

        $firm->enrichment_errors = $errors;
        $firm->fetched_at = Carbon::now();
        // Final Score Recalculation
        $firm->score = $enService->calculateScore($firm->toArray());
        $firm->save();
        $this->isEnriching = false;
    }

    protected function fetchNewData()
    {
        $onrcLocal = app(LocalOnrcService::class);
        $lfService = app(ListafirmeService::class);
        $govService = app(GovRoService::class);
        $enService = app(EnrichmentService::class);

        $term = trim("{$this->firmName} {$this->city}");
        if (empty($term)) return;

        // 1. DISCOVERY: Try Local Ground Truth first
        $localResults = $onrcLocal->search($term, 15);
        $discoveredComps = [];

        foreach ($localResults as $res) {
            $exists = collect($discoveredComps)->contains('reg_com', $res['reg_com']);
            if (!$exists) {
                $discoveredComps[] = [
                    'name' => $res['name'],
                    'cui' => $res['cui'],
                    'reg_com' => $res['reg_com'],
                    'location' => $res['location'],
                    'status' => $res['status'] ?? 'active',
                    'has_website' => !empty($res['website_url']),
                    'website_url' => $res['website_url'] ?? null,
                    'source' => 'onrc_local'
                ];
            }
        }

        // 2. SCRAPING CROSS-CHECK: Try Listafirme scraper
        if (count($discoveredComps) < 10) {
            $lfResults = $lfService->search($term);
            foreach ($lfResults as $lf) {
                // Find existing local result and enrich it with contact flags
                $foundIdx = null;
                foreach ($discoveredComps as $idx => $comp) {
                    $matchById = ($lf['cui'] && $comp['cui'] === $lf['cui']) || ($lf['reg_com'] && $comp['reg_com'] === $lf['reg_com']);

                    if (!$matchById) {
                        $name1 = str_replace([' ', '.', 'S.R.L.', 'SRL', 'S.A.', 'SA', '-'], '', mb_strtoupper($lf['name']));
                        $name2 = str_replace([' ', '.', 'S.R.L.', 'SRL', 'S.A.', 'SA', '-'], '', mb_strtoupper($comp['name']));
                        if ($name1 === $name2) $matchById = true;
                    }

                    if ($matchById) {
                        $foundIdx = $idx;
                        break;
                    }
                }

                if ($foundIdx !== null) {
                    // Enrich existing local result with scraping indicators
                    $discoveredComps[$foundIdx]['has_website'] = $lf['has_website'] ?: $discoveredComps[$foundIdx]['has_website'];
                    $discoveredComps[$foundIdx]['contacts'] = $lf['contacts'] ?? null;
                    $discoveredComps[$foundIdx]['profile_url'] = $lf['profile_url'] ?? null;
                } else {
                    // Not found locally, add it as a new discovered firm
                    $discoveredComps[] = $lf;
                }
            }
        }

        foreach (array_slice($discoveredComps, 0, $this->limit) as $company) {
            if (str_contains($company['name'], 'Firme pe pagin')) continue;

            $firm = null;
            // Lookup by CUI (handle '0' correctly)
            if (isset($company['cui']) && $company['cui'] !== '') {
                $firm = Firm::where('cui', $company['cui'])->first();
            }

            // Fallback lookup by RegCom
            if (!$firm && !empty($company['reg_com'])) {
                $firm = Firm::where('reg_com', $company['reg_com'])->first();
            }

            // Fallback lookup by Exact Name
            if (!$firm) {
                $firm = Firm::where('name', $company['name'])->first();
            }

            // Final fallback: Normalized Name (removes SRL, SA, dots, spaces)
            if (!$firm) {
                $searchName = str_replace([' ', '.', 'S.R.L.', 'SRL', 'S.A.', 'SA', '-'], '', mb_strtoupper($company['name']));
                $firm = Firm::all()->first(function ($f) use ($searchName) {
                    $dbName = str_replace([' ', '.', 'S.R.L.', 'SRL', 'S.A.', 'SA', '-'], '', mb_strtoupper($f->name));
                    return $dbName === $searchName;
                });
            }

            if (!$firm) {
                $firm = new Firm();
                $firm->name = $company['name'];
            }

            // Map Listafirme contacts to model fields for immediate visibility
            if (!empty($company['contacts'])) {
                $firm->phone = $company['contacts']['phone'] ? ($firm->phone ?: 'Pending Detail...') : $firm->phone;
                $firm->email = $company['contacts']['email'] ? ($firm->email ?: 'Pending Detail...') : $firm->email;
            }

            $firm->fill([
                'cui' => $company['cui'] ?? $firm->cui,
                'reg_com' => $company['reg_com'] ?? $firm->reg_com,
                'location' => $company['location'] ?? $firm->location,
                'has_website' => $company['has_website'] ?? $firm->has_website,
                'website_url' => $company['website_url'] ?? $firm->website_url,
                'profile_url' => $company['profile_url'] ?? $firm->profile_url,
                'status' => $company['status'] ?? 'active',
                'source' => $company['source'] ?? $firm->source,
                'fetched_at' => Carbon::now(),
            ]);

            // If we have a valid identifier, pre-fill deep data from ONRC Ground Truth
            $searchId = ($firm->cui && $firm->cui !== '0') ? $firm->cui : $firm->reg_com;

            if ($searchId) {
                $onrcData = $onrcLocal->getFullDetails($searchId);
                if (!empty($onrcData)) {
                    $firm->cui = $onrcData['cui'] ?? $firm->cui;
                    $firm->reg_com = $onrcData['reg_com'] ?? $firm->reg_com;
                    $firm->euid = $onrcData['euid'] ?? $firm->euid;
                    $firm->legal_form = $onrcData['legal_form'] ?? $firm->legal_form;
                    $firm->parent_country = $onrcData['parent_country'] ?? $firm->parent_country;

                    // Store detailed address components in metadata
                    $firm->onrc_metadata = [
                        'street' => $onrcData['street'] ?? null,
                        'street_nr' => $onrcData['street_nr'] ?? null,
                        'block' => $onrcData['block'] ?? null,
                        'scara' => $onrcData['scara'] ?? null,
                        'etaj' => $onrcData['etaj'] ?? null,
                        'apartament' => $onrcData['apartament'] ?? null,
                        'zip_code' => $onrcData['zip_code'] ?? null,
                        'sector' => $onrcData['sector'] ?? null,
                        'adr_tara' => $onrcData['adr_tara'] ?? null,
                    ];

                    if (empty($firm->representatives_json) && !empty($onrcData['representatives'])) {
                        $firm->representatives_json = $onrcData['representatives'];
                    }
                    if (empty($firm->caen) && !empty($onrcData['caen_activities'])) {
                        $mainCaen = collect($onrcData['caen_activities'])->firstWhere('is_main', true);
                        $firm->caen = $mainCaen['code'] ?? null;
                        $firm->activity_description = $mainCaen['description'] ?? null;
                    }
                    if (empty($firm->founded_at) && !empty($onrcData['founded_at'])) {
                        $firm->founded_at = $onrcData['founded_at'];
                    }
                }
            }

            if ((!isset($firm->cui) || $firm->cui === '') && !empty($firm->reg_com)) {
                // Secondary check for missing IDs
                $govResults = $govService->searchFirm($firm->name, 1);
                if (!empty($govResults)) {
                    $govFirm = $govResults[0];
                    if (empty($firm->cui)) $firm->cui = $govFirm['cui'];
                    if (empty($firm->status)) $firm->status = $govFirm['status'];
                }
            }

            // Calculate initial score based on what we know
            $firm->score = $enService->calculateScore($firm->toArray());
            $firm->save();
        }
    }

    public function render()
    {
        $query = Firm::query();
        $query->where('name', 'not like', '%Firme pe pagin%');

        if (!$this->showClosed) {
            $query->where('status', '!=', 'closed');
        }

        if ($this->city) {
            $query->where('location', 'like', "%{$this->city}%");
        }

        if ($this->industry) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->industry}%")
                    ->orWhere('activity_description', 'like', "%{$this->industry}%")
                    ->orWhere('caen', 'like', "%{$this->industry}%");
            });
        }

        if ($this->firmName) {
            $query->where('name', 'like', "%{$this->firmName}%");
        }

        $firms = $query->orderByRaw("CASE WHEN status = 'closed' THEN 1 ELSE 0 END")
            ->orderBy('id', 'desc')
            ->paginate($this->limit);

        return view('livewire.search-firms', [
            'firms' => $firms,
        ]);
    }
}
