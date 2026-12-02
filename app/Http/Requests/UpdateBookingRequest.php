<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBookingSchedule;
use App\Models\Booking;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBookingRequest extends FormRequest
{
    use ValidatesBookingSchedule;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'field_id' => ['sometimes', 'integer', 'exists:fields,id'],
            'booking_date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_hour' => ['sometimes', 'integer', 'between:0,23'],
            'duration_hours' => ['sometimes', 'integer', 'min:1', 'max:24'],
        ];
    }

    /**
     * Get the "after" validation callables.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $booking = $this->route('booking');

                if (! $booking instanceof Booking) {
                    return;
                }

                $this->ensureBookingSlotIsAvailable(
                    $validator,
                    (int) $this->input('field_id', $booking->field_id),
                    (string) $this->input('booking_date', $booking->booking_date->toDateString()),
                    (int) $this->input('start_hour', $booking->start_hour),
                    (int) $this->input('duration_hours', $booking->duration_hours),
                    $booking->id,
                );
            },
        ];
    }
}
