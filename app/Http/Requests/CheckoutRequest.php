<?php

namespace App\Http\Requests;

use App\Services\OrderAccess;
use App\Services\Pricing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $customer = app(OrderAccess::class)->customer($this);
        if ($customer) {
            $this->merge(['email' => $customer->email]);
        }
    }

    public function rules(): array
    {
        $paid = $this->input('type') === 'paid';

        return [
            'type' => ['required', Rule::in(['paid', 'free', 'collaboration'])],
            'checkout_key' => ['required', 'uuid', Rule::in([$this->session()->get('checkout_key')])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'whatsapp' => ['required', 'string', 'max:35'],
            'voucher' => ['nullable', 'exclude_unless:type,paid', 'string', 'max:60'],
            'expected_total' => ['sometimes', 'exclude_unless:type,paid', 'integer', 'min:0'],
            'cart' => [Rule::excludeIf(! $paid), 'required', 'array', 'min:1', 'max:'.Pricing::MAX_UNITS],
            'cart.*' => ['array:package_id,quantity,event_name,event_date,event_notes'],
            'cart.*.package_id' => ['required', 'integer', 'min:1'],
            'cart.*.quantity' => ['required', 'integer', 'min:1', 'max:'.Pricing::MAX_UNITS],
            'cart.*.event_name' => ['required', 'string', 'max:160'],
            'cart.*.event_date' => ['nullable', 'date_format:Y-m-d'],
            'cart.*.event_notes' => ['nullable', 'string', 'max:1200'],
            'package_id' => [Rule::excludeIf($paid), 'required', 'integer', 'min:1'],
            'event_name' => [Rule::excludeIf($paid), 'required', 'string', 'max:160'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'event_notes' => ['nullable', 'string', 'max:1200'],
            'instagram_username' => ['exclude_unless:type,free', 'required', 'regex:/^@?[a-zA-Z0-9._]{1,30}$/D'],
            'instagram_url' => ['exclude_unless:type,free', 'required', 'url:https', 'max:250'],
            'follow_confirmed' => ['exclude_unless:type,free', 'accepted'],
            'evenverse_url' => ['exclude_unless:type,collaboration', 'required', 'url:https', 'max:250'],
            'terms' => ['accepted'],
        ];
    }
}
