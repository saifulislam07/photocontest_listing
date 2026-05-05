<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionPackageResource extends JsonResource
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
            'slug' => $this->slug,
            'price' => (float) $this->price,
            'currency' => $this->currency,
            'duration_days' => $this->duration_days,
            'daily_link_view_limit' => $this->daily_link_view_limit,
            'monthly_link_view_limit' => $this->monthly_link_view_limit,
            'has_unlimited_access' => $this->has_unlimited_access,
            'is_featured' => $this->is_featured,
        ];
    }
}
