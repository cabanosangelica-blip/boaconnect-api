<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResidentAnnouncementResource extends AnnouncementResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        $data['image_url'] = $this->image_path
            ? route('resident.announcements.image', $this->id)
            : null;

        $data['attachment_url'] = $this->attachment_path
            ? route('resident.announcements.attachment', $this->id)
            : null;

        return $data;
    }
}
