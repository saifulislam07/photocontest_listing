<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Contest>
 */
class ContestFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(4, true));

        return [
            'category_id' => Category::factory(),
            'country_id' => Country::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999999),
            'organizer' => fake()->company(),
            'entry_fee' => 0,
            'currency' => 'USD',
            'prize' => fake()->randomElement(['$1,000', '$5,000', 'Camera kit']),
            'deadline' => now()->addDays(fake()->numberBetween(3, 120))->toDateString(),
            'submission_url' => fake()->url(),
            'official_url' => fake()->url(),
            'description' => fake()->paragraph(),
            'rules' => fake()->paragraph(),
            'eligibility' => fake()->sentence(),
            'status' => 'published',
            'published_at' => now()->subDays(fake()->numberBetween(0, 60)),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published', 'published_at' => now()->subDay()]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending', 'published_at' => null]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => 'archived']);
    }

    public function paid(float $fee = 25.00): static
    {
        return $this->state(fn () => ['entry_fee' => $fee]);
    }

    public function deadlineWithin(int $days = 7): static
    {
        return $this->state(fn () => ['deadline' => now()->addDays($days)->toDateString()]);
    }
}
