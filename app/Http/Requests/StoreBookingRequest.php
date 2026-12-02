<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBookingSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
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
            'field_id' => ['required', 'integer', 'exists:fields,id'],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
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

                $this->ensureBookingSlotIsAvailable(
                    $validator,
                    (int) $this->input('field_id'),
                    (string) $this->input('booking_date'),
                    (int) $this->input('start_hour'),
                    (int) $this->input('duration_hours'),
                );
            },
        ];
    }
}
