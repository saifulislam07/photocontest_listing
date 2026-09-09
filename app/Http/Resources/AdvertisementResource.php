<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdvertisementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'placement' => $this->placement,
            'image_url' => $this->image_path ? asset('storage/'.$this->image_path) : null,
            'target_url' => $this->target_url,
        ];
    }
}
