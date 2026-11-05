<?php

namespace App\Http\Requests\API\v1\Billing;

use App\Services\BillingReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('staff');
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'string'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required', Rule::in(BillingReportService::METHODS)],
            'reference' => ['nullable', 'string', 'max:120'],
            'request_id' => ['required', 'uuid'],
        ];
    }
}
