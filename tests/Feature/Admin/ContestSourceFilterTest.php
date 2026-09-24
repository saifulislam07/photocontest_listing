<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;
use App\Models\ContestImportRun;

class ContestSourceFilterTest extends AdminTestCase
{
    public function test_the_contest_list_filters_by_source_and_shows_the_last_import(): void
    {
        $this->actingAsAdmin();
        Contest::create(['title' => 'Imported One', 'slug' => 'imported-one', 'source' => 'photocontestguru', 'source_url' => 'https://photocontestguru.com/contests/imported-one', 'status' => 'pending']);
        Contest::create(['title' => 'Hand Made', 'slug' => 'hand-made', 'status' => 'published']);
        ContestImportRun::create(['source' => 'photocontestguru', 'status' => 'completed', 'created' => 7, 'published' => 6, 'held' => 1, 'finished_at' => now()]);

        $this->get(route('admin.contests.index', ['source' => 'photocontestguru']))
            ->assertOk()
            ->assertSee('Imported One')
            ->assertSee('Imported from Photo Contest Guru')
            ->assertDontSee('Hand Made')
            ->assertSee('6 published, 1 held for review');

        $this->get(route('admin.contests.index', ['source' => 'manual']))
            ->assertOk()
            ->assertSee('Hand Made')
            ->assertDontSee('Imported One');
    }
}
