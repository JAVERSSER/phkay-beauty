<?php

namespace App\Http\Requests;

use App\Enums\DeliveryCompany;
use App\Enums\Province;
use App\Services\PayWay\PayWay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CheckoutRequest extends FormRequest
{
    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{8,}$/'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', Rule::enum(Province::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'contact_telegram' => ['nullable', 'boolean'],
            'delivery_company' => ['nullable', Rule::enum(DeliveryCompany::class)],
            'total' => ['required', 'integer'],
            'terms' => ['accepted'],
            'payment_method' => ['nullable', app(PayWay::class)->isConfigured() ? 'in:cash,aba' : 'in:cash'],
        ];
    }

    public function paysOnline(): bool
    {
        return $this->input('payment_method') === 'aba';
    }

    /** @return array{name: string, phone: string, address: string, city: string, note: string|null, contact_telegram: bool, delivery_company: string|null} */
    public function delivery(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'phone' => $this->string('phone')->toString(),
            'address' => $this->string('address')->toString(),
            'city' => $this->string('city')->toString(),
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
            'contact_telegram' => $this->boolean('contact_telegram'),
            'delivery_company' => $this->filled('delivery_company') ? $this->string('delivery_company')->toString() : null,
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a phone number with at least 8 digits.'),
            'terms.accepted' => __('Please agree to the terms before you order.'),
        ];
    }
}
