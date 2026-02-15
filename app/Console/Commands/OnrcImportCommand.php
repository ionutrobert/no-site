<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class OnrcImportCommand extends Command
{
    protected $signature = 'onrc:import';
    protected $description = 'Import official ONRC CSV files from storage/app/onrc';

    public function handle()
    {
        $dir = storage_path('app/onrc');
        if (!is_dir($dir)) {
            $this->error("Directory not found: $dir. Please create it and add the CSV files.");
            return;
        }

        $this->importFirms($dir . '/OD_FIRME.CSV');
        $this->importRepresentatives($dir . '/OD_REPREZENTANTI_LEGALI.CSV');
        $this->importCaen($dir . '/OD_CAEN_AUTORIZAT.CSV');

        $this->info("Import complete!");
    }

    protected function importFirms($path)
    {
        if (!file_exists($path)) {
            $this->warn("Skipping firms: $path not found.");
            return;
        }
        $this->info("Importing Firms...");

        $this->processFile($path, 'onrc_firms', [
            'DENUMIRE' => 'name',
            'CUI' => 'cui',
            'COD_INMATRICULARE' => 'reg_com',
            'NR_REG_COM' => 'reg_com',
            'EUID' => 'euid',
            'STARE_FIRMA' => 'status',
            'LOCALITATE' => 'city',
            'ADRESA' => 'address',
            'ADRESA_COMPLETA' => 'address',
            'JUDET' => 'county',
            'DATA_INREGISTRARE' => 'registration_date'
        ]);
    }

    protected function importRepresentatives($path)
    {
        if (!file_exists($path)) {
            $this->warn("Skipping representatives: $path not found.");
            return;
        }
        $this->info("Importing Representatives...");

        $this->processFile($path, 'onrc_representatives', [
            'CUI' => 'cui',
            'DENUMIRE' => 'name',
            'NUME' => 'name',
            'FUNCTIE' => 'role',
            'CETATENIE' => 'nationality'
        ]);
    }

    protected function importCaen($path)
    {
        if (!file_exists($path)) {
            $this->warn("Skipping CAEN: $path not found.");
            return;
        }
        $this->info("Importing CAEN activities...");

        $this->processFile($path, 'onrc_caen', [
            'CUI' => 'cui',
            'COD_CAEN' => 'code',
            'DENUMIRE_CAEN' => 'description',
            'ACTIVITATE_PRINCIPALA' => 'is_main'
        ]);
    }

    protected function processFile($path, $table, $mapping)
    {
        $handle = fopen($path, "r");
        $headers = fgetcsv($handle, 0, ","); // Detect comma
        if (!$headers) return;

        // Clean headers from BOM or spaces
        $headers = array_map(function ($h) {
            return trim(str_replace("\xEF\xBB\xBF", "", $h));
        }, $headers);

        $batch = [];
        $count = 0;

        while (($row = fgetcsv($handle, 0, ",")) !== FALSE) {
            $data = array_combine($headers, $row);
            $record = [];

            foreach ($mapping as $csvKey => $dbKey) {
                if (isset($data[$csvKey])) {
                    $val = trim($data[$csvKey]);
                    if ($dbKey === 'registration_date') {
                        $val = !empty($val) ? date('Y-m-d', strtotime($val)) : null;
                    }
                    if ($dbKey === 'is_main') {
                        $val = (strtolower($val) === 'da' || $val === '1');
                    }
                    $record[$dbKey] = $val;
                }
            }

            if (!empty($record['cui'])) {
                $record['created_at'] = now();
                $record['updated_at'] = now();
                $batch[] = $record;
                $count++;
            }

            if (count($batch) >= 1000) {
                DB::table($table)->upsert($batch, ['cui'], array_keys($mapping));
                $batch = [];
                $this->output->write(".");
            }
        }

        if (!empty($batch)) {
            DB::table($table)->upsert($batch, ['cui'], array_keys($mapping));
        }

        fclose($handle);
        $this->info("\nImported $count rows into $table.");
    }
}
