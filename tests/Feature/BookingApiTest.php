<?php

use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('menjalankan alur lengkap registrasi, login, CRUD lapangan, booking, konflik, dan pembatalan', function () {
    $this->seed();

    $as = function (string $token) {
        // Each request must authenticate with the token it supplies.
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    };

    $registerResponse = $this->postJson('/api/register', [
        'name' => 'Budi Customer',
        'email' => 'budi@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $registerResponse->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'customer');

    $customerToken = $registerResponse->json('data.token');

    $loginResponse = $this->postJson('/api/login', [
        'email' => 'admin@futsal.test',
        'password' => 'password',
    ]);

    $loginResponse->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'admin');

    $adminToken = $loginResponse->json('data.token');

    $fieldResponse = $as($adminToken)->postJson('/api/fields', [
        'name' => 'Lapangan Futsal D',
        'type' => 'Sintetis',
        'price_per_hour' => 100000,
        'is_active' => true,
    ]);

    $fieldResponse->assertCreated()
        ->assertJsonPath('data.name', 'Lapangan Futsal D')
        ->assertJsonPath('data.price_per_hour', 100000);

    $fieldId = $fieldResponse->json('data.id');

    $as($customerToken)->postJson('/api/fields', [
        'name' => 'Lapangan Ilegal',
        'type' => 'Sintetis',
        'price_per_hour' => 100000,
    ])->assertForbidden()
        ->assertJsonPath('success', false);

    $bookingDate = now()->addDay()->toDateString();

    $bookingResponse = $as($customerToken)->postJson('/api/bookings', [
        'field_id' => $fieldId,
        'booking_date' => $bookingDate,
        'start_hour' => 18,
        'duration_hours' => 3,
    ]);

    $bookingResponse->assertCreated()
        ->assertJsonPath('data.field_id', $fieldId)
        ->assertJsonPath('data.start_hour', 18)
        ->assertJsonPath('data.duration_hours', 3)
        ->assertJsonPath('data.total_price', 270000)
        ->assertJsonPath('data.status', 'confirmed');

    $bookingId = $bookingResponse->json('data.id');

    $conflictResponse = $as($customerToken)->postJson('/api/bookings', [
        'field_id' => $fieldId,
        'booking_date' => $bookingDate,
        'start_hour' => 20,
        'duration_hours' => 1,
    ]);

    $conflictResponse->assertUnprocessable()
        ->assertJsonValidationErrors('start_hour');

    $cancelResponse = $as($customerToken)->patchJson("/api/bookings/{$bookingId}/cancel");

    $cancelResponse->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    $this->assertDatabaseHas('bookings', [
        'id' => $bookingId,
        'status' => Booking::STATUS_CANCELLED,
    ]);

    $as($customerToken)->postJson('/api/bookings', [
        'field_id' => $fieldId,
        'booking_date' => $bookingDate,
        'start_hour' => 18,
        'duration_hours' => 3,
    ])->assertCreated();
});

test('customer tidak dapat melihat atau membatalkan booking milik customer lain, sedangkan admin bisa', function () {
    $owner = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $admin = User::factory()->admin()->create();
    $booking = Booking::factory()->for($owner)->for(Field::factory())->create();

    $otherToken = $otherCustomer->createToken('api-token')->plainTextToken;
    $adminToken = $admin->createToken('api-token')->plainTextToken;

    $as = function (string $token) {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    };

    $as($otherToken)
        ->getJson("/api/bookings/{$booking->id}")
        ->assertForbidden();

    $as($otherToken)
        ->patchJson("/api/bookings/{$booking->id}/cancel")
        ->assertForbidden();

    $as($adminToken)
        ->getJson("/api/bookings/{$booking->id}")
        ->assertOk();

    $as($adminToken)
        ->patchJson("/api/bookings/{$booking->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', Booking::STATUS_CANCELLED);
});

test('menolak booking tanpa autentikasi, tanggal lampau, dan durasi kurang dari satu jam', function () {
    $this->getJson('/api/bookings')->assertUnauthorized();

    $customer = User::factory()->customer()->create();
    $field = Field::factory()->create();
    $token = $customer->createToken('api-token')->plainTextToken;

    $this->withToken($token)->postJson('/api/bookings', [
        'field_id' => $field->id,
        'booking_date' => now()->subDay()->toDateString(),
        'start_hour' => 18,
        'duration_hours' => 1,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('booking_date');

    $this->withToken($token)->postJson('/api/bookings', [
        'field_id' => $field->id,
        'booking_date' => now()->addDay()->toDateString(),
        'start_hour' => 18,
        'duration_hours' => 0,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('duration_hours');
});
