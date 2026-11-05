<?php

namespace App\Http\Requests\API\v1\Billing;

use Illuminate\Foundation\Http\FormRequest;

/** Motivo obligatorio para anular un pago o una cuota, o reabrir una caja. */
class ReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('staff');
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }
}
