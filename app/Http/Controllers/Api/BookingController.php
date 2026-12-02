<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Field;
use App\Services\BookingPriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingPriceService $bookingPriceService) {}

    /**
     * Display the bookings visible to the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Booking::query()
            ->with(['field', 'user'])
            ->orderByDesc('booking_date')
            ->orderBy('start_hour');

        if (! $request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }

        return $this->success(
            'Daftar booking berhasil diambil.',
            BookingResource::collection($query->get()),
        );
    }

    /**
     * Store a newly created booking.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $field = Field::query()->findOrFail($data['field_id']);

        $booking = $request->user()->bookings()->create([
            'field_id' => $field->id,
            'booking_date' => $data['booking_date'],
            'start_hour' => $data['start_hour'],
            'duration_hours' => $data['duration_hours'],
            'total_price' => $this->bookingPriceService->calculate(
                $field->price_per_hour,
                $data['duration_hours'],
            ),
            'status' => Booking::STATUS_CONFIRMED,
        ]);

        $booking->load(['field', 'user']);

        return $this->success('Booking berhasil dibuat.', new BookingResource($booking), 201);
    }

    /**
     * Display the specified booking.
     */
    public function show(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        $booking->load(['field', 'user']);

        return $this->success('Detail booking berhasil diambil.', new BookingResource($booking));
    }

    /**
     * Update the specified booking.
     */
    public function update(UpdateBookingRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('update', $booking);

        $data = $request->validated();
        $field = Field::query()->findOrFail($data['field_id'] ?? $booking->field_id);

        $data['total_price'] = $this->bookingPriceService->calculate(
            $field->price_per_hour,
            $data['duration_hours'] ?? $booking->duration_hours,
        );

        $booking->update($data);
        $booking->load(['field', 'user']);

        return $this->success('Booking berhasil diperbarui.', new BookingResource($booking));
    }

    /**
     * Cancel the specified booking.
     */
    public function cancel(Booking $booking): JsonResponse
    {
        $this->authorize('cancel', $booking);

        if ($booking->status === Booking::STATUS_CANCELLED) {
            return $this->error('Booking sudah dibatalkan.', 422);
        }

        $booking->update(['status' => Booking::STATUS_CANCELLED]);
        $booking->load(['field', 'user']);

        return $this->success('Booking berhasil dibatalkan.', new BookingResource($booking));
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(Booking $booking): JsonResponse
    {
        $this->authorize('delete', $booking);

        $booking->delete();

        return $this->success('Booking berhasil dihapus.');
    }
}
