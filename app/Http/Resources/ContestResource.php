<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContestResource extends JsonResource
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
            'title' => $this->title,
            'slug' => $this->slug,
            'organizer' => $this->organizer,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'country' => new CountryResource($this->whenLoaded('country')),
            'entry_fee' => (float) $this->entry_fee,
            'is_free' => (float) $this->entry_fee <= 0,
            'currency' => $this->currency,
            'prize' => $this->prize,
            'deadline' => $this->deadline?->toDateString(),
            'description' => $this->description,
            'rules' => $this->when($request->routeIs('*.show'), $this->rules),
            'eligibility' => $this->when($request->routeIs('*.show'), $this->eligibility),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'banner_url' => $this->banner_path ? asset('storage/'.$this->banner_path) : null,
            'official_url_visible' => false,
            'submission_url_visible' => false,
            'status' => $this->status,
            'is_featured' => (bool) $this->is_featured,
            'is_slider' => (bool) $this->is_slider,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
