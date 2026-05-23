<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $members = User::query()
            ->with(['roles', 'subscriptions.package'])
            ->withCount(['favoriteContests', 'linkViewLogs'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();

                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })
            ->when($request->filled('role'), fn ($query) => $query->role($request->role))
            ->when($request->filled('email_status'), function ($query) use ($request) {
                $request->email_status === 'verified'
                    ? $query->whereNotNull('email_verified_at')
                    : $query->whereNull('email_verified_at');
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.members.index', [
            'members' => $members,
            'roles' => ['Super Admin', 'Admin', 'Editor', 'Moderator', 'Subscriber', 'Free User'],
        ]);
    }
}
