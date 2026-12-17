<div class="gh-page">
    <div style="display:flex; justify-content:space-between; gap:16px; align-items:flex-start; flex-wrap:wrap; margin-bottom:18px;">
        <div><span class="gh-badge gh-badge--primary">Platform Admin</span><div style="font-size:21px; font-weight:700; margin-top:8px;">Service catalogue</div><p class="gh-muted" style="font-size:12.5px; margin-top:4px;">Manage common service groups that garages can copy into their own vendor setup.</p></div>
    </div>

    @if(session('success'))<div class="gh-alert gh-alert--success" style="margin-bottom:14px;">{{ session('success') }}</div>@endif

    <div class="gh-card gh-card--pad" style="margin-bottom:14px;">
        <div class="gh-card__title">Import common services</div>
        <p class="gh-muted" style="font-size:12px; margin-top:4px;">CSV columns: Service Group, Activity, Description, Estimated Duration (mins), Common Linked Parts, Default Price, Status.</p>
        <form wire:submit.prevent="importCsv" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; margin-top:12px;">
            <div class="gh-field" style="min-width:280px;"><span class="gh-label">CSV file</span><input type="file" wire:model="csvFile" accept=".csv,.txt" class="gh-input" style="width:100%;">@error('csvFile')<span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span>@enderror</div>
            <button type="submit" class="gh-btn gh-btn--primary">Import CSV</button>
        </form>
    </div>

    <div class="gh-card gh-card--flush"><div class="gh-table-scroll"><table class="gh-table"><thead><tr><th>Service group</th><th>Activities</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead><tbody>
        @forelse($groups as $group)
            <tr><td><strong>{{ $group->name }}</strong></td><td>{{ $group->activities_count }}</td><td><span class="gh-badge {{ $group->is_active ? 'gh-badge--success' : 'gh-badge--error' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span></td><td style="text-align:right;"><button type="button" wire:click="toggleGroup({{ $group->id }})" class="gh-btn gh-btn--sm">{{ $group->is_active ? 'Deactivate' : 'Activate' }}</button></td></tr>
            @foreach($group->activities as $activity)<tr><td></td><td><strong>{{ $activity->name }}</strong>@if($activity->description)<div class="gh-muted" style="font-size:11px;">{{ $activity->description }}</div>@endif</td><td>{{ $activity->estimated_duration ? $activity->estimated_duration.' min' : 'Set later' }}</td><td></td></tr>@endforeach
        @empty<tr><td colspan="4" style="text-align:center; padding:40px;">No catalogue entries yet. Import the common services CSV above.</td></tr>@endforelse
    </tbody></table></div></div>
</div>
