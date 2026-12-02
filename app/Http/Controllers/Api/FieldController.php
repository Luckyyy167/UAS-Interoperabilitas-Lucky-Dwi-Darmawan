<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFieldRequest;
use App\Http\Requests\UpdateFieldRequest;
use App\Http\Resources\FieldResource;
use App\Models\Field;
use Illuminate\Http\JsonResponse;

class FieldController extends Controller
{
    /**
     * Display a listing of the fields.
     */
    public function index(): JsonResponse
    {
        $fields = Field::query()->orderBy('name')->get();

        return $this->success('Daftar lapangan berhasil diambil.', FieldResource::collection($fields));
    }

    /**
     * Store a newly created field.
     */
    public function store(StoreFieldRequest $request): JsonResponse
    {
        $field = Field::create($request->validated());

        return $this->success('Lapangan berhasil dibuat.', new FieldResource($field), 201);
    }

    /**
     * Display the specified field.
     */
    public function show(Field $field): JsonResponse
    {
        return $this->success('Detail lapangan berhasil diambil.', new FieldResource($field));
    }

    /**
     * Update the specified field.
     */
    public function update(UpdateFieldRequest $request, Field $field): JsonResponse
    {
        $field->update($request->validated());

        return $this->success('Lapangan berhasil diperbarui.', new FieldResource($field));
    }

    /**
     * Remove the specified field.
     */
    public function destroy(Field $field): JsonResponse
    {
        if ($field->bookings()->exists()) {
            return $this->error(
                'Lapangan tidak dapat dihapus karena masih memiliki data booking.',
                409,
            );
        }

        $field->delete();

        return $this->success('Lapangan berhasil dihapus.');
    }
}
