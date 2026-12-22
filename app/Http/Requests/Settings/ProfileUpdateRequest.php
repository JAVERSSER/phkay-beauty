<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Enums\Gender;
use App\Enums\Province;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }

        if (is_string($this->input('telegram_username'))) {
            $this->merge(['telegram_username' => ltrim($this->input('telegram_username'), '@')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            ...$this->profileRules($this->user()->id),
            'address' => ['nullable', 'required_with:city', 'string', 'max:255'],
            'city' => ['nullable', 'required_with:address', Rule::enum(Province::class)],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            // It unlocks birthday offers, so it can be set only once.
            'birthday' => $this->user()->birthday === null
                ? ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today']
                : ['exclude'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'telegram_username' => ['nullable', 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{3,31}$/'],
        ];

        // Only admins log in with their email. Customers can leave the email empty.
        if (! $this->user()->is_admin) {
            $rules['email'] = ['nullable', ...array_filter($rules['email'], fn (mixed $rule): bool => $rule !== 'required')];
        }

        return $rules;
    }
}
