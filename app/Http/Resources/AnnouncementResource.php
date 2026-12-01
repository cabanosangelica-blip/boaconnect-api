<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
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

            'barangay_id' => $this->barangay_id,
            'barangay' => $this->whenLoaded('barangay', function () {
                return $this->barangay ? [
                    'id' => $this->barangay->id,
                    'barangay' => $this->barangay->barangay,
                ] : null;
            }),

            'title' => $this->title,
            'content' => $this->content,

            'image_filename' => $this->image_filename,
            'has_image' => !empty($this->image_path),

            'attachment_filename' => $this->attachment_filename,
            'has_attachment' => !empty($this->attachment_path),

            'image_url' => $this->when(
                !empty($this->image_path),
                fn () => route('announcements.image', $this->id)
            ),

            'attachment_url' => $this->when(
                !empty($this->attachment_path),
                fn () => route('announcements.attachment', $this->id)
            ),

            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'published_at_label' => $this->published_at?->format('M j, Y h:i a') ?? '-',

            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', function () {
                return $this->creator ? [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ] : null;
            }),

            'published_by' => $this->published_by,
            'publisher' => $this->whenLoaded('publisher', function () {
                return $this->publisher ? [
                    'id' => $this->publisher->id,
                    'name' => $this->publisher->name,
                ] : null;
            }),

            'created_at' => $this->created_at?->toISOString(),
            'created_at_label' => $this->created_at?->format('M j, Y h:i a') ?? '-',
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
