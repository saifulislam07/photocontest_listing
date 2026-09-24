<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /**
     * Staff accounts are never removed from the member list: losing an
     * admin by a stray tick is hard to undo, and it is not what bulk
     * deletion of members is for.
     */
    public const STAFF_ROLES = ['Super Admin', 'Admin', 'Editor', 'Moderator'];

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
            'staffRoles' => self::STAFF_ROLES,
            'roles' => ['Super Admin', 'Admin', 'Editor', 'Moderator', 'Subscriber', 'Free User'],
        ]);
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $members = User::whereIn('id', $data['ids'])
            ->whereKeyNot($request->user()->id)
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('name', self::STAFF_ROLES))
            ->get();

        foreach ($members as $member) {
            // API tokens are a polymorphic relation with no foreign key, so
            // they would outlive the account. Subscriptions, payments,
            // favourites and devices cascade in the database.
            $member->tokens()->delete();
            $member->delete();
        }

        $skipped = count($data['ids']) - $members->count();
        $response = back()->with('status', $members->count().' members deleted.');

        return $skipped
            ? $response->with('error', "{$skipped} selected accounts were kept: your own account and staff accounts cannot be deleted here.")
            : $response;
    }
}
