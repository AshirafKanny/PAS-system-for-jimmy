<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class BookAppointmentRequest extends FormRequest
{
    public const TIME_FORMAT = 'Y-m-d\TH:i';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date_format:'.self::TIME_FORMAT],
            'patient_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['starts_at.*' => 'Please choose an appointment time.'];
    }

    public function start(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(self::TIME_FORMAT, $this->validated('starts_at'))->startOfMinute();
    }
}
