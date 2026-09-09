<?php

namespace Database\Seeders;

use App\Models\Advertisement;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SeoSetting;
use App\Models\SiteSetting;
use App\Models\SubscriptionPackage;
use App\Models\Tag;
use App\Models\TrackingSetting;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PlatformDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@photocontests.test'],
            ['name' => 'Platform Admin', 'password' => Hash::make('password')]
        );
        $admin->assignRole('Super Admin');

        $subscriber = User::updateOrCreate(
            ['email' => 'subscriber@photocontests.test'],
            ['name' => 'Demo Subscriber', 'password' => Hash::make('password')]
        );
        $subscriber->assignRole('Subscriber');

        $categories = collect([
            ['name' => 'Awards', 'description' => 'Prestigious photography awards and juried competitions.'],
            ['name' => 'Grants', 'description' => 'Funding opportunities for photographers and visual storytellers.'],
            ['name' => 'Open Calls', 'description' => 'Editorial, gallery, festival, and exhibition open calls.'],
            ['name' => 'Exhibitions', 'description' => 'Calls connected to exhibitions and gallery showcases.'],
            ['name' => 'Mobile Photography', 'description' => 'Opportunities open to smartphone and mobile image makers.'],
            ['name' => 'Student Contests', 'description' => 'Photography competitions for students and emerging artists.'],
        ])->mapWithKeys(fn ($category) => [
            $category['name'] => Category::updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                ['name' => $category['name'], 'description' => $category['description'], 'is_active' => true]
            ),
        ]);

        $countries = collect([
            ['name' => 'Global', 'iso_code' => 'GLB'],
            ['name' => 'United States', 'iso_code' => 'USA'],
            ['name' => 'United Kingdom', 'iso_code' => 'GBR'],
            ['name' => 'Germany', 'iso_code' => 'DEU'],
            ['name' => 'France', 'iso_code' => 'FRA'],
            ['name' => 'Japan', 'iso_code' => 'JPN'],
            ['name' => 'Bangladesh', 'iso_code' => 'BGD'],
        ])->mapWithKeys(fn ($country) => [
            $country['name'] => Country::updateOrCreate(
                ['slug' => Str::slug($country['name'])],
                ['name' => $country['name'], 'iso_code' => $country['iso_code'], 'is_active' => true]
            ),
        ]);

        $tags = collect(['Portrait', 'Documentary', 'Landscape', 'Street', 'Fine Art', 'Wildlife', 'Travel', 'Black and White'])
            ->mapWithKeys(fn ($name) => [
                $name => Tag::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]),
            ]);

        $contestRows = [
            [
                'title' => 'Global Documentary Photography Award',
                'category' => 'Awards',
                'country' => 'Global',
                'organizer' => 'World Photo Foundation',
                'entry_fee' => 0,
                'prize' => 'USD 5,000 grant and international exhibition',
                'deadline' => now()->addDays(21)->toDateString(),
                'tags' => ['Documentary', 'Black and White'],
            ],
            [
                'title' => 'Emerging Nature Photographer Grant',
                'category' => 'Grants',
                'country' => 'United States',
                'organizer' => 'Nature Lens Collective',
                'entry_fee' => 15,
                'prize' => 'USD 2,500 project support',
                'deadline' => now()->addDays(35)->toDateString(),
                'tags' => ['Wildlife', 'Landscape'],
            ],
            [
                'title' => 'International Street Photography Open Call',
                'category' => 'Open Calls',
                'country' => 'United Kingdom',
                'organizer' => 'Urban Frame Gallery',
                'entry_fee' => 10,
                'prize' => 'Group exhibition and publication feature',
                'deadline' => now()->addDays(10)->toDateString(),
                'tags' => ['Street', 'Travel'],
            ],
            [
                'title' => 'Mobile Vision Photo Challenge',
                'category' => 'Mobile Photography',
                'country' => 'Japan',
                'organizer' => 'Pocket Camera Festival',
                'entry_fee' => 0,
                'prize' => 'Featured festival screening',
                'deadline' => now()->addDays(7)->toDateString(),
                'tags' => ['Mobile Photography', 'Street'],
            ],
            [
                'title' => 'Young Photographers Exhibition Call',
                'category' => 'Student Contests',
                'country' => 'Germany',
                'organizer' => 'Neue Bilder Institute',
                'entry_fee' => 0,
                'prize' => 'Mentorship, certificate, and exhibition',
                'deadline' => now()->addDays(48)->toDateString(),
                'tags' => ['Portrait', 'Fine Art'],
            ],
            [
                'title' => 'Bangladesh Visual Stories Prize',
                'category' => 'Awards',
                'country' => 'Bangladesh',
                'organizer' => 'Dhaka Photo Network',
                'entry_fee' => 5,
                'prize' => 'BDT 100,000 and portfolio review',
                'deadline' => now()->addDays(16)->toDateString(),
                'tags' => ['Documentary', 'Portrait'],
            ],
        ];

        foreach ($contestRows as $index => $row) {
            $sourceUrl = 'https://example.com/photo-contests/'.Str::slug($row['title']);
            $contest = Contest::updateOrCreate(
                ['slug' => Str::slug($row['title'])],
                [
                    'category_id' => $categories[$row['category']]->id,
                    'country_id' => $countries[$row['country']]->id,
                    'title' => $row['title'],
                    'slug' => Str::slug($row['title']),
                    'organizer' => $row['organizer'],
                    'entry_fee' => $row['entry_fee'],
                    'currency' => $row['country'] === 'Bangladesh' ? 'BDT' : 'USD',
                    'prize' => $row['prize'],
                    'deadline' => $row['deadline'],
                    'submission_url' => 'https://example.com/submit/'.($index + 1),
                    'official_url' => $sourceUrl,
                    'description' => 'A curated sample opportunity for photographers seeking credible contests, grants, awards, exhibitions, and open calls.',
                    'rules' => 'Submit original work only. Follow the official submission guidelines and respect all copyright requirements.',
                    'eligibility' => 'Open to photographers worldwide unless the organizer specifies regional restrictions.',
                    'seo_title' => $row['title'].' | Photography Contest',
                    'seo_description' => 'Deadline, prize, eligibility, and submission details for '.$row['title'].'.',
                    'seo_keywords' => 'photography contest, '.$row['category'].', '.$row['country'],
                    'source_url' => $sourceUrl,
                    'status' => 'published',
                    'published_at' => now()->subDays($index),
                ]
            );

            $contest->tags()->sync(collect($row['tags'])
                ->filter(fn ($tagName) => isset($tags[$tagName]))
                ->map(fn ($tagName) => $tags[$tagName]->id)
                ->all());
        }

        $packages = [
            ['name' => 'Free', 'price' => 0, 'duration_days' => 30, 'daily_link_view_limit' => 2, 'monthly_link_view_limit' => 30, 'has_unlimited_access' => false, 'is_featured' => false],
            ['name' => 'Pro Monthly', 'price' => 9.99, 'duration_days' => 30, 'daily_link_view_limit' => null, 'monthly_link_view_limit' => null, 'has_unlimited_access' => true, 'is_featured' => true],
            ['name' => 'Studio Annual', 'price' => 79.99, 'duration_days' => 365, 'daily_link_view_limit' => null, 'monthly_link_view_limit' => null, 'has_unlimited_access' => true, 'is_featured' => false],
        ];

        foreach ($packages as $package) {
            SubscriptionPackage::updateOrCreate(
                ['slug' => Str::slug($package['name'])],
                ['currency' => 'USD', 'is_active' => true, ...$package]
            );
        }

        $proPackage = SubscriptionPackage::where('slug', 'pro-monthly')->first();
        if ($proPackage) {
            UserSubscription::updateOrCreate(
                ['user_id' => $subscriber->id, 'subscription_package_id' => $proPackage->id],
                ['status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29)]
            );
        }

        foreach ([
            'daily_free_link_view_limit' => ['value' => '2', 'type' => 'integer'],
            'guest_can_view_links' => ['value' => 'false', 'type' => 'boolean'],
            'support_email' => ['value' => 'support@photocontests.test', 'type' => 'string'],
        ] as $key => $setting) {
            SiteSetting::updateOrCreate(['key' => $key], $setting);
        }

        TrackingSetting::updateOrCreate(
            ['id' => 1],
            [
                'google_analytics_id' => 'G-XXXXXXXXXX',
                'google_tag_manager_code' => null,
                'google_search_console_token' => 'demo-verification-token',
                'facebook_pixel_id' => null,
                'facebook_messenger_code' => null,
                'is_active' => true,
            ]
        );

        foreach ([
            'About Us' => 'We curate global photography contests, awards, grants, exhibitions, and open calls for photographers at every stage.',
            'Contact Us' => 'For support, partnerships, or correction requests, contact support@photocontests.test.',
            'FAQ' => 'Find answers about subscriptions, free link limits, contest verification, and submission links.',
            'Terms and Conditions' => 'Use this platform responsibly. Always verify final details on the official contest website.',
            'Privacy Policy' => 'We collect account and usage data only to provide contest discovery, subscription, and notification features.',
            'Refund Policy' => 'Refunds for manual payments are reviewed by administrators according to payment status and usage.',
            'Cookie Policy' => 'Cookies are used for authentication, analytics, and platform preferences.',
        ] as $title => $content) {
            Page::updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    'content' => $content,
                    'seo_title' => $title.' | Photo Contests',
                    'seo_description' => Str::limit($content, 150),
                    'is_published' => true,
                ]
            );
        }

        foreach ([
            'How to Choose the Right Photography Contest' => 'Look for transparent rules, credible jury members, clear copyright terms, and realistic prizes before submitting.',
            'Free vs Paid Photography Contests' => 'Free contests are accessible, while paid contests can offer stronger curation and funding. The key is checking value and trust.',
            'Preparing a Strong Contest Submission' => 'Build a tight edit, follow file requirements exactly, and write a concise artist statement when requested.',
        ] as $title => $content) {
            BlogPost::updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'user_id' => $admin->id,
                    'title' => $title,
                    'excerpt' => Str::limit($content, 120),
                    'content' => $content,
                    'seo_title' => $title,
                    'seo_description' => Str::limit($content, 150),
                    'is_published' => true,
                    'published_at' => Carbon::now()->subDays(rand(1, 10)),
                ]
            );
        }

        $header = Menu::updateOrCreate(['location' => 'header'], ['name' => 'Header Menu', 'is_active' => true]);
        foreach ([
            ['label' => 'Home', 'url' => '/', 'sort_order' => 1],
            ['label' => 'Contests', 'url' => '/contests', 'sort_order' => 2],
            ['label' => 'Free Contests', 'url' => '/contests/free', 'sort_order' => 3],
            ['label' => 'Pricing', 'url' => '/pricing', 'sort_order' => 4],
            ['label' => 'Blog', 'url' => '/blog', 'sort_order' => 5],
        ] as $item) {
            MenuItem::updateOrCreate(
                ['menu_id' => $header->id, 'label' => $item['label']],
                ['url' => $item['url'], 'sort_order' => $item['sort_order'], 'opens_new_tab' => false]
            );
        }

        foreach ([
            'home' => ['Photography Contests, Grants, Awards and Open Calls', 'Discover curated photography opportunities from around the world.'],
            'contests.index' => ['Browse Photography Contests', 'Find free and paid photography contests by category, country, and deadline.'],
            'pricing' => ['Subscription Packages', 'Unlock more official contest submission links with flexible subscription plans.'],
        ] as $routeName => [$title, $description]) {
            SeoSetting::updateOrCreate(
                ['route_name' => $routeName],
                ['meta_title' => $title, 'meta_description' => $description, 'meta_keywords' => 'photography contests, grants, awards, open calls']
            );
        }

        foreach ([
            'home_hero' => 'Sponsored Spotlight: Portfolio Review Week',
            'home_featured' => 'Sponsored: Global Photo Gear Awards',
            'home_sidebar' => 'Partner: Print Lab for Contest Entries',
            'contests_top' => 'Sponsored: International Open Call Network',
            'contests_sidebar' => 'Partner: Deadline Reminder Toolkit',
            'contest_detail_sidebar' => 'Sponsored: Pro Submission Checklist',
        ] as $placement => $name) {
            Advertisement::updateOrCreate(
                ['placement' => $placement, 'name' => $name],
                [
                    'image_path' => null,
                    'target_url' => 'https://example.com/sponsors/'.Str::slug($name),
                    'is_active' => true,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addMonths(6),
                ]
            );
        }
    }
}
