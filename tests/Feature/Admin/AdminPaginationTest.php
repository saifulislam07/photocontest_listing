<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;

/**
 * AdminLTE is Bootstrap 4; Laravel's default pagination view is Tailwind,
 * which renders as oversized arrow icons and unstyled numbers in the panel.
 */
class AdminPaginationTest extends AdminTestCase
{
    public function test_admin_lists_use_bootstrap_pagination(): void
    {
        $this->actingAsAdmin();

        foreach (range(1, 21) as $i) {
            Contest::create(['title' => "Contest {$i}", 'slug' => "contest-{$i}", 'status' => 'pending']);
        }

        $this->get(route('admin.contests.index'))
            ->assertOk()
            ->assertSee('class="page-item', false)
            ->assertSee(route('admin.contests.index', ['page' => 2]), false)
            ->assertDontSee('<svg', false);
    }
}
