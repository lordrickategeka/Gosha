<div class="gh-page">
    <div>
        <span class="gh-badge gh-badge--warning">Platform Admin</span>
        <div style="font-size:21px; font-weight:700; letter-spacing:-0.02em; margin-top:8px;">API Integrations</div>
        <p class="gh-muted" style="font-size:12.5px; margin-top:4px;">Manage service credentials, activation status, and webhook endpoints.</p>
    </div>

    <div class="gh-split">
        <div class="gh-card gh-card--pad">
            <div class="gh-card__title" style="margin-bottom:12px;">Services</div>
            <div class="gh-stack" style="gap:6px;">
                @foreach ($providers as $providerKey => $provider)
                    @php
                        $providerIntegration = $integrations->get($providerKey);
                        $isSelected = $selectedProvider === $providerKey;
                    @endphp
                    <button
                        wire:click="selectProvider('{{ $providerKey }}')"
                        class="gh-nav-item {{ $isSelected ? 'is-active' : '' }}"
                        style="width:100%; justify-content:space-between;"
                    >
                        <span>{{ $provider['label'] }}</span>
                        @if ($providerIntegration)
                            <span class="gh-badge {{ $providerIntegration->is_active ? 'gh-badge--success' : '' }}">
                                {{ $providerIntegration->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        @else
                            <span class="gh-badge">Not Configured</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div class="gh-card gh-card--pad">
            <div class="gh-card__title">{{ $providers[$selectedProvider]['label'] ?? ucfirst($selectedProvider) }} Configuration</div>
            <p class="gh-muted" style="font-size:12px; margin:4px 0 16px;">{{ $providers[$selectedProvider]['description'] ?? '' }}</p>

            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin-bottom:16px;">
                <input type="checkbox" wire:model="isActive">
                <span style="font-weight:600; font-size:12.5px;">Set integration as active</span>
            </label>

            @if ($selectedProvider === 'whatsapp')
                @include('livewire.platform.integrations.forms.whatsapp')
            @elseif ($selectedProvider === 'email')
                @include('livewire.platform.integrations.forms.email')
            @elseif ($selectedProvider === 'flutterwave')
                @include('livewire.platform.integrations.forms.flutterwave')
            @elseif ($selectedProvider === 'onepass')
                <div class="gh-grid-2">
                    <div class="gh-field">
                        <label for="integration-base_url" class="gh-label">OnePass base URL</label>
                        <input id="integration-base_url" type="url" wire:model="credentials.base_url" class="gh-input" style="width:100%;" autocomplete="off" />
                        @error('credentials.base_url')<span class="gh-hint" role="alert" style="color:var(--gh-error);">{{ $message }}</span>@enderror
                    </div>
                    <div class="gh-field">
                        <label for="integration-api_key" class="gh-label">GarageHQ partner key</label>
                        <div style="display:flex; gap:6px;">
                            <input id="integration-api_key" type="{{ $showKey ? 'text' : 'password' }}" wire:model="credentials.api_key" class="gh-input" style="width:100%;" autocomplete="new-password" />
                            <button type="button" class="gh-btn" wire:click="{{ $showKey ? 'hideKey' : 'revealKey' }}">{{ $showKey ? 'Hide key' : 'Reveal key' }}</button>
                        </div>
                        @error('credentials.api_key')<span class="gh-hint" role="alert" style="color:var(--gh-error);">{{ $message }}</span>@enderror
                        @if($selectedIntegration)
                            <div style="display:flex; gap:6px; margin-top:6px;">
                                <button type="button" class="gh-btn" wire:click="rotateKey" wire:confirm="Clear the current key? You will need to paste the replacement issued by OnePass.">Replace key</button>
                                <button type="button" class="gh-btn" style="color:var(--gh-error);" wire:click="deleteKey" wire:confirm="Delete the OnePass key and deactivate this integration?">Delete key</button>
                            </div>
                        @endif
                    </div>
                    <div class="gh-field">
                        <label for="integration-sms_enabled" class="gh-label">Enable phone verification</label>
                        <input id="integration-sms_enabled" type="text" wire:model="credentials.sms_enabled" class="gh-input" style="width:100%;" autocomplete="off" />
                        @error('credentials.sms_enabled')<span class="gh-hint" role="alert" style="color:var(--gh-error);">{{ $message }}</span>@enderror
                    </div>
                </div>
            @else
                <div class="gh-grid-2">
                    @foreach($providers[$selectedProvider]['fields'] ?? [] as $field)
                        <div class="gh-field">
                            <label for="integration-{{ $field['key'] }}" class="gh-label">{{ $field['label'] }}</label>
                            <input id="integration-{{ $field['key'] }}" type="{{ $field['type'] }}" wire:model="credentials.{{ $field['key'] }}" class="gh-input" style="width:100%;" autocomplete="off" />
                            @error('credentials.'.$field['key'])<span class="gh-hint" role="alert" style="color:var(--gh-error);">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!in_array($selectedProvider, ['cream_theme', 'onepass']))
            <div style="border-top:1px solid var(--gh-hairline); margin:20px 0;"></div>

            <div class="gh-grid-2">
                <div class="gh-field">
                    <span class="gh-label">Webhook URL</span>
                    <input type="url" wire:model.defer="webhookUrl" class="gh-input" style="width:100%;" placeholder="https://example.com/api/webhooks/provider">
                    @error('webhookUrl') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                </div>
                <div class="gh-field">
                    <span class="gh-label">Webhook secret</span>
                    <input type="text" wire:model.defer="webhookSecret" class="gh-input" style="width:100%;" placeholder="Webhook signing secret">
                    @error('webhookSecret') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                </div>
            </div>
            @else
                <p class="gh-hint" style="margin-top:16px;">{{ $selectedProvider === 'cream_theme' ? 'ComHub receives Flutterwave webhooks. GarageHQ confirms checkout results through the ComHub partner API and reconciles pending payments automatically.' : 'The connection test checks service health and partner authentication without sending a code. Use signup verification to check delivery. Enable SMS only when its provider is ready.' }}</p>
            @endif

            @if ($selectedProvider === 'whatsapp' && $selectedIntegration)
                <p class="gh-eyebrow" style="margin:20px 0 10px;">Send test message</p>
                <div class="gh-grid-2">
                    <div class="gh-field">
                        <span class="gh-label">Recipient phone (E.164)</span>
                        <input type="text" wire:model.defer="testRecipientPhone" class="gh-input" style="width:100%;" placeholder="2567XXXXXXXX">
                        @error('testRecipientPhone') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>
                    <div class="gh-field" style="grid-column:1/-1;">
                        <span class="gh-label">Message body</span>
                        <textarea wire:model.defer="testMessageBody" rows="3" class="gh-input" style="width:100%;" placeholder="Type a short test message"></textarea>
                        @error('testMessageBody') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif

            @if ($selectedProvider === 'flutterwave' && $selectedIntegration)
                <p class="gh-eyebrow" style="margin:20px 0 10px;">Initiate test payment</p>
                <div class="gh-grid-2">
                    <div class="gh-field">
                        <span class="gh-label">Customer email</span>
                        <input type="email" wire:model.defer="flutterwaveTestCustomerEmail" class="gh-input" style="width:100%;" placeholder="customer@example.com">
                        @error('flutterwaveTestCustomerEmail') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>
                    <div class="gh-field">
                        <span class="gh-label">Customer name</span>
                        <input type="text" wire:model.defer="flutterwaveTestCustomerName" class="gh-input" style="width:100%;" placeholder="Customer Name">
                        @error('flutterwaveTestCustomerName') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>
                    <div class="gh-field">
                        <span class="gh-label">Amount</span>
                        <input type="number" step="0.01" min="100" wire:model.defer="flutterwaveTestAmount" class="gh-input" style="width:100%;" placeholder="1000">
                        @error('flutterwaveTestAmount') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>
                    <div class="gh-field">
                        <span class="gh-label">Currency</span>
                        <input type="text" maxlength="3" wire:model.defer="flutterwaveTestCurrency" class="gh-input" style="width:100%;" placeholder="UGX">
                        @error('flutterwaveTestCurrency') <span class="gh-hint" style="color:var(--gh-error);">{{ $message }}</span> @enderror
                    </div>
                </div>

                @if ($flutterwaveCheckoutLink)
                    <div class="gh-badge gh-badge--info" style="display:block; margin-top:12px; padding:10px 12px; font-size:12px; word-break:break-all;">
                        Checkout link ready:
                        <a href="{{ $flutterwaveCheckoutLink }}" target="_blank" style="color:var(--gh-primary); text-decoration:underline;">{{ $flutterwaveCheckoutLink }}</a>
                    </div>
                @endif
            @endif

            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:20px;">
                <button class="gh-btn gh-btn--primary" wire:click="save">Save integration</button>

                @if ($selectedIntegration)
                    <button class="gh-btn" wire:click="testConnection({{ $selectedIntegration->id }})">Test connection</button>
                    @if ($selectedProvider === 'whatsapp')
                        <button class="gh-btn" wire:click="sendTestMessage({{ $selectedIntegration->id }})">Send test message</button>
                    @elseif ($selectedProvider === 'flutterwave')
                        <button class="gh-btn" wire:click="initiateFlutterwaveTestPayment({{ $selectedIntegration->id }})">Initiate test payment</button>
                    @endif
                    <button class="gh-btn" wire:click="toggleStatus({{ $selectedIntegration->id }})">
                        {{ $selectedIntegration->is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                    <button class="gh-btn" style="color:var(--gh-error);" wire:click="deleteIntegration({{ $selectedIntegration->id }})" wire:confirm="Remove this integration?">
                        Remove
                    </button>
                @endif
            </div>

            @if ($selectedIntegration)
                <div class="gh-hint" style="margin-top:14px;">
                    Last tested: {{ $selectedIntegration->last_tested_at ? $selectedIntegration->last_tested_at->diffForHumans() : 'Never' }}
                </div>
            @endif
        </div>
    </div>

    @if($selectedProvider === 'cream_theme')
        <section class="gh-card gh-card--pad">
            <h2 class="gh-card__title">Subscription email delivery</h2>
            <p class="gh-muted">Welcome messages, trial reminders and receipts are sent by the billing scheduler. The test/live payment setting must match the ComHub partner environment.</p>
            <div class="gh-table-scroll"><table class="gh-table">
                <thead><tr><th>Event</th><th>Status</th><th>Attempts</th><th>Details</th><th></th></tr></thead>
                <tbody>@forelse($deliveryNotices as $notice)
                    <tr><td>{{ $notice->subject }}</td><td>{{ $notice->sent_at ? 'Sent' : ($notice->last_error ? 'Failed / retry pending' : 'Queued') }}</td><td>{{ $notice->attempts }}</td><td>{{ $notice->last_error }}</td><td>@if(!$notice->sent_at)<button type="button" wire:click="retrySubscriptionEmail({{ $notice->id }})" class="gh-btn">Retry</button>@endif</td></tr>
                @empty<tr><td colspan="5">No subscription emails queued yet.</td></tr>@endforelse</tbody>
            </table></div>
        </section>
    @endif

    <div class="gh-card gh-card--pad">
        <div class="gh-card__title" style="margin-bottom:14px;">Recent Logs</div>
        @if ($recentLogs->isEmpty())
            <p class="gh-muted" style="font-size:12px;">No activity logs for this provider yet.</p>
        @else
            <div class="gh-table-scroll">
                <table class="gh-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Action</th>
                            <th>Status</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="gh-muted">{{ $log->created_at->format('d M Y H:i') }}</td>
                                <td><span class="gh-badge">{{ $log->action }}</span></td>
                                <td>
                                    <span class="gh-badge {{ $log->status === 'success' ? 'gh-badge--success' : 'gh-badge--error' }}">
                                        {{ ucfirst($log->status) }}
                                    </span>
                                </td>
                                <td class="gh-muted">{{ $log->error_message ?: 'OK' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
