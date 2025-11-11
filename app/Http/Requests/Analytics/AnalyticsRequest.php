<?php

namespace App\Http\Requests\Analytics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()
            ? $this->user()->hasAnyRole(['admin', 'editor'])
            : false;
    }

    public function rules(): array
    {
        return [
            'interval' => ['sometimes', Rule::in(['day', 'week', 'month'])],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ];
    }

    public function filters(): array
    {
        $data = $this->validated();

        return [
            'interval' => $data['interval'] ?? 'day',
            'from' => isset($data['from']) ? Carbon::parse($data['from'])->startOfDay()->toDateTimeString() : null,
            'to' => isset($data['to']) ? Carbon::parse($data['to'])->endOfDay()->toDateTimeString() : null,
        ];
    }
}

