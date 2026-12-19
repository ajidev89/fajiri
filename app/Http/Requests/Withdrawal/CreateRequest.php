<?php

namespace App\Http\Requests\Withdrawal;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

/**
 * Bank account an admin will pay by hand. Works for any country:
 * - nuban: Nigerian account: 10-digit account_number + bank_code
 * - aba:   US account: account_number + 9-digit ABA routing_number
 * - local: any other domestic account: account_number (+ bank_code / routing_number / sort_code as the country needs)
 * - iban:  iban + swift_code (Europe, UK, Middle East, ...)
 * - swift: account_number + swift_code (international wire)
 * - interac: Canada only: Interac e-Transfer to an email address or mobile number (interac_contact)
 */
class CreateRequest extends ApiRequest
{
    public const ACCOUNT_TYPES = ['nuban', 'aba', 'local', 'iban', 'swift', 'interac'];

    /** Countries whose members can be paid by Interac e-Transfer. */
    public const INTERAC_COUNTRIES = ['CA'];

    /** Details saved for an account; any not sent are cleared so a type change leaves no stale fields. */
    public const DETAIL_FIELDS = [
        'bank_name', 'bank_code', 'account_name', 'account_number', 'routing_number', 'sort_code',
        'iban', 'swift_code', 'bank_address', 'account_holder_address', 'interac_contact',
    ];

    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        $country = strtoupper((string) $this->input('country', $user?->country?->iso2 ?? ''));

        $this->merge([
            'account_type' => $this->input('account_type', self::defaultAccountType($country)),
            'country' => $country,
            'currency' => strtoupper((string) $this->input('currency', $user?->wallet?->currency ?? $user?->country?->currency ?? '')),
            'iban' => $this->filled('iban') ? strtoupper(preg_replace('/\s+/', '', (string) $this->input('iban'))) : null,
            'swift_code' => $this->filled('swift_code') ? strtoupper(trim((string) $this->input('swift_code'))) : null,
            'interac_contact' => $this->filled('interac_contact') ? self::normalizeInteracContact((string) $this->input('interac_contact')) : null,
        ]);
    }

    /**
     * Emails are lower-cased; phone numbers keep only a leading + and digits.
     */
    protected static function normalizeInteracContact(string $value): string
    {
        $value = trim($value);

        return str_contains($value, '@') ? strtolower($value) : preg_replace('/(?!^\+)[^\d]/', '', $value);
    }

    /**
     * The account type to use when the client does not send one.
     */
    public static function defaultAccountType(string $country): string
    {
        return match (strtoupper($country)) {
            'NG' => 'nuban',
            'US' => 'aba',
            default => 'local',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->input('account_type');

        return [
            'pin' => 'required|string',
            'account_type' => [
                'required',
                Rule::in(self::ACCOUNT_TYPES),
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value === 'interac' && ! in_array($this->input('country'), self::INTERAC_COUNTRIES, true)) {
                        $fail('Interac e-Transfer is only available for Canadian accounts.');
                    }
                },
            ],
            'country' => 'required|string|size:2',
            'currency' => 'required|string|size:3',
            'account_name' => 'required|string|max:255',
            'bank_name' => 'required_unless:account_type,interac|nullable|string|max:255',
            'account_number' => array_merge(
                ['required_unless:account_type,iban,interac', 'nullable', 'string', 'max:64'],
                $type === 'nuban' ? ['regex:/^\d{10}$/'] : [],
            ),
            'bank_code' => ['required_if:account_type,nuban', 'nullable', 'string', 'max:64'],
            'routing_number' => array_merge(
                ['required_if:account_type,aba', 'nullable', 'string', 'max:64'],
                $type === 'aba' ? ['regex:/^\d{9}$/'] : [],
            ),
            'sort_code' => 'nullable|string|max:32',
            'iban' => ['required_if:account_type,iban', 'nullable', 'string', 'regex:/^[A-Z]{2}[0-9]{2}[A-Z0-9]{10,30}$/'],
            'swift_code' => ['required_if:account_type,iban,swift', 'nullable', 'string', 'regex:/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
            'bank_address' => 'nullable|string|max:500',
            'account_holder_address' => 'nullable|string|max:500',
            'interac_contact' => array_merge(
                ['required_if:account_type,interac', 'nullable', 'string', 'max:255'],
                $type === 'interac' ? [function (string $attribute, mixed $value, \Closure $fail) {
                    $isEmail = filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
                    $isPhone = (bool) preg_match('/^\+?1?\d{10}$/', (string) $value);
                    if (! $isEmail && ! $isPhone) {
                        $fail('Enter the email address or Canadian mobile number registered for Interac e-Transfer.');
                    }
                }] : [],
            ),
        ];
    }

    public function messages(): array
    {
        return [
            'pin.required' => 'Pin is required',
            'account_name.required' => 'Account name is required',
            'bank_name.required' => 'Bank name is required',
            'account_number.required_unless' => 'Account number is required',
            'account_number.regex' => 'A NUBAN account number must be exactly 10 digits',
            'bank_code.required_if' => 'Bank is required for Nigerian (NUBAN) accounts',
            'routing_number.required_if' => 'Routing number is required for US (ABA) accounts',
            'routing_number.regex' => 'An ABA routing number must be exactly 9 digits',
            'iban.required_if' => 'IBAN is required for IBAN accounts',
            'iban.regex' => 'IBAN is not valid',
            'swift_code.required_if' => 'SWIFT/BIC code is required for international accounts',
            'swift_code.regex' => 'SWIFT/BIC code is not valid',
            'interac_contact.required_if' => 'Interac e-Transfer email or mobile number is required',
            'country.required' => 'Country is required',
            'currency.required' => 'Currency is required',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function accountData(): array
    {
        return collect($this->validated())->except('pin')->all()
            + array_fill_keys(self::DETAIL_FIELDS, null);
    }
}
