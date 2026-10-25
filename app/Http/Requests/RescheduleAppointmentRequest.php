<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership and cut-off rules are enforced by AppointmentPolicy in the controller.
        return true;
    }

    public function rules(): array
    {
        $staff = $this->user()->isStaff();

        return [
            'starts_at' => ['required', 'date_format:'.BookAppointmentRequest::TIME_FORMAT],
            'reason' => [$staff ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'starts_at.*' => 'Please choose a new appointment time.',
            'reason.required' => 'Enter a reason so the patient knows why their appointment was moved.',
        ];
    }

    public function start(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(BookAppointmentRequest::TIME_FORMAT, $this->validated('starts_at'))->startOfMinute();
    }
}
