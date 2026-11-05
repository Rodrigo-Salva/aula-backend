<?php

namespace App\Http\Requests\API\v1\Billing;

use App\Services\BillingReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BillingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('staff');
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'method' => ['nullable', Rule::in(BillingReportService::METHODS)],
            'type' => [$this->routeIs('billing.report.export') ? 'required' : 'nullable', Rule::in(['payments', 'debts'])],
        ];
    }

    /** Filtros con valores por defecto (mes en curso). */
    public function filters(): array
    {
        $data = $this->validated();
        $data['from'] ??= now()->startOfMonth()->toDateString();
        $data['to'] ??= now()->toDateString();

        return $data;
    }
}
