<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CreatePinRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Clients may send the PIN fields as JSON numbers; the rules below
     * (and the strict `confirmed` comparison) expect strings.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(collect(['pin', 'pin_confirmation', 'current_pin'])
            ->filter(fn ($key) => is_int($this->input($key)))
            ->mapWithKeys(fn ($key) => [$key => (string) $this->input($key)])
            ->all());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = auth()->user();

        return [
            // The confirmation is only checked when the client sends it: the
            // documented contract is just `pin` (+ `current_pin` on update),
            // so clients that omit it must not get "Pin does not match".
            'pin' => [
                'required',
                'string',
                'size:4',
                Rule::when($this->has('pin_confirmation'), 'confirmed'),
            ],

            'current_pin' => [
                'nullable',
                'string',
                'size:4',
                Rule::requiredIf(fn () => filled($user->pin)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pin.required' => 'Pin is required',
            'pin.size' => 'Pin must be 4 digits',
            'pin.confirmed' => 'Pin does not match',
            'current_pin.required' => 'Current pin is required',
            'current_pin.size' => 'Current pin must be 4 digits',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $user = auth()->user();

            if (filled($user->pin) && ! $validator->errors()->has('current_pin')) {
                if (!Hash::check($this->current_pin, $user->pin)) {
                    $validator->errors()->add('current_pin', 'Current pin is incorrect');
                }
            }
        });
    }
}
