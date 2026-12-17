<?php

namespace App\Console\Commands;

use App\Domains\ServiceConfig\Models\ServiceCatalogueActivity;
use App\Domains\ServiceConfig\Models\ServiceCatalogueGroup;
use Illuminate\Console\Command;

class ImportServiceCatalogue extends Command
{
    protected $signature = 'service-catalogue:import {path : Path to the catalogue CSV}';

    protected $description = 'Import common service groups and activities into the admin catalogue';

    public function handle(): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("CSV file not found: {$path}");
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $headers = array_map(fn ($header) => trim((string) $header), fgetcsv($handle) ?: []);
        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headers, array_pad($row, count($headers), null));
            $groupName = trim((string) ($data['Service Group'] ?? ''));
            $activityName = trim((string) ($data['Activity'] ?? ''));
            if ($groupName === '' || $activityName === '') continue;
            $group = ServiceCatalogueGroup::firstOrCreate(['name' => $groupName], ['is_active' => true]);
            ServiceCatalogueActivity::updateOrCreate(
                ['service_catalogue_group_id' => $group->id, 'name' => $activityName],
                [
                    'description' => $this->nullable($data['Description'] ?? null),
                    'common_linked_parts' => $this->nullable($data['Common Linked Parts'] ?? null),
                    'default_price' => $this->number($data['Default Price'] ?? null),
                    'estimated_duration' => $this->number($data['Estimated Duration (mins)'] ?? null),
                    'is_active' => strtolower(trim((string) ($data['Status'] ?? 'active'))) === 'active',
                ]
            );
            $imported++;
        }
        fclose($handle);
        $this->info("Imported {$imported} service activities.");
        return self::SUCCESS;
    }

    private function nullable($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function number($value): ?float
    {
        $value = trim((string) $value);
        return $value === '' ? null : (float) str_replace(',', '', $value);
    }
}
