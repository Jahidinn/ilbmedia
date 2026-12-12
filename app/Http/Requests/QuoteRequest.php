<?php

namespace App\Http\Requests;

use App\Services\Pricing;
use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cart' => ['present', 'array', 'max:'.Pricing::MAX_UNITS],
            'cart.*' => ['array:package_id,quantity'],
            'cart.*.package_id' => ['required', 'integer', 'min:1'],
            'cart.*.quantity' => ['required', 'integer', 'min:1', 'max:'.Pricing::MAX_UNITS],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'whatsapp' => ['nullable', 'string', 'max:35'],
            'voucher' => ['nullable', 'string', 'max:60'],
        ];
    }
}
