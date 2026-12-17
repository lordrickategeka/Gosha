<?php

namespace App\Domains\Platform\Livewire\Platform;

use App\Domains\Platform\Models\ApiIntegration;
use App\Domains\Platform\Services\ApiIntegrationService;
use Livewire\Component;

class ApiIntegrationsComponent extends Component
{
    public string $selectedProvider = 'whatsapp';

    public array $credentials = [];

    public bool $isActive = false;

    public bool $showKey = false;

    public ?string $webhookUrl = null;

    public ?string $webhookSecret = null;

    public string $testRecipientPhone = '';

    public string $testMessageBody = 'Hello from GarageHQ WhatsApp integration test.';

    public string $flutterwaveTestCustomerEmail = '';

    public string $flutterwaveTestCustomerName = 'GarageHQ Test Customer';

    public float $flutterwaveTestAmount = 1000;

    public string $flutterwaveTestCurrency = 'UGX';

    public ?string $flutterwaveCheckoutLink = null;

    public function mount(): void
    {
        $providers = array_keys($this->providers());

        if (! empty($providers)) {
            $this->selectedProvider = $providers[0];
            $this->hydrateFormForProvider($this->selectedProvider);
        }
    }

    public function selectProvider(string $provider): void
    {
        if (! array_key_exists($provider, $this->providers())) {
            return;
        }

        $this->selectedProvider = $provider;
        $this->hydrateFormForProvider($provider);
    }

    public function revealKey(): void
    {
        $this->showKey = true;
    }

    public function hideKey(): void
    {
        $this->showKey = false;
    }

    public function rotateKey(): void
    {
        if ($this->selectedProvider !== 'onepass') {
            return;
        }

        // The partner key is issued by OnePass; GarageHQ cannot generate a
        // valid replacement locally. Clear the old key so a newly issued key
        // must be pasted and saved, instead of pretending a random key works.
        $this->credentials['api_key'] = '';
        $this->showKey = true;
        $this->isActive = false;
        session()->flash('success', 'The old OnePass key was cleared. Paste the new key from OnePass and save the integration.');
    }

    public function deleteKey(): void
    {
        if ($this->selectedProvider !== 'onepass') {
            return;
        }

        $integration = ApiIntegration::query()->where('provider', 'onepass')->first();
        if ($integration) {
            $credentials = $integration->credentials;
            unset($credentials['api_key']);
            $integration->update(['credentials' => $credentials, 'is_active' => false]);
            $integration->logs()->create([
                'action' => 'delete_key',
                'status' => 'success',
                'details' => ['provider' => 'onepass'],
            ]);
        }

        unset($this->credentials['api_key']);
        $this->isActive = false;
        $this->showKey = false;
        session()->flash('success', 'OnePass key deleted and the integration was deactivated.');
    }

    public function save(): void
    {
        $this->validate($this->rules(), [], $this->validationAttributes());

        $service = app(ApiIntegrationService::class);

        $service->upsertIntegration(
            provider: $this->selectedProvider,
            credentials: $this->credentials,
            isActive: $this->isActive,
            webhookUrl: $this->webhookUrl,
            webhookSecret: $this->webhookSecret
        );

        session()->flash('success', ucfirst($this->selectedProvider).' integration saved successfully.');
    }

    public function toggleStatus(int $integrationId): void
    {
        $integration = ApiIntegration::query()->findOrFail($integrationId);
        app(ApiIntegrationService::class)->toggleStatus($integration);

        if ($integration->provider === $this->selectedProvider) {
            $this->hydrateFormForProvider($integration->provider);
        }

        session()->flash('success', $integration->providerLabel().' status updated.');
    }

    public function testConnection(int $integrationId): void
    {
        $integration = ApiIntegration::query()->findOrFail($integrationId);
        $result = app(ApiIntegrationService::class)->testConnection($integration);

        if ($integration->provider === $this->selectedProvider) {
            $this->hydrateFormForProvider($integration->provider);
        }

        if ($result['success']) {
            session()->flash('success', $result['message']);

            return;
        }

        session()->flash('error', $result['message']);
    }

    public function sendTestMessage(int $integrationId): void
    {
        $integration = ApiIntegration::query()->findOrFail($integrationId);

        if ($integration->provider !== 'whatsapp') {
            session()->flash('error', 'Test message is only available for WhatsApp integrations.');

            return;
        }

        $this->validate([
            'testRecipientPhone' => 'required|string|max:30',
            'testMessageBody' => 'required|string|max:1024',
        ]);

        /** @var ApiIntegrationService $service */
        $service = app(ApiIntegrationService::class);
        $result = $service->sendTestMessage(
            $integration,
            $this->testRecipientPhone,
            $this->testMessageBody
        );

        if ($result['success']) {
            session()->flash('success', $result['message']);

            return;
        }

        session()->flash('error', $result['message']);
    }

