<?php

namespace App\Domains\Platform\Livewire\Platform;

use App\Domains\ServiceConfig\Models\ServiceCatalogueActivity;
use App\Domains\ServiceConfig\Models\ServiceCatalogueGroup;
use Livewire\Component;
use Livewire\WithFileUploads;

class ServiceCatalogue extends Component
{
    use WithFileUploads;

    public $csvFile;

    public function importCsv(): void
    {
        $this->validate(['csvFile' => 'required|file|mimes:csv,txt|max:5120']);
        $handle = fopen($this->csvFile->getRealPath(), 'r');
        $headers = fgetcsv($handle);
        $headers = array_map(fn ($header) => trim((string) $header), $headers ?: []);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            $data = array_combine($headers, array_pad($row, count($headers), null));
            $groupName = trim((string) ($data['Service Group'] ?? ''));
            $activityName = trim((string) ($data['Activity'] ?? ''));
            if ($groupName === '' || $activityName === '') {
                continue;
            }

            $group = ServiceCatalogueGroup::firstOrCreate(
                ['name' => $groupName],
                ['description' => null, 'is_active' => true]
            );
            ServiceCatalogueActivity::updateOrCreate(
                ['service_catalogue_group_id' => $group->id, 'name' => $activityName],
                [
                    'description' => $this->nullable($data['Description'] ?? null),
                    'common_linked_parts' => $this->nullable($data['Common Linked Parts'] ?? null),
                    'default_price' => $this->numberOrNull($data['Default Price'] ?? null),
                    'estimated_duration' => $this->numberOrNull($data['Estimated Duration (mins)'] ?? null),
                    'is_active' => strtolower(trim((string) ($data['Status'] ?? 'active'))) === 'active',
                ]
            );
            $imported++;
        }
        fclose($handle);
        $this->reset('csvFile');
        session()->flash('success', "Imported {$imported} service activities into the admin catalogue.");
    }

    private function nullable($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function numberOrNull($value): ?float
    {
        $value = trim((string) $value);
        return $value === '' ? null : (float) str_replace(',', '', $value);
    }

    public function toggleGroup(int $id): void
    {
        $group = ServiceCatalogueGroup::findOrFail($id);
        $group->update(['is_active' => ! $group->is_active]);
    }

    public function render()
    {
        return view('livewire.platform.service-catalogue', [
            'groups' => ServiceCatalogueGroup::with(['activities' => fn ($query) => $query->orderBy('name')])->withCount('activities')->orderBy('name')->get(),
        ])->layout('components.layouts.app', ['title' => 'Service Catalogue']);
    }
}
