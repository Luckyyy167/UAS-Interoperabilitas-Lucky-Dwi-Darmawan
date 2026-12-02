<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'field_id' => $this->field_id,
            'booking_date' => $this->booking_date->format('Y-m-d'),
            'start_hour' => $this->start_hour,
            'duration_hours' => $this->duration_hours,
            'total_price' => $this->total_price,
            'status' => $this->status,
            'field' => FieldResource::make($this->whenLoaded('field')),
            'user' => UserResource::make($this->whenLoaded('user')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
