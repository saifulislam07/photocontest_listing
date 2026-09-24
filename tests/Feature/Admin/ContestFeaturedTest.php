<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;

class ContestFeaturedTest extends AdminTestCase
{
    private function fieldsFor(Contest $contest, array $overrides = []): array
    {
        return [
            'title' => $contest->title,
            'status' => 'published',
            'entry_fee' => 0,
            'currency' => 'USD',
            ...$overrides,
        ];
    }

    public function test_ticking_the_checkbox_features_a_contest(): void
    {
        $this->actingAsAdmin();
        $contest = Contest::factory()->published()->create();

        $this->put(route('admin.contests.update', $contest), $this->fieldsFor($contest, ['is_featured' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertTrue($contest->refresh()->is_featured);
    }

    public function test_an_unticked_checkbox_unfeatures_it(): void
    {
        $this->actingAsAdmin();
        $contest = Contest::factory()->published()->featured()->create();

        // Browsers omit unticked checkboxes entirely.
        $this->put(route('admin.contests.update', $contest), $this->fieldsFor($contest))
            ->assertSessionHasNoErrors();

        $this->assertFalse($contest->refresh()->is_featured);
    }

    public function test_featured_contests_lead_the_home_payload(): void
    {
        $newest = Contest::factory()->published()->create(['published_at' => now()]);
        $picked = Contest::factory()->published()->featured()->create(['published_at' => now()->subMonth()]);

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('data.featured_contests.0.slug', $picked->slug)
            ->assertJsonPath('data.featured_contests.0.is_featured', true)
            ->assertJsonPath('data.featured_contests.1.slug', $newest->slug);
    }

    public function test_featuring_a_contest_refreshes_the_cached_home_payload(): void
    {
        $contest = Contest::factory()->published()->create(['published_at' => now()->subMonth()]);
        Contest::factory()->published()->create(['published_at' => now()]);

        // Warm the cache with the old order.
        $this->getJson('/api/v1/home')->assertJsonPath('data.featured_contests.1.slug', $contest->slug);

        $contest->update(['is_featured' => true]);

        $this->getJson('/api/v1/home')->assertJsonPath('data.featured_contests.0.slug', $contest->slug);
    }

    public function test_the_contest_list_marks_featured_rows(): void
    {
        $this->actingAsAdmin();
        Contest::factory()->published()->featured()->create(['title' => 'Picked Prize']);

        $this->get(route('admin.contests.index'))->assertOk()->assertSee('Featured');
    }
}