    public function initiateFlutterwaveTestPayment(int $integrationId): void
    {
        $integration = ApiIntegration::query()->findOrFail($integrationId);

        if ($integration->provider !== 'flutterwave') {
            session()->flash('error', 'Test payment is only available for Flutterwave integrations.');

            return;
        }

        $this->validate([
            'flutterwaveTestCustomerEmail' => 'required|email|max:255',
            'flutterwaveTestCustomerName' => 'required|string|max:255',
            'flutterwaveTestAmount' => 'required|numeric|min:100',
            'flutterwaveTestCurrency' => 'required|string|size:3',
        ]);

        /** @var ApiIntegrationService $service */
        $service = app(ApiIntegrationService::class);

        $result = $service->initiateFlutterwaveTestPayment(
            integration: $integration,
            customerEmail: $this->flutterwaveTestCustomerEmail,
            customerName: $this->flutterwaveTestCustomerName,
            amount: (float) $this->flutterwaveTestAmount,
            currency: strtoupper($this->flutterwaveTestCurrency),
            redirectUrl: url('/platform/integrations')
        );

        if ($result['success']) {
            $this->flutterwaveCheckoutLink = $result['checkout_link'] ?? null;
            session()->flash('success', $result['message']);

            return;
        }

        $this->flutterwaveCheckoutLink = null;
        session()->flash('error', $result['message']);
    }

    public function deleteIntegration(int $integrationId): void
    {
        $integration = ApiIntegration::query()->findOrFail($integrationId);
        $provider = $integration->provider;
        $label = $integration->providerLabel();

        $integration->delete();

        if ($provider === $this->selectedProvider) {
            $this->credentials = [];
            $this->isActive = false;
            $this->webhookUrl = null;
            $this->webhookSecret = null;
        }

        session()->flash('success', $label.' integration removed.');
    }

    public function render()
    {
        $integrations = ApiIntegration::query()->orderBy('provider')->get()->keyBy('provider');
        $selectedIntegration = $integrations->get($this->selectedProvider);

        $recentLogs = $selectedIntegration
            ? $selectedIntegration->logs()->latest()->limit(10)->get()
            : collect();

        return view('livewire.platform.api-integrations-component', [
            'providers' => $this->providers(),
            'integrations' => $integrations,
            'selectedIntegration' => $selectedIntegration,
            'recentLogs' => $recentLogs,
            'deliveryNotices' => $this->selectedProvider === 'cream_theme'
                ? \App\Domains\Platform\Models\SubscriptionNotice::latest('id')->limit(20)->get()
                : collect(),
        ]);
    }

    public function retrySubscriptionEmail(int $noticeId): void
    {
        $notice = \App\Domains\Platform\Models\SubscriptionNotice::findOrFail($noticeId);
        if (! $notice->sent_at) {
            $notice->update(['attempts' => 0, 'available_at' => now(), 'last_error' => null]);
            session()->flash('success', 'Email queued for retry on the next billing scheduler run.');
        }
    }

    private function hydrateFormForProvider(string $provider): void
    {
        $integration = ApiIntegration::query()->where('provider', $provider)->first();
        $this->flutterwaveCheckoutLink = null;

        if (! $integration) {
            $this->credentials = [];
            $this->isActive = false;
            $this->showKey = false;
            $this->webhookUrl = url('/api/webhooks/'.$provider);
            $this->webhookSecret = null;

            return;
        }

        $this->credentials = $integration->credentials;
        $this->isActive = (bool) $integration->is_active;
        $this->showKey = false;
        $this->webhookUrl = $integration->webhook_url ?: url('/api/webhooks/'.$provider);
        $this->webhookSecret = $integration->webhook_secret;
    }

    protected function rules(): array
    {
        $rules = [
            'selectedProvider' => 'required|in:'.implode(',', array_keys($this->providers())),
            'isActive' => 'boolean',
            'webhookUrl' => 'nullable|url|max:255',
            'webhookSecret' => 'nullable|string|max:255',
        ];

        foreach ($this->providerFields($this->selectedProvider) as $field) {
            $key = $field['key'];
            $required = ! empty($field['required']);
            $type = $field['type'] ?? 'text';

            $fieldRules = $required ? ['required'] : ['nullable'];

            if ($type === 'number') {
                $fieldRules[] = 'numeric';
            } else {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:255';
            }

            $rules['credentials.'.$key] = implode('|', $fieldRules);
        }

        if ($this->selectedProvider === 'cream_theme') {
            $rules['credentials.environment'] = 'required|in:test,live';
        }
        if (in_array($this->selectedProvider, ['cream_theme', 'onepass'])) {
            $rules['credentials.base_url'] = 'required|url:http,https|max:255';
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        $attributes = [];

        foreach ($this->providerFields($this->selectedProvider) as $field) {
            $attributes['credentials.'.$field['key']] = strtolower($field['label'] ?? $field['key']);
        }

        return $attributes;
    }

    private function providers(): array
    {
        return config('integrations.providers', []);
    }

    private function providerFields(string $provider): array
    {
        return $this->providers()[$provider]['fields'] ?? [];
    }
}
