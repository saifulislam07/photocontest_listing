<?php

namespace Tests\Feature\Admin;

use App\Support\SiteContent;

class SiteContentTest extends AdminTestCase
{
    private function settings(array $content = []): array
    {
        return ['daily_free_link_view_limit' => 2, 'content' => $content];
    }

    public function test_the_api_serves_defaults_until_an_editor_changes_something(): void
    {
        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('data.content.site_name', 'Lumen')
            ->assertJsonPath('data.content.free_title', 'No fee, no catch. Enter in minutes.')
            ->assertJsonPath('data.content.masthead_note', null);
    }

    public function test_saved_text_reaches_the_api_immediately(): void
    {
        $this->actingAsAdmin();
        $this->getJson('/api/v1/app-config'); // warm the setting cache

        $this->put(route('admin.settings.update'), $this->settings([
            'site_name' => 'Aperture',
            'free_title' => 'Free this week',
        ]))->assertSessionHasNoErrors();

        $this->getJson('/api/v1/app-config')
            ->assertJsonPath('data.content.site_name', 'Aperture')
            ->assertJsonPath('data.content.free_title', 'Free this week')
            ->assertJsonPath('data.content.journal_title', 'Advice, results and stories.');
    }

    public function test_clearing_a_field_restores_its_default(): void
    {
        $this->actingAsAdmin();
        SiteContent::save(['free_title' => 'Old override']);

        $this->put(route('admin.settings.update'), $this->settings(['free_title' => '   ']))
            ->assertSessionHasNoErrors();

        $this->assertSame('No fee, no catch. Enter in minutes.', SiteContent::all()['free_title']);
    }

    public function test_unknown_fields_are_ignored(): void
    {
        SiteContent::save(['site_name' => 'Aperture', 'not_a_field' => 'x']);

        $this->assertArrayNotHasKey('not_a_field', SiteContent::all());
    }

    public function test_the_banner_link_must_be_a_path_or_a_web_url(): void
    {
        $this->actingAsAdmin();

        $this->put(route('admin.settings.update'), $this->settings(['trust_link_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('content.trust_link_url');
    }

    public function test_the_settings_page_shows_every_field_with_its_default(): void
    {
        $this->actingAsAdmin();

        $response = $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Website text');

        foreach (array_keys(SiteContent::defaults()) as $field) {
            $response->assertSee("name=\"content[{$field}]\"", false);
        }

        $response->assertSee('placeholder="No fee, no catch. Enter in minutes."', false);
    }
}
