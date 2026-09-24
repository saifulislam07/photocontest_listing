<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ContestBannerTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function contestFields(array $overrides = []): array
    {
        return [
            'title' => 'Autumn Light Prize',
            'status' => 'published',
            'entry_fee' => 0,
            'currency' => 'USD',
            ...$overrides,
        ];
    }

    public function test_a_new_contest_stores_its_uploaded_banner(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.contests.store'), $this->contestFields([
            'banner' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
        ]))->assertRedirect(route('admin.contests.index'));

        $contest = Contest::firstOrFail();

        $this->assertStringStartsWith('contests/', $contest->banner_path);
        Storage::disk('public')->assertExists($contest->banner_path);
    }

    public function test_replacing_a_banner_deletes_the_old_file(): void
    {
        $this->actingAsAdmin();
        $old = UploadedFile::fake()->image('old.jpg', 1200, 600)->store('contests', 'public');
        $contest = Contest::factory()->published()->create(['banner_path' => $old]);

        $this->put(route('admin.contests.update', $contest), $this->contestFields([
            'title' => $contest->title,
            'banner' => UploadedFile::fake()->image('new.png', 1600, 900),
        ]))->assertRedirect(route('admin.contests.index'));

        $contest->refresh();

        $this->assertNotSame($old, $contest->banner_path);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($contest->banner_path);
    }

    public function test_a_banner_can_be_removed(): void
    {
        $this->actingAsAdmin();
        $old = UploadedFile::fake()->image('old.jpg', 1200, 600)->store('contests', 'public');
        $contest = Contest::factory()->published()->create(['banner_path' => $old]);

        $this->put(route('admin.contests.update', $contest), $this->contestFields([
            'title' => $contest->title,
            'remove_banner' => '1',
        ]))->assertRedirect(route('admin.contests.index'));

        $this->assertNull($contest->refresh()->banner_path);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_saving_without_a_new_file_keeps_the_banner(): void
    {
        $this->actingAsAdmin();
        $old = UploadedFile::fake()->image('old.jpg', 1200, 600)->store('contests', 'public');
        $contest = Contest::factory()->published()->create(['banner_path' => $old]);

        $this->put(route('admin.contests.update', $contest), $this->contestFields(['title' => $contest->title]))
            ->assertRedirect(route('admin.contests.index'));

        $this->assertSame($old, $contest->refresh()->banner_path);
        Storage::disk('public')->assertExists($old);
    }

    public function test_non_images_and_tiny_images_are_rejected(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.contests.store'), $this->contestFields([
            'banner' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('banner');

        $this->post(route('admin.contests.store'), $this->contestFields([
            'banner' => UploadedFile::fake()->image('icon.png', 64, 64),
        ]))->assertSessionHasErrors('banner');

        $this->assertDatabaseCount('contests', 0);
    }

    public function test_the_form_offers_an_upload_field(): void
    {
        $this->actingAsAdmin();

        $this->get(route('admin.contests.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="banner"', false);
    }
}
