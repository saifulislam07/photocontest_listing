<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSubscriptionResource extends JsonResource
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
            'status' => $this->status,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'package' => new SubscriptionPackageResource($this->whenLoaded('package')),
            // The member's last payment claim, so the account page can show
            // "waiting for review" or "rejected, try again" on a pending plan.
            'payment' => $this->whenLoaded('latestPayment', fn () => $this->latestPayment ? [
                'id' => $this->latestPayment->id,
                'status' => $this->latestPayment->status,
                'method' => $this->latestPayment->gateway,
                'transaction_id' => $this->latestPayment->transaction_id,
                'amount' => (float) $this->latestPayment->amount,
                'currency' => $this->latestPayment->currency,
                'submitted_at' => $this->latestPayment->created_at?->toIso8601String(),
            ] : null),
        ];
    }
}
