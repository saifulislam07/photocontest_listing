<?php

namespace Tests\Feature\Admin;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Models\Menu;
use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Categories, countries, menus, blog posts and pages — everything the public
 * site shows that editors could not previously change.
 */
class ContentAdminTest extends AdminTestCase
{
    public function test_every_content_screen_renders(): void
    {
        $this->actingAsAdmin();
        $menu = Menu::create(['name' => 'Main', 'location' => 'header', 'is_active' => true]);

        foreach ([
            'admin.categories.index', 'admin.categories.create',
            'admin.countries.index', 'admin.countries.create',
            'admin.menus.index', 'admin.menus.create',
            'admin.blog-posts.index', 'admin.blog-posts.create',
            'admin.pages.index', 'admin.pages.create',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('admin.menus.edit', $menu))->assertOk();
    }

    public function test_roles_without_the_permission_are_kept_out(): void
    {
        $this->actingAsAdmin('Moderator');

        $this->get(route('admin.categories.index'))->assertForbidden();
        $this->post(route('admin.pages.store'), ['title' => 'Nope'])->assertForbidden();
    }

    public function test_editors_can_manage_content(): void
    {
        $this->actingAsAdmin('Editor');

        $this->get(route('admin.blog-posts.index'))->assertOk();
    }

    public function test_a_category_gets_a_slug_from_its_name_and_shows_in_the_api(): void
    {
        $this->actingAsAdmin();

        // Warm the cache first, so the test proves the save clears it.
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(0, 'data');

        $this->post(route('admin.categories.store'), ['name' => 'Street Photography', 'is_active' => '1'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['slug' => 'street-photography', 'is_active' => true]);
        $this->getJson('/api/v1/categories')->assertJsonPath('data.0.slug', 'street-photography');
    }

    public function test_hiding_a_category_removes_it_from_the_facets(): void
    {
        $this->actingAsAdmin();
        $category = Category::factory()->create(['is_active' => true]);
        Contest::factory()->published()->create(['category_id' => $category->id]);

        $this->getJson('/api/v1/contests/filters')->assertJsonCount(1, 'data.categories');

        $this->put(route('admin.categories.update', $category), ['name' => $category->name, 'slug' => $category->slug])
            ->assertSessionHasNoErrors();

        $this->assertFalse((bool) $category->refresh()->is_active);
        $this->getJson('/api/v1/contests/filters')->assertJsonCount(0, 'data.categories');
    }

    public function test_deleting_a_country_keeps_its_contests(): void
    {
        $this->actingAsAdmin();
        $country = Country::factory()->create();
        $contest = Contest::factory()->published()->create(['country_id' => $country->id]);

        $this->delete(route('admin.countries.destroy', $country))->assertRedirect();

        $this->assertModelMissing($country);
        $this->assertNull($contest->refresh()->country_id);
    }

    public function test_categories_can_be_deleted_in_bulk_and_their_contests_survive(): void
    {
        $this->actingAsAdmin();
        [$first, $second, $kept] = Category::factory()->count(3)->create();
        $contest = Contest::factory()->published()->create(['category_id' => $first->id]);

        $this->getJson('/api/v1/categories')->assertJsonCount(3, 'data'); // warm the cache

        $this->delete(route('admin.categories.bulk-destroy'), ['ids' => [$first->id, $second->id]])
            ->assertRedirect()
            ->assertSessionHas('status', '2 categories deleted. Their contests are now “Open call”.');

        $this->assertModelMissing($first);
        $this->assertModelMissing($second);
        $this->assertModelExists($kept);
        $this->assertNull($contest->refresh()->category_id);
        $this->getJson('/api/v1/categories')->assertJsonCount(1, 'data');
    }

    public function test_the_category_list_offers_bulk_delete(): void
    {
        $this->actingAsAdmin();
        Category::factory()->create();

        $this->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('data-check-all="categories"', false)
            ->assertSee('Delete selected');
    }

    public function test_bulk_delete_needs_a_selection_and_the_permission(): void
    {
        $this->actingAsAdmin();
        $this->delete(route('admin.categories.bulk-destroy'), ['ids' => []])->assertSessionHasErrors('ids');

        $category = Category::factory()->create();
        $this->actingAsAdmin('Moderator');
        $this->delete(route('admin.categories.bulk-destroy'), ['ids' => [$category->id]])->assertForbidden();
        $this->assertModelExists($category);
    }

    public function test_countries_can_be_deleted_in_bulk_and_their_contests_survive(): void
    {
        $this->actingAsAdmin();
        [$first, $second, $kept] = Country::factory()->count(3)->create();
        $contest = Contest::factory()->published()->create(['country_id' => $first->id]);

        $this->delete(route('admin.countries.bulk-destroy'), ['ids' => [$first->id, $second->id]])
            ->assertSessionHas('status', '2 countries deleted. Their contests are now “Global”.');

        $this->assertModelMissing($first);
        $this->assertModelMissing($second);
        $this->assertModelExists($kept);
        $this->assertNull($contest->refresh()->country_id);
    }

    public function test_blog_posts_can_be_deleted_in_bulk_along_with_their_images(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();
        $image = UploadedFile::fake()->image('cover.jpg', 900, 1200)->store('blog', 'public');
        $withImage = BlogPost::factory()->create(['featured_image_path' => $image]);
        $plain = BlogPost::factory()->create();
        $kept = BlogPost::factory()->create();

        $this->delete(route('admin.blog-posts.bulk-destroy'), ['ids' => [$withImage->id, $plain->id]])
            ->assertSessionHas('status', '2 posts deleted.');

        $this->assertModelMissing($withImage);
        $this->assertModelMissing($plain);
        $this->assertModelExists($kept);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_deleting_one_blog_post_also_removes_its_image(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();
        $image = UploadedFile::fake()->image('cover.jpg', 900, 1200)->store('blog', 'public');
        $post = BlogPost::factory()->create(['featured_image_path' => $image]);

        $this->delete(route('admin.blog-posts.destroy', $post))->assertRedirect();

        Storage::disk('public')->assertMissing($image);
    }

    public function test_country_and_blog_lists_offer_bulk_delete(): void
    {
        $this->actingAsAdmin();
        Country::factory()->create();
        BlogPost::factory()->create();

        $this->get(route('admin.countries.index'))->assertSee('data-check-all="countries"', false);
        $this->get(route('admin.blog-posts.index'))->assertSee('data-check-all="blog-posts"', false);
    }

    public function test_country_iso_codes_are_normalised(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.countries.store'), ['name' => 'Bangladesh', 'iso_code' => ' bd ', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('countries', ['slug' => 'bangladesh', 'iso_code' => 'BD']);
    }

    public function test_menu_links_can_be_added_edited_and_removed_and_the_api_follows(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.menus.store'), ['name' => 'Main', 'location' => 'header', 'is_active' => '1'])
            ->assertRedirect();
        $menu = Menu::firstOrFail();

        $this->post(route('admin.menus.items.store', $menu), ['label' => 'Contests', 'url' => '/contests'])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.menus.items.store', $menu), ['label' => 'Journal', 'url' => '/blog'])
            ->assertSessionHasNoErrors();

        $this->getJson('/api/v1/menus/header')
            ->assertOk()
            ->assertJsonPath('data.items.0.label', 'Contests')
            ->assertJsonPath('data.items.1.label', 'Journal');

        $journal = $menu->items()->where('label', 'Journal')->firstOrFail();
        $this->put(route('admin.menus.items.update', [$menu, $journal]), [
            'label' => 'Journal',
            'url' => '/blog',
            'sort_order' => 0,
            'opens_new_tab' => '1',
        ])->assertSessionHasNoErrors();

        $this->getJson('/api/v1/menus/header')
            ->assertJsonPath('data.items.0.label', 'Journal')
            ->assertJsonPath('data.items.0.opens_new_tab', true);

        $this->delete(route('admin.menus.items.destroy', [$menu, $journal]))->assertRedirect();

        $this->getJson('/api/v1/menus/header')->assertJsonCount(1, 'data.items');
    }

    public function test_menu_links_must_be_a_path_or_a_web_url(): void
    {
        $this->actingAsAdmin();
        $menu = Menu::create(['name' => 'Main', 'location' => 'header', 'is_active' => true]);

        $this->post(route('admin.menus.items.store', $menu), ['label' => 'Bad', 'url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('url');
    }

    public function test_menu_items_are_scoped_to_their_menu(): void
    {
        $this->actingAsAdmin();
        $header = Menu::create(['name' => 'Header', 'location' => 'header', 'is_active' => true]);
        $footer = Menu::create(['name' => 'Footer', 'location' => 'footer', 'is_active' => true]);
        $item = $footer->items()->create(['label' => 'About', 'url' => '/pages/about-us']);

        $this->delete(route('admin.menus.items.destroy', [$header, $item]))->assertNotFound();
        $this->assertModelExists($item);
    }

    public function test_a_blog_post_uploads_its_image_and_stamps_its_publish_date(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();

        $this->post(route('admin.blog-posts.store'), [
            'title' => 'Reading a contest rulebook',
            'content' => '<p>Start with the rights clause.</p>',
            'featured_image' => UploadedFile::fake()->image('cover.jpg', 900, 1200),
            'is_published' => '1',
        ])->assertRedirect(route('admin.blog-posts.index'));

        $post = BlogPost::firstOrFail();

        $this->assertSame('reading-a-contest-rulebook', $post->slug);
        $this->assertNotNull($post->published_at);
        Storage::disk('public')->assertExists($post->featured_image_path);

        $this->getJson('/api/v1/home')->assertJsonPath('data.latest_posts.0.slug', $post->slug);
    }

    public function test_a_page_can_be_created_and_edited(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.pages.store'), ['title' => 'About Us', 'content' => '<p>Hi</p>', 'is_published' => '1'])
            ->assertRedirect(route('admin.pages.index'));

        $page = Page::where('slug', 'about-us')->firstOrFail();

        $this->put(route('admin.pages.update', $page), ['title' => 'About Lumen', 'slug' => 'about-us', 'content' => '<p>New</p>'])
            ->assertSessionHasNoErrors();

        $page->refresh();
        $this->assertSame('About Lumen', $page->title);
        $this->assertSame('about-us', $page->slug);
        $this->assertFalse((bool) $page->is_published);
    }
}
