<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Http\Request;

class EmailMarketingController extends Controller
{
    public function index(Request $request)
    {
        $subscribers = NewsletterSubscriber::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();

                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.email-marketing.index', [
            'subscribers' => $subscribers,
            'campaigns' => EmailCampaign::latest()->take(10)->get(),
            'activeSubscriberCount' => NewsletterSubscriber::where('is_active', true)->count(),
            'memberCount' => User::count(),
        ]);
    }

    public function storeSubscriber(Request $request)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:newsletter_subscribers,email'],
        ]);

        NewsletterSubscriber::create([
            ...$data,
            'source' => 'admin',
            'is_active' => true,
            'subscribed_at' => now(),
        ]);

        return back()->with('status', 'Subscriber added.');
    }

    public function importMembers()
    {
        $created = 0;

        User::query()->select(['name', 'email'])->chunk(100, function ($users) use (&$created) {
            foreach ($users as $user) {
                $subscriber = NewsletterSubscriber::firstOrCreate(
                    ['email' => $user->email],
                    [
                        'name' => $user->name,
                        'source' => 'member import',
                        'is_active' => true,
                        'subscribed_at' => now(),
                    ]
                );

                if ($subscriber->wasRecentlyCreated) {
                    $created++;
                }
            }
        });

        return back()->with('status', $created.' member emails imported.');
    }

    public function storeCampaign(Request $request)
    {
        EmailCampaign::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,ready'],
        ]));

        return back()->with('status', 'Campaign draft saved.');
    }

    public function destroySubscriber(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('status', 'Subscriber removed.');
    }
}
