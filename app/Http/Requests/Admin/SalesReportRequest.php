<?php

namespace App\Http\Requests\Admin;

use App\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SalesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $today = CarbonImmutable::today(config('app.timezone'));

        $this->merge([
            'start_date' => $this->input('start_date', $today->startOfMonth()->toDateString()),
            'end_date' => $this->input('end_date', $today->toDateString()),
            'product_sort' => $this->input('product_sort', 'revenue'),
            'report' => $this->input('report', 'employee'),
        ]);
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'product_sort' => ['sometimes', Rule::in(['revenue', 'quantity'])],
            'report' => ['sometimes', Rule::in(['employee', 'products', 'categories', 'payment_methods', 'summary'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $period = ReportPeriod::fromDates(
                    $this->string('start_date')->toString(),
                    $this->string('end_date')->toString(),
                );

                if ($period->days() > 731) {
                    $validator->errors()->add('end_date', __('reports.validation.range_too_large'));
                }
            },
        ];
    }

    public function period(): ReportPeriod
    {
        return ReportPeriod::fromDates(
            $this->validated('start_date'),
            $this->validated('end_date'),
        );
    }
}
