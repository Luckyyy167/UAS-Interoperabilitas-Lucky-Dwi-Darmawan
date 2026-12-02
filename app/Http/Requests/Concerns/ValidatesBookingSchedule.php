<?php

namespace App\Http\Requests\Concerns;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Validator;

trait ValidatesBookingSchedule
{
    /**
     * Ensure the requested slot does not overlap another confirmed booking.
     */
    protected function ensureBookingSlotIsAvailable(
        Validator $validator,
        int $fieldId,
        string $bookingDate,
        int $startHour,
        int $durationHours,
        ?int $ignoreBookingId = null,
    ): void {
        if ($startHour + $durationHours > 24) {
            $validator->errors()->add('start_hour', 'Jam selesai tidak boleh melewati pukul 24:00.');

            return;
        }

        $isBooked = Booking::query()
            ->where('field_id', $fieldId)
            ->whereDate('booking_date', $bookingDate)
            ->confirmed()
            ->overlapping($startHour, $durationHours)
            ->when(
                $ignoreBookingId !== null,
                fn (Builder $query) => $query->whereKeyNot($ignoreBookingId),
            )
            ->exists();

        if ($isBooked) {
            $validator->errors()->add(
                'start_hour',
                'Jadwal lapangan pada tanggal dan jam tersebut sudah dibooking.',
            );
        }
    }
}
