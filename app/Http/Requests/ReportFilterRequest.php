<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public const MAX_RANGE_DAYS = 366;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ];
    }

    /** @return array{from: CarbonImmutable, to: CarbonImmutable, status: ?string, service_id: ?int} */
    public function filters(): array
    {
        $to = $this->date('to') ? CarbonImmutable::parse($this->date('to')) : CarbonImmutable::today();
        $from = $this->date('from') ? CarbonImmutable::parse($this->date('from')) : $to->subDays(29);

        if ($from->diffInDays($to) > self::MAX_RANGE_DAYS) {
            $from = $to->subDays(self::MAX_RANGE_DAYS);
        }

        return [
            'from' => $from->startOfDay(),
            'to' => $to->startOfDay(),
            'status' => $this->validated('status'),
            'service_id' => $this->validated('service_id') ? (int) $this->validated('service_id') : null,
        ];
    }
}
