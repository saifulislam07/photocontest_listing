<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * POST /contests/submit — the API twin of the Blade submission form
 * (plan 3.2, 5.4).
 */
class ContestSubmissionTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Nordic Light Awards 2026',
            'organizer' => 'Nordic Photo Society',
            'email' => 'organizer@example.com',
            'website' => 'https://nordiclight.example/enter',
            'deadline' => today()->addMonth()->toDateString(),
            'short_description' => 'An open call for landscape photographers.',
            'description' => 'A long form description of the contest and its themes.',
            'fee_type' => 'free',
            'prize' => '$5,000',
            'eligibility' => 'Open worldwide, 18+.',
            'copyrights' => 'Photographers retain full copyright.',
        ], $overrides);
    }

    public function test_a_contest_can_be_submitted(): void
    {
        $response = $this->postJson('/api/v1/contests/submit', $this->payload());

        $response->assertCreated();
        $this->assertSuccessEnvelope($response);

        // Anything submitted from outside waits for an editor.
        $response->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('contests', [
            'title' => 'Nordic Light Awards 2026',
            'status' => 'pending',
            'entry_fee' => 0,
        ]);
    }

    public function test_a_submitted_contest_is_not_publicly_listed(): void
    {
        $this->postJson('/api/v1/contests/submit', $this->payload())->assertCreated();

        $this->getJson('/api/v1/contests')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_a_paid_contest_keeps_its_fee(): void
    {
        $this->postJson('/api/v1/contests/submit', $this->payload([
            'fee_type' => 'paid',
            'entry_fee' => 25,
            'currency' => 'EUR',
        ]))->assertCreated();

        $this->assertDatabaseHas('contests', ['currency' => 'EUR', 'entry_fee' => 25.00]);
    }

    public function test_a_paid_contest_must_state_its_fee(): void
    {
        $this->postJson('/api/v1/contests/submit', $this->payload(['fee_type' => 'paid']))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');
    }

    public function test_categories_and_countries_are_linked_when_given(): void
    {
        $category = Category::factory()->create();
        $country = Country::factory()->create();

        $this->postJson('/api/v1/contests/submit', $this->payload([
            'category_id' => $category->id,
            'country_id' => $country->id,
        ]))->assertCreated();

        $this->assertDatabaseHas('contests', [
            'category_id' => $category->id,
            'country_id' => $country->id,
        ]);
    }

    public function test_a_duplicate_website_is_rejected_with_a_stable_code(): void
    {
        Contest::factory()->published()->create(['submission_url' => 'https://nordiclight.example/enter']);

        $response = $this->postJson('/api/v1/contests/submit', $this->payload());

        $response->assertStatus(409);
        $this->assertErrorEnvelope($response, 'DUPLICATE_SUBMISSION');
        $this->assertSame(1, Contest::count());
    }

    public function test_a_deadline_in_the_past_is_rejected(): void
    {
        $this->postJson('/api/v1/contests/submit', $this->payload([
            'deadline' => today()->subDay()->toDateString(),
        ]))->assertStatus(422);
    }

    public function test_the_website_must_be_a_url(): void
    {
        $this->postJson('/api/v1/contests/submit', $this->payload(['website' => 'not a url']))
            ->assertStatus(422);
    }

    public function test_two_contests_with_the_same_title_get_distinct_slugs(): void
    {
        $this->postJson('/api/v1/contests/submit', $this->payload())->assertCreated();
        $this->postJson('/api/v1/contests/submit', $this->payload([
            'website' => 'https://nordiclight.example/2027',
        ]))->assertCreated();

        $slugs = Contest::pluck('slug')->all();
        $this->assertCount(2, array_unique($slugs));
    }

    public function test_a_logo_upload_is_stored(): void
    {
        Storage::fake('public');

        $this->post('/api/v1/contests/submit', $this->payload([
            'logo' => UploadedFile::fake()->image('logo.jpg'),
        ]), ['Accept' => 'application/json'])->assertCreated();

        $contest = Contest::first();
        $this->assertNotNull($contest->banner_path);
        Storage::disk('public')->assertExists($contest->banner_path);
    }

    public function test_submissions_are_rate_limited(): void
    {
        // Moderating spam is expensive; anonymous writes are capped at 10/hour.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/contests/submit', $this->payload([
                'website' => "https://nordiclight.example/{$i}",
            ]))->assertCreated();
        }

        $response = $this->postJson('/api/v1/contests/submit', $this->payload([
            'website' => 'https://nordiclight.example/overflow',
        ]));

        $response->assertStatus(429);
        $this->assertErrorEnvelope($response, 'RATE_LIMITED');
    }
}
