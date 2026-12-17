<div class="gh-page">
    <div><div class="gh-eyebrow">Build your business reference data</div><h1 style="font-size:25px;font-weight:700;">Master data</h1><p class="gh-muted" style="margin-top:8px;max-width:780px;">Set up the reusable information behind daily work. Start with the items marked Recommended, then add optional records when your business needs them. These checks guide setup; they do not block orders.</p></div>
    <x-garage-setup />
    @can('view_settings')
        <section class="gh-card gh-card--pad" style="margin-bottom:16px;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
                <div>
                    <div class="gh-eyebrow">Services</div>
                    <h2 class="gh-card__title" style="margin-top:4px;">Service groups and activities</h2>
                    <p class="gh-muted" style="margin-top:6px;">Create groups such as Electrical works or Brake change, then add the activities your team performs under each group. Prices can be added later in service templates.</p>
                </div>
                <a href="{{ route('master-data.taxonomy', ['section' => 'service_setup']) }}" class="gh-btn gh-btn--primary">Open service setup</a>
            </div>
        </section>
    @endcan
    <div class="gh-card gh-card--flush"><div class="gh-table-scroll"><table class="gh-table"><caption class="sr-only">Master data setup directory</caption><thead><tr><th>Master data</th><th>What to add</th><th>Availability</th><th>Setup</th><th></th></tr></thead><tbody>
        @forelse($items as $item)<tr wire:key="master-{{ $item['id'] }}"><td><strong>{{ $item['label'] }}</strong><p class="gh-hint">{{ $item['scope'] }}</p></td><td style="min-width:230px;max-width:410px;white-space:normal;">{{ $item['description'] }}<p class="gh-muted" style="margin-top:5px;">Example: {{ $item['example'] }}</p></td><td><span class="gh-badge {{ $item['ready'] ? 'gh-badge--success' : 'gh-badge--warning' }}">{{ $item['ready'] ? ($item['id'] === 'profile' ? 'Complete' : $item['count'].' available') : 'Not added yet' }}</span></td><td>{{ $item['required'] ? 'Recommended' : 'Optional' }}</td><td>@if($item['canOpen'])<a href="{{ $item['url'] }}" class="gh-btn gh-btn--sm">{{ $item['ready'] ? 'Review' : 'Set up' }}</a>@else<span class="gh-hint">Ask your administrator</span>@endif</td></tr>
        @empty<tr><td colspan="5">This directory is for garage and car-wash businesses.</td></tr>@endforelse
    </tbody></table></div></div>
    <section class="gh-card gh-card--pad"><h2 class="gh-card__title">Business preferences and permissions</h2><p class="gh-muted" style="margin:8px 0;">Review invoice details, tax defaults and notification preferences separately. Availability of a reference record does not confirm that its values suit your business.</p><div style="display:flex;flex-wrap:wrap;gap:12px;">@can('view_settings')<a href="{{ route('settings') }}" class="gh-btn">Business preferences</a>@endcan @can('manage_roles')<a href="{{ route('roles.index') }}" class="gh-btn">Roles and permissions</a>@endcan</div></section>
</div>
