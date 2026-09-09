<?php

namespace Database\Factories;

use App\Models\SubscriptionPackage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubscriptionPackage>
 */
class SubscriptionPackageFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'price' => 9.99,
            'currency' => 'USD',
            'duration_days' => 30,
            'daily_link_view_limit' => 10,
            'monthly_link_view_limit' => 300,
            'has_unlimited_access' => false,
            'is_featured' => false,
            'is_active' => true,
        ];
    }

    public function unlimited(): static
    {
        return $this->state(fn () => [
            'has_unlimited_access' => true,
            'daily_link_view_limit' => null,
        ]);
    }

    public function withDailyLimit(int $limit): static
    {
        return $this->state(fn () => ['daily_link_view_limit' => $limit]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
