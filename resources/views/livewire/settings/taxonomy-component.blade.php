<div class="{{ $standalone ? 'gh-page' : 'gh-stack' }}">
    <div class="gh-card gh-card--pad">
        <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:14px;">
            <div>
                <div class="gh-eyebrow">System taxonomy</div>
                <div class="gh-card__title" style="margin-top:4px;">{{ $serviceOnly ? 'Service groups and activities' : 'Inventory categories and types' }}</div>
                <p class="gh-muted" style="font-size:12px; margin-top:4px;">{{ $serviceOnly ? 'Create broad groups such as Electrical works, then add the activities your team performs under each group. Pricing can be added later in service templates or when creating the job.' : 'Inventory categories group your stock (for example, Filters); inventory types divide a group further (Oil filters and Air filters).' }}</p>
            </div>
            @if (session()->has('message'))
                <div class="gh-badge gh-badge--success" style="font-size:12px; padding:8px 12px;">{{ session('message') }}</div>
            @endif
        </div>

        @unless($serviceOnly)<div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:16px;">
            <button type="button" wire:click="setSection('inventory_categories')" class="gh-chip gh-chip--round {{ $section === 'inventory_categories' ? 'is-active' : '' }}">
                Inventory Categories <span class="gh-badge {{ $section === 'inventory_categories' ? 'gh-badge--primary' : '' }}" style="margin-left:4px;">{{ $inventoryCategories->total() }}</span>
            </button>
            <button type="button" wire:click="setSection('inventory_types')" class="gh-chip gh-chip--round {{ $section === 'inventory_types' ? 'is-active' : '' }}">
                Inventory Types <span class="gh-badge {{ $section === 'inventory_types' ? 'gh-badge--primary' : '' }}" style="margin-left:4px;">{{ $inventoryTypes->count() }}</span>
            </button>
        </div>@endunless

        @if($serviceOnly)
            <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin-top:16px;">
                <button type="button" wire:click="openServiceCategoryCreate" class="gh-btn gh-btn--primary">+ New service group</button>
                <button type="button" wire:click="openServiceActivityCreate" class="gh-btn">+ New activity</button>
                <div class="gh-field" style="min-width:260px; flex:1; max-width:420px;">
                    <span class="gh-label">Catalogue group</span>
                    <select wire:model.live="catalogueGroupId" class="gh-select" style="width:100%;">
                        <option value="">Select a common group...</option>
                        @foreach($catalogueGroups as $catalogueGroup)
                            <option value="{{ $catalogueGroup->id }}">{{ $catalogueGroup->name }} ({{ $catalogueGroup->activities_count }} activities)</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" wire:click="previewCatalogueGroup" wire:loading.attr="disabled" class="gh-btn" @disabled(!$catalogueGroupId)>Preview group</button>
            </div>
        @endif
    @if(!$serviceOnly)
    </div>
    @endif

    @if($section === 'inventory_categories')
        <div class="gh-grid-2">
            <div class="gh-card gh-card--pad">
                <div style="margin-bottom:14px;">
                    <div class="gh-card__title">{{ $inventoryCategoryId ? 'Edit Inventory Category' : 'New Inventory Category' }}</div>
                    <p class="gh-muted" style="font-size:12px; margin-top:2px;">Categories are scoped to your vendor and can auto-generate a code if left blank.</p>
                </div>

                <form wire:submit.prevent="saveInventoryCategory" class="gh-stack">
                    <div class="gh-grid-2">
                        <div class="gh-field" style="grid-column:1/-1;">
                            <span class="gh-label">Name *</span>
                            <input type="text" wire:model.live="inventoryCategoryName" class="gh-input" style="width:100%;">
                            @error('inventoryCategoryName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div class="gh-field">
                            <span class="gh-label">Type *</span>
                            <select wire:model.live="inventoryCategoryType" class="gh-select" style="width:100%;">
                                <option value="service_parts">Service Parts</option>
                                <option value="wash_supplies">Wash Supplies</option>
                                <option value="consumables">Consumables</option>
                                <option value="tools">Tools</option>
                            </select>
                            @error('inventoryCategoryType') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div class="gh-field">
                            <span class="gh-label">Parent Category</span>
                            <select wire:model="inventoryCategoryParentId" class="gh-select" style="width:100%;">
                                <option value="">None</option>
                                @foreach($inventoryCategoryParents as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                                @endforeach
                            </select>
                            @error('inventoryCategoryParentId') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div class="gh-field">
                            <span class="gh-label">Code</span>
                            <input type="text" wire:model.defer="inventoryCategoryCode" class="gh-input" style="width:100%;" placeholder="Auto-generated if left blank">
                            <span class="gh-hint">If blank, the system will generate a code on save.</span>
                            @error('inventoryCategoryCode') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div class="gh-field" style="grid-column:1/-1;">
                            <span class="gh-label">Description</span>
                            <textarea wire:model.defer="inventoryCategoryDescription" rows="3" class="gh-input" style="width:100%;"></textarea>
                            @error('inventoryCategoryDescription') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div style="grid-column:1/-1;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" wire:model="inventoryCategoryIsActive">
                                <span style="font-weight:600; font-size:12.5px;">Active</span>
                            </label>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                        @if($inventoryCategoryId)
                            <button type="button" wire:click="resetInventoryCategoryForm" class="gh-btn">Cancel</button>
                        @endif
                        <button type="submit" class="gh-btn gh-btn--primary">{{ $inventoryCategoryId ? 'Update' : 'Create' }} Category</button>
                    </div>
                </form>
            </div>

            <div class="gh-card gh-card--flush">
                <div class="gh-table-scroll">
                    <table class="gh-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Code</th>
                                <th>Parent</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inventoryCategories as $category)
                                <tr>
                                    <td style="font-weight:700;">{{ $category->name }}</td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $category->type)) }}</td>
                                    <td class="gh-muted" style="font-family:monospace; font-size:11px;">{{ $category->code ?? 'Auto' }}</td>
                                    <td class="gh-muted">{{ $category->parent?->name ?? '-' }}</td>
                                    <td>
                                        <span class="gh-badge {{ $category->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">
                                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="dropdown dropdown-end">
                                            <button tabindex="0" type="button" class="gh-btn gh-btn--sm">⋯</button>
                                            <ul tabindex="0" class="dropdown-content z-[1] menu p-2 shadow-lg bg-base-100 rounded-box w-40 border border-base-300">
                                                <li><button type="button" wire:click="editInventoryCategory({{ $category->id }})">Edit</button></li>
                                                <li><button type="button" onclick="if (confirm('Delete this inventory category?')) { $wire.deleteInventoryCategory({{ $category->id }}) }" style="color:var(--gh-error);">Delete</button></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No inventory categories found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div style="padding:12px 16px; border-top:1px solid var(--gh-hairline);">
                    {{ $inventoryCategories->links() }}
                </div>
            </div>
        </div>
    @endif

    @if($section === 'inventory_types')
        <div class="gh-grid-2">
            <div class="gh-card gh-card--pad">
                <div style="margin-bottom:14px;">
                    <div class="gh-card__title">{{ $inventoryTypeId ? 'Edit Inventory Type' : 'New Inventory Type' }}</div>
                    <p class="gh-muted" style="font-size:12px; margin-top:2px;">Inventory types live under a chosen inventory category.</p>
                </div>

                <form wire:submit.prevent="saveInventoryType" class="gh-stack">
                    <div class="gh-field">
                        <span class="gh-label">Name *</span>
                        <input type="text" wire:model.defer="inventoryTypeName" class="gh-input" style="width:100%;">
                        @error('inventoryTypeName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>

                    <div class="gh-field">
                        <span class="gh-label">Inventory Category *</span>
                        <select wire:model="inventoryTypeCategoryId" class="gh-select" style="width:100%;">
                            <option value="">Select category...</option>
                            @foreach($inventoryTypeCategories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }} ({{ str_replace('_', ' ', $category->type) }})</option>
                            @endforeach
                        </select>
                        @error('inventoryTypeCategoryId') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                        @if($inventoryTypeId)
                            <button type="button" wire:click="resetInventoryTypeForm" class="gh-btn">Cancel</button>
                        @endif
                        <button type="submit" class="gh-btn gh-btn--primary">{{ $inventoryTypeId ? 'Update' : 'Create' }} Type</button>
                    </div>
                </form>
            </div>

            <div class="gh-card gh-card--flush">
                <div class="gh-table-scroll">
                    <table class="gh-table">
                        <thead><tr><th>Name</th><th>Category</th><th></th></tr></thead>
                        <tbody>
                            @forelse($inventoryTypes as $type)
                                <tr>
                                    <td style="font-weight:700;">{{ $type->name }}</td>
                                    <td class="gh-muted">{{ $type->category?->name ?? '-' }}</td>
                                    <td style="text-align:right;">
                                        <div class="dropdown dropdown-end">
                                            <button tabindex="0" type="button" class="gh-btn gh-btn--sm">⋯</button>
                                            <ul tabindex="0" class="dropdown-content z-[1] menu p-2 shadow-lg bg-base-100 rounded-box w-40 border border-base-300">
                                                <li><button type="button" wire:click="editInventoryType({{ $type->id }})">Edit</button></li>
                                                <li><button type="button" onclick="if (confirm('Delete this inventory type?')) { $wire.deleteInventoryType({{ $type->id }}) }" style="color:var(--gh-error);">Delete</button></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No inventory types found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($section === 'service_setup')
        <div class="gh-stack">
            @if($showServiceGroupModal)
            <div class="modal modal-open" role="dialog" aria-modal="true" aria-labelledby="service-group-modal-title">
                <div class="modal-box gh-card gh-card--pad" style="max-width:34rem;">
                <div class="gh-card gh-card--pad">
                    <div id="service-group-modal-title" class="gh-card__title">{{ $serviceCategoryId ? 'Edit service group' : 'New service group' }}</div>
                    <form wire:submit.prevent="saveServiceGroup" class="gh-stack" style="margin-top:14px;">
                        <div class="gh-field">
                            <span class="gh-label">Group name *</span>
                            <input type="text" wire:model.defer="serviceCategoryName" class="gh-input" style="width:100%;" placeholder="Electrical works">
                            @error('serviceCategoryName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>
                        <div class="gh-field">
                            <span class="gh-label">Description</span>
                            <textarea wire:model.defer="serviceCategoryDescription" rows="3" class="gh-input" style="width:100%;" placeholder="Electrical diagnosis and repairs."></textarea>
                        </div>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;"><input type="checkbox" wire:model="serviceCategoryIsActive"><span style="font-weight:600; font-size:12.5px;">Active</span></label>
                        <div style="display:flex; justify-content:flex-end; gap:8px;">
                            @if($serviceCategoryId)<button type="button" wire:click="closeServiceGroupModal" class="gh-btn">Cancel</button>@endif
                            <button type="submit" class="gh-btn gh-btn--primary">{{ $serviceCategoryId ? 'Update' : 'Create' }} group</button>
                        </div>
                    </form>
                </div>
                </div>
                <div class="modal-backdrop" wire:click="closeServiceGroupModal"></div>
            </div>
            @endif

            @if($showServiceActivityModal)
            <div class="modal modal-open" role="dialog" aria-modal="true" aria-labelledby="service-activity-modal-title">
                <div class="modal-box gh-card gh-card--pad" style="max-width:42rem;">
                <div class="gh-card gh-card--pad">
                    <div id="service-activity-modal-title" class="gh-card__title">{{ $serviceActivityId ? 'Edit service activity' : 'New service activity' }}</div>
                    <form wire:submit.prevent="saveServiceActivity" class="gh-stack" style="margin-top:14px;">
                        <div class="gh-field">
                            <span class="gh-label">Service group *</span>
                            <select wire:model="serviceActivityGroupId" class="gh-select" style="width:100%;"><option value="">Select group...</option>@foreach($serviceCategories as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</select>
                            @error('serviceActivityGroupId') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>
                        <div class="gh-field"><span class="gh-label">Activity name *</span><input type="text" wire:model.defer="serviceActivityName" class="gh-input" style="width:100%;" placeholder="Dashboard wiring">@error('serviceActivityName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror</div>
                        <div class="gh-grid-2">
                            <div class="gh-field"><span class="gh-label">Default price (optional)</span><input type="number" min="0" step="0.01" wire:model.defer="serviceActivityPrice" class="gh-input" style="width:100%;" placeholder="Set later">@error('serviceActivityPrice') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror</div>
                            <div class="gh-field"><span class="gh-label">Duration (optional)</span><input type="number" min="1" wire:model.defer="serviceActivityEstimatedDuration" class="gh-input" style="width:100%;" placeholder="Minutes">@error('serviceActivityEstimatedDuration') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror</div>
                        </div>
                        <div class="gh-field"><span class="gh-label">Description</span><textarea wire:model.defer="serviceActivityDescription" rows="2" class="gh-input" style="width:100%;"></textarea></div>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;"><input type="checkbox" wire:model="serviceActivityIsActive"><span style="font-weight:600; font-size:12.5px;">Active</span></label>
                        <div style="display:flex; justify-content:flex-end; gap:8px;"><button type="button" wire:click="closeServiceActivityModal" class="gh-btn">Cancel</button><button type="submit" class="gh-btn gh-btn--primary">{{ $serviceActivityId ? 'Update' : 'Add' }} activity</button></div>
                    </form>
                </div>
                </div>
                <div class="modal-backdrop" wire:click="closeServiceActivityModal"></div>
            </div>
            @endif

            <div style="margin-top:18px; padding-top:18px; border-top:1px solid var(--gh-border);">
                <div class="gh-card__title">Common service catalogue</div>
                <p class="gh-muted" style="font-size:12px; margin-top:4px;">Choose a group from the admin catalogue to copy its activities into your garage. The copied services belong to your garage and can be edited later.</p>

            @if($showCataloguePreview && $catalogueGroupId)
                @php($previewGroup = $catalogueGroups->firstWhere('id', (int) $catalogueGroupId))
                @if($previewGroup)
                    <div class="modal modal-open" role="dialog" aria-modal="true" aria-labelledby="catalogue-preview-title">
                        <div class="modal-box gh-card gh-card--pad" style="max-width:46rem;">
                            <div class="gh-card__title" id="catalogue-preview-title">Preview service group</div>
                            <p class="gh-muted" style="font-size:12px; margin-top:4px;">Review the activities below. They will be copied into your garage as editable services only after you confirm.</p>
                            <div style="margin-top:14px;"><strong>{{ $previewGroup->name }}</strong>@if($previewGroup->description)<div class="gh-muted" style="font-size:12px; margin-top:4px;">{{ $previewGroup->description }}</div>@endif</div>
                            <p class="gh-muted" style="font-size:12px; margin-top:12px;">Untick any activities you do not want to add.</p>
                            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:8px;">
                                @foreach($previewGroup->activities as $previewActivity)
                                    <label class="gh-chip" style="display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox" wire:model="selectedCatalogueActivityIds" value="{{ $previewActivity->id }}"> {{ $previewActivity->name }}</label>
                                @endforeach
                            </div>
                            <div class="gh-card gh-card--flush" style="margin-top:10px; max-height:280px; overflow:auto;"><table class="gh-table"><thead><tr><th>Activity</th><th>Description</th><th>Duration</th><th>Price</th></tr></thead><tbody>
                                @foreach($previewGroup->activities as $previewActivity)
                                    <tr><td><strong>{{ $previewActivity->name }}</strong></td><td class="gh-muted" style="font-size:11px;">{{ $previewActivity->description ?: '—' }}</td><td>{{ $previewActivity->estimated_duration ? $previewActivity->estimated_duration.' min' : 'Set later' }}</td><td>{{ $previewActivity->default_price === null ? 'Set later' : 'UGX '.number_format($previewActivity->default_price, 0) }}</td></tr>
                                @endforeach
                            </tbody></table></div>
                            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;"><button type="button" wire:click="closeCataloguePreview" class="gh-btn">Cancel</button><button type="button" wire:click="addCatalogueGroup" wire:loading.attr="disabled" class="gh-btn gh-btn--primary" @disabled(count($selectedCatalogueActivityIds) === 0)>Add selected activities</button></div>
                        </div>
                        <div class="modal-backdrop" wire:click="closeCataloguePreview"></div>
                    </div>
                @endif
            @endif

            <div class="gh-table-scroll" style="margin-top:18px;">
                <table class="gh-table"><thead><tr><th>Service group</th><th>Activity</th><th>Default price</th><th>Duration</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead><tbody>
                    @forelse($serviceCategories as $group)
                        @forelse($group->activities as $activity)
                            <tr>
                                @if($loop->first)
                                    <td rowspan="{{ $group->activities->count() }}" style="vertical-align:top;"><strong>{{ $group->name }}</strong>@if($group->description)<div class="gh-muted" style="font-size:11px;">{{ $group->description }}</div>@endif<div style="margin-top:8px;"><button type="button" wire:click="editServiceGroup({{ $group->id }})" class="gh-btn gh-btn--sm">Edit group</button></div></td>
                                @endif
                                <td><strong>{{ $activity->name }}</strong>@if($activity->description)<div class="gh-muted" style="font-size:11px;">{{ $activity->description }}</div>@endif</td>
                                <td>{{ $activity->price === null ? 'Set later' : 'UGX '.number_format($activity->price, 0) }}</td>
                                <td>{{ $activity->estimated_duration ? $activity->estimated_duration.' min' : 'Set later' }}</td>
                                <td><span class="gh-badge {{ $activity->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">{{ $activity->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td style="text-align:right; white-space:nowrap;"><button type="button" wire:click="editServiceActivity({{ $activity->id }})" class="gh-btn gh-btn--sm">Edit</button><button type="button" wire:click="deleteServiceActivity({{ $activity->id }})" class="gh-btn gh-btn--sm" style="color:var(--gh-error);">Delete</button></td>
                            </tr>
                        @empty
                            <tr><td><strong>{{ $group->name }}</strong>@if($group->description)<div class="gh-muted" style="font-size:11px;">{{ $group->description }}</div>@endif</td><td class="gh-muted">No activities yet</td><td>—</td><td>—</td><td><span class="gh-badge {{ $group->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span></td><td style="text-align:right; white-space:nowrap;"><button type="button" wire:click="editServiceGroup({{ $group->id }})" class="gh-btn gh-btn--sm">Edit group</button><button type="button" wire:click="deleteServiceGroup({{ $group->id }})" class="gh-btn gh-btn--sm" style="color:var(--gh-error);">Delete</button></td></tr>
                        @endforelse
                    @empty
                        <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No service groups found.</td></tr>
                    @endforelse
                    @foreach($serviceTypes->whereNull('service_category_id') as $activity)
                        <tr><td><span class="gh-muted">Unassigned</span></td><td><strong>{{ $activity->name }}</strong>@if($activity->description)<div class="gh-muted" style="font-size:11px;">{{ $activity->description }}</div>@endif</td><td>{{ $activity->price === null ? 'Set later' : 'UGX '.number_format($activity->price, 0) }}</td><td>{{ $activity->estimated_duration ? $activity->estimated_duration.' min' : 'Set later' }}</td><td><span class="gh-badge {{ $activity->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">{{ $activity->is_active ? 'Active' : 'Inactive' }}</span></td><td style="text-align:right; white-space:nowrap;"><button type="button" wire:click="editServiceActivity({{ $activity->id }})" class="gh-btn gh-btn--sm">Edit</button><button type="button" wire:click="deleteServiceActivity({{ $activity->id }})" class="gh-btn gh-btn--sm" style="color:var(--gh-error);">Delete</button></td></tr>
                    @endforeach
                </tbody></table>
            </div>
            </div>

            @if(false)
            <div class="gh-card gh-card--flush">
                <div class="gh-table-scroll"><table class="gh-table"><thead><tr><th>Service group</th><th>Activities</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead><tbody>
                    @forelse($serviceCategories as $group)
                        <tr>
                            <td><strong>{{ $group->name }}</strong>@if($group->description)<div class="gh-muted" style="font-size:11px;">{{ $group->description }}</div>@endif</td>
                            <td><div style="display:flex; flex-wrap:wrap; gap:5px;">@forelse($group->activities as $activity)<span class="gh-badge">{{ $activity->name }}@if($activity->price !== null) · UGX {{ number_format($activity->price, 0) }}@endif</span>@empty<span class="gh-muted">No activities yet</span>@endforelse</div></td>
                            <td><span class="gh-badge {{ $group->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td style="text-align:right; white-space:nowrap;"><button type="button" wire:click="editServiceGroup({{ $group->id }})" class="gh-btn gh-btn--sm">Edit group</button><button type="button" wire:click="deleteServiceGroup({{ $group->id }})" class="gh-btn gh-btn--sm" style="color:var(--gh-error);">Delete</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No service groups found.</td></tr>
                    @endforelse
                </tbody></table></div>
            </div>

            <div class="gh-card gh-card--flush"><div class="gh-table-scroll"><table class="gh-table"><thead><tr><th>Activity</th><th>Group</th><th>Default price</th><th>Duration</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead><tbody>
                @forelse($serviceTypes as $activity)
                    <tr><td><strong>{{ $activity->name }}</strong>@if($activity->description)<div class="gh-muted" style="font-size:11px;">{{ $activity->description }}</div>@endif</td><td>{{ $activity->group?->name ?? 'Unassigned' }}</td><td>{{ $activity->price === null ? 'Set later' : 'UGX '.number_format($activity->price, 0) }}</td><td>{{ $activity->estimated_duration ? $activity->estimated_duration.' min' : 'Set later' }}</td><td><span class="gh-badge {{ $activity->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">{{ $activity->is_active ? 'Active' : 'Inactive' }}</span></td><td style="text-align:right; white-space:nowrap;"><button type="button" wire:click="editServiceActivity({{ $activity->id }})" class="gh-btn gh-btn--sm">Edit</button><button type="button" wire:click="deleteServiceActivity({{ $activity->id }})" class="gh-btn gh-btn--sm" style="color:var(--gh-error);">Delete</button></td></tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No service activities found.</td></tr>
                @endforelse
            </tbody></table></div></div>
            @endif
        </div>
    @endif

    @if($serviceOnly)
    </div>
    @endif

    @if($section === 'service_types')
        <div class="gh-grid-2">
            <div class="gh-card gh-card--pad">
                <div style="margin-bottom:14px;">
                    <div class="gh-card__title">{{ $serviceTypeId ? 'Edit Service Type' : 'New Service Type' }}</div>
                    <p class="gh-muted" style="font-size:12px; margin-top:2px;">Set the core price and duration used by job cards and other service flows.</p>
                </div>

                <form wire:submit.prevent="saveServiceType" class="gh-stack">
                    <div class="gh-grid-2">
                        <div class="gh-field" style="grid-column:1/-1;">
                            <span class="gh-label">Name *</span>
                            <input type="text" wire:model.defer="serviceTypeName" class="gh-input" style="width:100%;">
                            @error('serviceTypeName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div class="gh-field">
                            <span class="gh-label">Price (UGX) *</span>
                            <input type="number" wire:model.defer="serviceTypePrice" min="0" step="0.01" class="gh-input" style="width:100%;">
                            @error('serviceTypePrice') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>

                        <div class="gh-field">
                            <span class="gh-label">Duration (minutes) *</span>
                            <input type="number" wire:model.defer="serviceTypeEstimatedDuration" min="1" class="gh-input" style="width:100%;">
                            @error('serviceTypeEstimatedDuration') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                        @if($serviceTypeId)
                            <button type="button" wire:click="resetServiceTypeForm" class="gh-btn">Cancel</button>
                        @endif
                        <button type="submit" class="gh-btn gh-btn--primary">{{ $serviceTypeId ? 'Update' : 'Create' }} Service Type</button>
                    </div>
                </form>
            </div>

            <div class="gh-card gh-card--flush">
                <div class="gh-table-scroll">
                    <table class="gh-table">
                        <thead><tr><th>Name</th><th>Price</th><th>Duration</th><th></th></tr></thead>
                        <tbody>
                            @forelse($serviceTypes as $type)
                                <tr>
                                    <td style="font-weight:700;">{{ $type->name }}</td>
                                    <td class="is-num">UGX {{ number_format($type->price, 2) }}</td>
                                    <td class="gh-muted">{{ $type->estimated_duration }} min</td>
                                    <td style="text-align:right;">
                                        <div class="dropdown dropdown-end">
                                            <button tabindex="0" type="button" class="gh-btn gh-btn--sm">⋯</button>
                                            <ul tabindex="0" class="dropdown-content z-[1] menu p-2 shadow-lg bg-base-100 rounded-box w-40 border border-base-300">
                                                <li><button type="button" wire:click="editServiceType({{ $type->id }})">Edit</button></li>
                                                <li><button type="button" onclick="if (confirm('Delete this service type?')) { $wire.deleteServiceType({{ $type->id }}) }" style="color:var(--gh-error);">Delete</button></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No service types found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($section === 'service_categories')
        <div class="gh-grid-2">
            <div class="gh-card gh-card--pad">
                <div style="margin-bottom:14px;">
                    <div class="gh-card__title">{{ $serviceCategoryId ? 'Edit Service Category' : 'New Service Category' }}</div>
                    <p class="gh-muted" style="font-size:12px; margin-top:2px;">Add broad shared labels such as Maintenance or Brakes and suspension. Describe the work included. Prices and job lines are set up separately in Service types and Service templates.</p>
                </div>

                <form wire:submit.prevent="saveServiceCategory" class="gh-stack">
                    <div class="gh-field">
                        <span class="gh-label">Name *</span>
                        <input type="text" wire:model.defer="serviceCategoryName" class="gh-input" style="width:100%;">
                        @error('serviceCategoryName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>

                    <div class="gh-field">
                        <span class="gh-label">Description</span>
                        <textarea wire:model.defer="serviceCategoryDescription" rows="3" class="gh-input" style="width:100%;"></textarea>
                        @error('serviceCategoryDescription') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" wire:model="serviceCategoryIsActive">
                            <span style="font-weight:600; font-size:12.5px;">Active</span>
                        </label>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                        @if($serviceCategoryId)
                            <button type="button" wire:click="resetServiceCategoryForm" class="gh-btn">Cancel</button>
                        @endif
                        <button type="submit" class="gh-btn gh-btn--primary">{{ $serviceCategoryId ? 'Update' : 'Create' }} Category</button>
                    </div>
                </form>
            </div>

            <div class="gh-card gh-card--flush">
                <div class="gh-table-scroll">
                    <table class="gh-table">
                        <thead><tr><th>Name</th><th>Description</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse($serviceCategories as $category)
                                <tr>
                                    <td style="font-weight:700;">{{ $category->name }}</td>
                                    <td class="gh-muted">{{ $category->description ?: '-' }}</td>
                                    <td>
                                        <span class="gh-badge {{ $category->is_active ? 'gh-badge--success' : 'gh-badge--warning' }}">
                                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="dropdown dropdown-end">
                                            <button tabindex="0" type="button" class="gh-btn gh-btn--sm">⋯</button>
                                            <ul tabindex="0" class="dropdown-content z-[1] menu p-2 shadow-lg bg-base-100 rounded-box w-40 border border-base-300">
                                                <li><button type="button" wire:click="editServiceCategory({{ $category->id }})">Edit</button></li>
                                                <li><button type="button" onclick="if (confirm('Delete this service category?')) { $wire.deleteServiceCategory({{ $category->id }}) }" style="color:var(--gh-error);">Delete</button></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--gh-ink-faint);">No service categories found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
