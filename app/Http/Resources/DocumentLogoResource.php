<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentLogoResource extends JsonResource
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
            'name' => $this->name,

            'position' => $this->position,

            'barangay_id' => $this->barangay_id,
            'barangay' => $this->whenLoaded(
                'barangay',
                fn () => [
                    'id' => $this->barangay->id,
                    'barangay' => $this->barangay->barangay,
                ]
            ),

            'file_name' => $this->file_name,

            'is_active' => $this->is_active,

            'image_url' => route(
                'document-logos.image',
                $this->id
            ),

            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded(
                'creator',
                fn () => [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ]
            ),

            'updated_by' => $this->updated_by,
            'updater' => $this->whenLoaded(
                'updater',
                fn () => [
                    'id' => $this->updater->id,
                    'name' => $this->updater->name,
                ]
            ),

            'created_at' => $this->created_at,
            'created_at_label' => $this->created_at?->format('M j, Y h:i a'),
            'updated_at' => $this->updated_at,
        ];
    }
}
