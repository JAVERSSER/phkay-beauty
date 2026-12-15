<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{8,}$/'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'total' => ['required', 'integer'],
        ];
    }

    /** @return array{name: string, phone: string, address: string, city: string, note: string|null} */
    public function delivery(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'phone' => $this->string('phone')->toString(),
            'address' => $this->string('address')->toString(),
            'city' => $this->string('city')->toString(),
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => 'Enter a phone number with at least 8 digits.'];
    }
}
