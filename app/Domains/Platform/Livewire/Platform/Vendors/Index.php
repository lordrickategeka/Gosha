<?php

namespace App\Domains\Platform\Livewire\Platform\Vendors;

use App\Domains\Platform\Models\Vendor;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $search = '';

    public $statusFilter = '';

    public $typeFilter = '';

    public string $supplierReview = '';

    public function updatingSupplierReview(): void
    {
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingTypeFilter()
    {
        $this->resetPage();
    }

    public function toggleStatus(Vendor $vendor)
    {
        $vendor->update([
            'status' => $vendor->status === 'suspended' ? 'active' : 'suspended',
        ]);

        session()->flash('success', "Vendor {$vendor->name} has been ".($vendor->status === 'suspended' ? 'suspended' : 'activated').'.');
    }

    public function toggleSupplierVerification(Vendor $vendor)
    {
        $this->authorize('verify_catalog_products');

        $vendor->update(['is_verified_supplier' => ! $vendor->is_verified_supplier]);

        session()->flash('success', "Vendor {$vendor->name} has been ".($vendor->is_verified_supplier ? 'verified' : 'unverified').' as a supplier.');
    }

    public function restoreVendor(int $vendorId): void
    {
        $this->authorize('delete_vendors');
        $vendor = Vendor::onlyTrashed()->findOrFail($vendorId);
        $vendor->restore();
        session()->flash('success', "Vendor {$vendor->name} was restored.");
    }

    public function render()
    {
        $query = Vendor::withCount(['branches', 'users'])
            ->with('billingConfig');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->typeFilter) {
            $query->where('vendor_type', $this->typeFilter);
        }
        if (in_array($this->supplierReview, ['pending', 'verified'], true)) {
            $query->whereIn('vendor_type', ['supplier', 'hybrid'])->where('is_verified_supplier', $this->supplierReview === 'verified');
        }

        $vendors = $query->latest()->paginate(10);
        $deletedVendors = Vendor::onlyTrashed()->withCount('users')->latest('deleted_at')->get();

        $stats = [
            'total' => Vendor::count(),
            'active' => Vendor::where('status', 'active')->count(),
            'trial' => Vendor::where('status', 'trial')->count(),
            'suspended' => Vendor::where('status', 'suspended')->count(),
        ];

        return view('livewire.platform.vendors.index', compact('vendors', 'stats', 'deletedVendors'));
    }
}
