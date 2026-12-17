<?php

namespace App\Domains\Organization\Livewire\Settings;

use App\Domains\Inventory\Models\InventoryCategory;
use App\Domains\Inventory\Models\InventoryType;
use App\Domains\ServiceConfig\Models\ServiceCategory;
use App\Domains\ServiceConfig\Models\ServiceCatalogueGroup;
use App\Domains\ServiceConfig\Models\ServiceType;
use App\Shared\Helpers\NumberGeneratorHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class TaxonomyComponent extends Component
{
    use WithPagination;

    #[\Livewire\Attributes\Url]
    public string $section = 'inventory_categories';

    #[\Livewire\Attributes\Locked]
    public bool $standalone = false;

    #[\Livewire\Attributes\Locked]
    public bool $serviceOnly = false;

    public function mount(): void
    {
        $this->standalone = request()->routeIs('master-data.taxonomy', 'master-data.services');
        $this->serviceOnly = request()->routeIs('master-data.services');
        if ($this->serviceOnly) {
            $this->section = 'service_setup';
        } elseif ($this->section === 'service_setup') {
            $this->section = 'inventory_categories';
        }
        if (in_array($this->section, ['service_types', 'service_categories'], true)) {
            $this->section = 'service_setup';
        }
        if (! in_array($this->section, ['inventory_categories', 'inventory_types', 'service_setup'], true)) {
            $this->section = 'inventory_categories';
        }
    }

    public ?int $inventoryCategoryId = null;

    public string $inventoryCategoryName = '';

    public string $inventoryCategoryType = 'service_parts';

    public string $inventoryCategoryCode = '';

    public string $inventoryCategoryDescription = '';

    public ?int $inventoryCategoryParentId = null;

    public bool $inventoryCategoryIsActive = true;

    public ?int $inventoryTypeId = null;

    public string $inventoryTypeName = '';

    public ?int $inventoryTypeCategoryId = null;

    public ?int $serviceTypeId = null;

    public string $serviceTypeName = '';

    public float $serviceTypePrice = 0;

    public int $serviceTypeEstimatedDuration = 30;

    public ?int $serviceCategoryId = null;

    public string $serviceCategoryName = '';

    public string $serviceCategoryDescription = '';

    public bool $serviceCategoryIsActive = true;

    public ?int $serviceActivityId = null;

    public ?int $serviceActivityGroupId = null;

    public string $serviceActivityName = '';

    public string $serviceActivityDescription = '';

    public $serviceActivityPrice = null;

    public $serviceActivityEstimatedDuration = null;

    public bool $serviceActivityIsActive = true;

    public bool $showServiceGroupModal = false;

    public bool $showServiceActivityModal = false;

    public ?int $catalogueGroupId = null;

    public array $selectedCatalogueActivityIds = [];

    public bool $showCataloguePreview = false;

    public function setSection(string $section): void
    {
        $allowed = $this->serviceOnly ? ['service_setup'] : ['inventory_categories', 'inventory_types'];

        if (! in_array($section, $allowed, true)) {
            return;
        }

        $this->section = $section;
        $this->resetPage();
        $this->resetValidation();
    }

    protected function serviceGroupRules(): array
    {
        $vendorId = (int) auth()->user()->vendor_id;
        return [
            'serviceCategoryName' => ['required', 'string', 'max:255', Rule::unique('service_categories', 'name')->ignore($this->serviceCategoryId)->where(fn ($query) => $query->where('vendor_id', $vendorId))],
            'serviceCategoryDescription' => 'nullable|string',
            'serviceCategoryIsActive' => 'boolean',
        ];
    }

    public function saveServiceGroup(): void
    {
        $validated = $this->validate($this->serviceGroupRules());
        $data = [
            'vendor_id' => auth()->user()->vendor_id,
            'name' => $validated['serviceCategoryName'],
            'description' => $validated['serviceCategoryDescription'] ?: null,
            'is_active' => $validated['serviceCategoryIsActive'],
        ];

        if ($this->serviceCategoryId) {
            ServiceCategory::where('vendor_id', auth()->user()->vendor_id)->findOrFail($this->serviceCategoryId)->update($data);
            $message = 'Service group updated successfully.';
        } else {
            ServiceCategory::create($data);
            $message = 'Service group created successfully.';
        }

        $this->resetServiceCategoryForm();
        session()->flash('message', $message);
    }

    public function editServiceGroup(int $id): void
    {
        $this->editServiceCategory($id);
    }

    public function deleteServiceGroup(int $id): void
    {
        $group = ServiceCategory::where('vendor_id', auth()->user()->vendor_id)->withCount('activities')->findOrFail($id);
        if ($group->activities_count > 0) {
            session()->flash('message', 'Move or delete the activities in this group before deleting it.');
            return;
        }
        $group->delete();
        session()->flash('message', 'Service group deleted successfully.');
    }

    protected function serviceActivityRules(): array
    {
        return [
            'serviceActivityGroupId' => ['required', Rule::exists('service_categories', 'id')->where(fn ($query) => $query->where('vendor_id', auth()->user()->vendor_id))],
            'serviceActivityName' => [
                'required', 'string', 'max:255',
                Rule::unique('service_types', 'name')->ignore($this->serviceActivityId)
                    ->where(fn ($query) => $query->where('service_category_id', $this->serviceActivityGroupId)->where('vendor_id', auth()->user()->vendor_id)),
            ],
            'serviceActivityDescription' => 'nullable|string',
            'serviceActivityPrice' => 'nullable|numeric|min:0',
            'serviceActivityEstimatedDuration' => 'nullable|integer|min:1',
            'serviceActivityIsActive' => 'boolean',
        ];
    }

    public function saveServiceActivity(): void
    {
        $validated = $this->validate($this->serviceActivityRules());
        $data = [
            'vendor_id' => auth()->user()->vendor_id,
            'service_category_id' => $validated['serviceActivityGroupId'],
            'name' => $validated['serviceActivityName'],
            'description' => $validated['serviceActivityDescription'] ?: null,
            'price' => $validated['serviceActivityPrice'] === '' ? null : $validated['serviceActivityPrice'],
            'estimated_duration' => $validated['serviceActivityEstimatedDuration'] === '' ? null : $validated['serviceActivityEstimatedDuration'],
            'is_active' => $validated['serviceActivityIsActive'],
        ];

        if ($this->serviceActivityId) {
            ServiceType::where('vendor_id', auth()->user()->vendor_id)->findOrFail($this->serviceActivityId)->update($data);
            $message = 'Service activity updated successfully.';
        } else {
            ServiceType::create($data);
            $message = 'Service activity created successfully.';
        }

        $this->resetServiceActivityForm();
        session()->flash('message', $message);
    }

    public function openServiceActivityCreate(): void
    {
        $this->resetServiceActivityForm();
        $this->showServiceActivityModal = true;
    }

    public function closeServiceActivityModal(): void
    {
        $this->resetServiceActivityForm();
    }

    public function editServiceActivity(int $id): void
    {
        $activity = ServiceType::where('vendor_id', auth()->user()->vendor_id)->findOrFail($id);
        $this->serviceActivityId = $activity->id;
        $this->serviceActivityGroupId = $activity->service_category_id;
        $this->serviceActivityName = $activity->name;
        $this->serviceActivityDescription = $activity->description ?? '';
        $this->serviceActivityPrice = $activity->price;
        $this->serviceActivityEstimatedDuration = $activity->estimated_duration;
        $this->serviceActivityIsActive = (bool) $activity->is_active;
        $this->showServiceActivityModal = true;
    }

    public function deleteServiceActivity(int $id): void
    {
        $activity = ServiceType::findOrFail($id);
        $isInUse = false;

        // These are optional/legacy tables. Do not resolve relationships that
        // point to tables which are not part of the current schema.
        foreach (['mechanical_works', 'commission_price_lists'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('service_type_id', $activity->id)->exists()) {
                $isInUse = true;
                break;
            }
        }

        if ($isInUse) {
            session()->flash('message', 'This activity is already in use. Deactivate it instead of deleting it.');
            return;
        }
        $activity->delete();
        session()->flash('message', 'Service activity deleted successfully.');
    }

    protected function resetServiceActivityForm(): void
    {
        $this->reset(['serviceActivityId', 'serviceActivityGroupId', 'serviceActivityName', 'serviceActivityDescription', 'serviceActivityPrice', 'serviceActivityEstimatedDuration']);
        $this->serviceActivityIsActive = true;
        $this->showServiceActivityModal = false;
        $this->resetValidation();
    }

    public function addCatalogueGroup(): void
    {
        if (! $this->catalogueGroupId) {
            session()->flash('message', 'Select a catalogue group first.');
            return;
        }

        $group = ServiceCatalogueGroup::with(['activities' => fn ($query) => $query->where('is_active', true)])
            ->where('is_active', true)
            ->findOrFail($this->catalogueGroupId);
        $selectedActivityIds = collect($this->selectedCatalogueActivityIds)
            ->map(fn ($id) => (int) $id)
            ->intersect($group->activities->pluck('id'));

        if ($selectedActivityIds->isEmpty()) {
            session()->flash('message', 'Select at least one activity before adding this group.');
            return;
        }

        $vendorId = auth()->user()->vendor_id;
        $addedCount = 0;
        $skippedCount = 0;

        $vendorGroup = ServiceCategory::firstOrCreate(
            ['vendor_id' => $vendorId, 'name' => $group->name],
            ['description' => $group->description, 'is_active' => true]
        );

        foreach ($group->activities->whereIn('id', $selectedActivityIds) as $activity) {
            $serviceType = ServiceType::firstOrCreate(
                ['vendor_id' => $vendorId, 'service_category_id' => $vendorGroup->id, 'name' => $activity->name],
                [
                    'service_catalogue_activity_id' => $activity->id,
                    'description' => $activity->description,
                    'price' => $activity->default_price,
                    'estimated_duration' => $activity->estimated_duration,
                    'is_active' => true,
                ]
            );

            if ($serviceType->wasRecentlyCreated) {
                $addedCount++;
            } else {
                $skippedCount++;
            }
        }

        $this->catalogueGroupId = null;
        $this->selectedCatalogueActivityIds = [];
        $this->showCataloguePreview = false;
        session()->flash('message', $skippedCount > 0
            ? "{$addedCount} activities added. {$skippedCount} already existed and were skipped."
            : "{$addedCount} activities from {$group->name} have been added to your service setup.");
    }

    public function previewCatalogueGroup(): void
    {
        if (! $this->catalogueGroupId) {
            session()->flash('message', 'Select a catalogue group first.');
            return;
        }

        $group = ServiceCatalogueGroup::with(['activities' => fn ($query) => $query->where('is_active', true)])
            ->where('is_active', true)
            ->findOrFail($this->catalogueGroupId);

        $this->selectedCatalogueActivityIds = $group->activities->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->showCataloguePreview = true;
    }

    public function closeCataloguePreview(): void
    {
        $this->showCataloguePreview = false;
        $this->selectedCatalogueActivityIds = [];
    }

    public function updatedInventoryCategoryName(): void
    {
        $this->suggestInventoryCategoryCode();
    }

    public function updatedInventoryCategoryType(): void
    {
        $this->inventoryCategoryCode = '';
        $this->inventoryCategoryParentId = null;
        $this->suggestInventoryCategoryCode();
    }

    protected function inventoryCategoryRules(): array
    {
        $vendorId = (int) auth()->user()->vendor_id;

        return [
            'inventoryCategoryName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('inventory_categories', 'name')
                    ->ignore($this->inventoryCategoryId)
                    ->where(function ($query) use ($vendorId) {
                        $query->where('vendor_id', $vendorId);

                        if ($this->inventoryCategoryParentId) {
                            $query->where('parent_id', $this->inventoryCategoryParentId);
                        } else {
                            $query->whereNull('parent_id');
                        }
                    }),
            ],
            'inventoryCategoryType' => 'required|in:service_parts,wash_supplies,consumables,tools',
            'inventoryCategoryCode' => 'nullable|string|max:20',
            'inventoryCategoryDescription' => 'nullable|string|max:500',
            'inventoryCategoryParentId' => 'nullable|exists:inventory_categories,id',
            'inventoryCategoryIsActive' => 'boolean',
        ];
    }

    public function openInventoryCategoryCreate(): void
    {
        $this->resetInventoryCategoryForm();
        $this->suggestInventoryCategoryCode();
    }

    public function editInventoryCategory(int $id): void
    {
        $category = InventoryCategory::findOrFail($id);

        $this->inventoryCategoryId = $category->id;
        $this->inventoryCategoryName = $category->name;
        $this->inventoryCategoryType = $category->type;
        $this->inventoryCategoryCode = $category->code ?? '';
        $this->inventoryCategoryDescription = $category->description ?? '';
        $this->inventoryCategoryParentId = $category->parent_id;
        $this->inventoryCategoryIsActive = (bool) $category->is_active;
    }

    public function saveInventoryCategory(): void
    {
        $validated = $this->validate($this->inventoryCategoryRules());

        $data = [
            'vendor_id' => auth()->user()->vendor_id,
            'parent_id' => $validated['inventoryCategoryParentId'] ?? null,
            'name' => $validated['inventoryCategoryName'],
            'type' => $validated['inventoryCategoryType'],
            'code' => $validated['inventoryCategoryCode'] ?: null,
            'description' => $validated['inventoryCategoryDescription'] ?: null,
            'is_active' => $validated['inventoryCategoryIsActive'],
        ];

        if ($this->inventoryCategoryId) {
            InventoryCategory::findOrFail($this->inventoryCategoryId)->update($data);
            $message = 'Inventory category updated successfully.';
        } else {
            InventoryCategory::create($data);
            $message = 'Inventory category created successfully.';
        }

        $this->resetInventoryCategoryForm();
        session()->flash('message', $message);
    }

    public function deleteInventoryCategory(int $id): void
    {
        $category = InventoryCategory::findOrFail($id);

        if ($category->items()->exists()) {
            session()->flash('message', 'Remove or reassign inventory items before deleting this category.');

            return;
        }

        if ($category->children()->exists()) {
            session()->flash('message', 'Delete child categories before removing this category.');

            return;
        }

        $category->delete();

        session()->flash('message', 'Inventory category deleted successfully.');
    }

    protected function suggestInventoryCategoryCode(): void
    {
        if ($this->inventoryCategoryCode !== '' || ! $this->inventoryCategoryName) {
            return;
        }

        $vendorId = (int) auth()->user()->vendor_id;

        if (! $vendorId) {
            return;
        }

        $this->inventoryCategoryCode = NumberGeneratorHelper::generateInventoryCategoryCode(
            $this->inventoryCategoryName,
            $this->inventoryCategoryType,
            $vendorId,
            $this->inventoryCategoryId,
        );
    }

    protected function resetInventoryCategoryForm(): void
    {
        $this->reset([
            'inventoryCategoryId',
            'inventoryCategoryName',
            'inventoryCategoryCode',
            'inventoryCategoryDescription',
            'inventoryCategoryParentId',
        ]);

        $this->inventoryCategoryType = 'service_parts';
        $this->inventoryCategoryIsActive = true;
        $this->resetValidation();
    }

    public function updatedInventoryTypeCategoryId(): void
    {
        // Keep the form tidy if the category changes while creating.
    }

    protected function inventoryTypeRules(): array
    {
        return [
            'inventoryTypeName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('inventory_types', 'name')
                    ->ignore($this->inventoryTypeId)
                    ->where(fn ($query) => $query->where('inventory_category_id', $this->inventoryTypeCategoryId)),
            ],
            'inventoryTypeCategoryId' => ['required', Rule::exists('inventory_categories', 'id')->where('vendor_id', auth()->user()->vendor_id)],
        ];
    }

    public function openInventoryTypeCreate(): void
    {
        $this->resetInventoryTypeForm();
    }

    public function editInventoryType(int $id): void
    {
        $type = InventoryType::whereHas('category', fn ($q) => $q->where('vendor_id', auth()->user()->vendor_id))->findOrFail($id);

        $this->inventoryTypeId = $type->id;
        $this->inventoryTypeName = $type->name;
        $this->inventoryTypeCategoryId = $type->inventory_category_id;
    }

    public function saveInventoryType(): void
    {
        $validated = $this->validate($this->inventoryTypeRules());

        $data = [
            'name' => $validated['inventoryTypeName'],
            'inventory_category_id' => $validated['inventoryTypeCategoryId'],
        ];

        if ($this->inventoryTypeId) {
            InventoryType::whereHas('category', fn ($q) => $q->where('vendor_id', auth()->user()->vendor_id))->findOrFail($this->inventoryTypeId)->update($data);
            $message = 'Inventory type updated successfully.';
        } else {
            InventoryType::create($data);
            $message = 'Inventory type created successfully.';
        }

        $this->resetInventoryTypeForm();
        session()->flash('message', $message);
    }

    public function deleteInventoryType(int $id): void
    {
        InventoryType::whereHas('category', fn ($q) => $q->where('vendor_id', auth()->user()->vendor_id))->findOrFail($id)->delete();
        session()->flash('message', 'Inventory type deleted successfully.');
    }

    protected function resetInventoryTypeForm(): void
    {
        $this->reset(['inventoryTypeId', 'inventoryTypeName', 'inventoryTypeCategoryId']);
        $this->resetValidation();
    }

    protected function serviceTypeRules(): array
    {
        return [
            'serviceTypeName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('service_types', 'name')->ignore($this->serviceTypeId),
            ],
            'serviceTypePrice' => 'required|numeric|min:0',
            'serviceTypeEstimatedDuration' => 'required|integer|min:1',
        ];
    }

    public function openServiceTypeCreate(): void
    {
        $this->resetServiceTypeForm();
    }

    public function editServiceType(int $id): void
    {
        $type = ServiceType::findOrFail($id);

        $this->serviceTypeId = $type->id;
        $this->serviceTypeName = $type->name;
        $this->serviceTypePrice = (float) $type->price;
        $this->serviceTypeEstimatedDuration = (int) $type->estimated_duration;
    }

    public function saveServiceType(): void
    {
        $validated = $this->validate($this->serviceTypeRules());

        $data = [
            'name' => $validated['serviceTypeName'],
            'price' => $validated['serviceTypePrice'],
            'estimated_duration' => $validated['serviceTypeEstimatedDuration'],
        ];

        if ($this->serviceTypeId) {
            ServiceType::findOrFail($this->serviceTypeId)->update($data);
            $message = 'Service type updated successfully.';
        } else {
            ServiceType::create($data);
            $message = 'Service type created successfully.';
        }

        $this->resetServiceTypeForm();
        session()->flash('message', $message);
    }

    public function deleteServiceType(int $id): void
    {
        ServiceType::findOrFail($id)->delete();
        session()->flash('message', 'Service type deleted successfully.');
    }

    protected function resetServiceTypeForm(): void
    {
        $this->reset(['serviceTypeId', 'serviceTypeName']);
        $this->serviceTypePrice = 0;
        $this->serviceTypeEstimatedDuration = 30;
        $this->resetValidation();
    }

    protected function serviceCategoryRules(): array
    {
        $vendorId = (int) auth()->user()->vendor_id;
        return [
            'serviceCategoryName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('service_categories', 'name')->ignore($this->serviceCategoryId)->where(fn ($query) => $query->where('vendor_id', $vendorId)),
            ],
            'serviceCategoryDescription' => 'nullable|string',
            'serviceCategoryIsActive' => 'boolean',
        ];
    }

    public function openServiceCategoryCreate(): void
    {
        $this->resetServiceCategoryForm();
        $this->showServiceGroupModal = true;
    }

    public function closeServiceGroupModal(): void
    {
        $this->resetServiceCategoryForm();
    }

    public function editServiceCategory(int $id): void
    {
        $category = ServiceCategory::where('vendor_id', auth()->user()->vendor_id)->findOrFail($id);

        $this->serviceCategoryId = $category->id;
        $this->serviceCategoryName = $category->name;
        $this->serviceCategoryDescription = $category->description ?? '';
        $this->serviceCategoryIsActive = (bool) $category->is_active;
        $this->showServiceGroupModal = true;
    }

    public function saveServiceCategory(): void
    {
        $validated = $this->validate($this->serviceCategoryRules());

        $data = [
            'vendor_id' => auth()->user()->vendor_id,
            'name' => $validated['serviceCategoryName'],
            'description' => $validated['serviceCategoryDescription'] ?: null,
            'is_active' => $validated['serviceCategoryIsActive'],
        ];

        if ($this->serviceCategoryId) {
            ServiceCategory::where('vendor_id', auth()->user()->vendor_id)->findOrFail($this->serviceCategoryId)->update($data);
            $message = 'Service category updated successfully.';
        } else {
            ServiceCategory::create($data);
            $message = 'Service category created successfully.';
        }

        $this->resetServiceCategoryForm();
        session()->flash('message', $message);
    }

    public function deleteServiceCategory(int $id): void
    {
        ServiceCategory::where('vendor_id', auth()->user()->vendor_id)->findOrFail($id)->delete();
        session()->flash('message', 'Service category deleted successfully.');
    }

    protected function resetServiceCategoryForm(): void
    {
        $this->reset(['serviceCategoryId', 'serviceCategoryName', 'serviceCategoryDescription']);
        $this->serviceCategoryIsActive = true;
        $this->showServiceGroupModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        $vendorId = auth()->user()->vendor_id;

        return view('livewire.settings.taxonomy-component', [
            'inventoryCategories' => InventoryCategory::with('parent')
                ->where('vendor_id', $vendorId)
                ->latest()
                ->paginate(10),
            'inventoryTypes' => InventoryType::with('category')->whereHas('category', fn ($q) => $q->where('vendor_id', $vendorId))
                ->orderBy('name')
                ->get(),
            'serviceTypes' => ServiceType::with('group')->where('vendor_id', $vendorId)->orderBy('name')->get(),
            'serviceCategories' => ServiceCategory::with(['activities' => fn ($query) => $query->where('vendor_id', $vendorId)->orderBy('name')])->where('vendor_id', $vendorId)->orderBy('name')->get(),
            'catalogueGroups' => ServiceCatalogueGroup::withCount('activities')->where('is_active', true)->with(['activities' => fn ($query) => $query->where('is_active', true)->orderBy('name')])->orderBy('name')->get(),
            'inventoryCategoryParents' => InventoryCategory::where('vendor_id', $vendorId)
                ->where('type', $this->inventoryCategoryType)
                ->whereNull('parent_id')
                ->orderBy('name')
                ->get(),
            'inventoryTypeCategories' => InventoryCategory::where('vendor_id', $vendorId)
                ->orderBy('name')
                ->get(),
        ])->layout('components.layouts.app', ['title' => 'Master data categories and types']);
    }
}
