<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;

/**
 * Editors pick which contests rotate in the homepage hero slider, separately
 * from the featured row.
 */
class ContestSliderTest extends AdminTestCase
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

    public function test_ticking_the_checkbox_puts_a_contest_in_the_slider(): void
    {
        $this->actingAsAdmin();
        $contest = Contest::factory()->published()->create();

        $this->put(route('admin.contests.update', $contest), $this->fieldsFor($contest, ['is_slider' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertTrue($contest->refresh()->is_slider);
        $this->assertFalse($contest->is_featured, 'the two picks are independent');
    }

    public function test_an_unticked_checkbox_takes_it_out(): void
    {
        $this->actingAsAdmin();
        $contest = Contest::factory()->published()->create(['is_slider' => true]);

        $this->put(route('admin.contests.update', $contest), $this->fieldsFor($contest))
            ->assertSessionHasNoErrors();

        $this->assertFalse($contest->refresh()->is_slider);
    }

    public function test_the_home_payload_lists_only_live_open_slider_picks_newest_first(): void
    {
        $older = Contest::factory()->published()->create(['is_slider' => true, 'published_at' => now()->subWeek(), 'deadline' => now()->addMonth()]);
        $newer = Contest::factory()->published()->create(['is_slider' => true, 'published_at' => now(), 'deadline' => null]);
        Contest::factory()->published()->create(['is_slider' => true, 'deadline' => now()->subDay()]);
        Contest::factory()->create(['is_slider' => true, 'status' => 'pending']);
        Contest::factory()->published()->create();

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonCount(2, 'data.slider_contests')
            ->assertJsonPath('data.slider_contests.0.slug', $newer->slug)
            ->assertJsonPath('data.slider_contests.1.slug', $older->slug)
            ->assertJsonPath('data.slider_contests.0.is_slider', true);
    }

    public function test_the_contest_list_marks_slider_rows(): void
    {
        $this->actingAsAdmin();
        Contest::factory()->published()->create(['title' => 'Hero Prize', 'is_slider' => true]);

        $this->get(route('admin.contests.index'))->assertOk()->assertSee('fa-images', false);
    }
}
