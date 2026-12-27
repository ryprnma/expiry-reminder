<?php

namespace App\Http\Requests;

use App\Enums\AssetType;
use App\Enums\RenewalCycle;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssetRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $normalized = ['is_active' => $this->boolean('is_active')];

        if (is_string($this->input('hostname'))) {
            $normalized['hostname'] = Str::lower($this->input('hostname'));
        }

        if (is_string($this->input('currency'))) {
            $normalized['currency'] = Str::upper($this->input('currency'));
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isSsl = $this->input('type') === AssetType::Ssl->value;

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(AssetType::class)],
            'hostname' => [$isSsl ? 'required' : 'nullable', 'string', 'max:253', $this->hostnameRule()],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'vendor' => ['nullable', 'string', 'max:255'],
            // SSL dates always come from the certificate.
            'expires_on' => $isSsl
                ? ['exclude']
                : ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'renewal_cost' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'currency' => ['nullable', 'required_with:renewal_cost', 'string', 'regex:/^[A-Z]{3}$/'],
            'renewal_cycle' => ['nullable', Rule::enum(RenewalCycle::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.regex' => 'Use a three-letter currency code, such as USD.',
            'currency.required_with' => 'Enter a currency for the renewal cost.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['expires_on' => 'expiry date'];
    }

    /**
     * Validated input as asset columns.
     *
     * @return array<string, mixed>
     */
    public function assetData(): array
    {
        $data = $this->safe()->except('expires_on');

        if ($data['type'] === AssetType::Ssl->value) {
            $data['port'] = $data['port'] ?? 443;
        } else {
            $data['port'] = null;
            // A manually entered date is valid through the end of that day.
            $data['expires_at'] = Carbon::createFromFormat('!Y-m-d', $this->validated('expires_on'))->endOfDay();
        }

        if (($data['renewal_cost'] ?? null) === null) {
            $data['currency'] = null;
        }

        return $data;
    }

    private function hostnameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $valid = is_string($value) && (
                filter_var($value, FILTER_VALIDATE_IP) !== false
                || filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            );

            if (! $valid) {
                $fail('Enter only a hostname or IP address, such as www.example.com, without https:// or a path.');
            }
        };
    }
}
