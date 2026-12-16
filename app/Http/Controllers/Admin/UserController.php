<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::where('status', '!=', 'closed')
            ->when($search = trim((string) $request->query('q')), fn ($query) => $query->where(fn ($builder) => $builder->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('role')->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['student', 'moderator', 'admin'])],
            'status' => ['required', Rule::in(['active', 'suspended', 'blocked'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->user()->is($user) && ($data['role'] !== 'admin' || $data['status'] !== 'active')) {
            return back()->with('error', __('messages.cannot_demote_self'));
        }

        if ($user->role === 'admin' && ($data['role'] !== 'admin' || $data['status'] !== 'active')
            && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
            return back()->with('error', __('messages.last_admin'));
        }

        $changed = DB::transaction(function () use ($request, $user, $data): bool {
            $accounts = User::whereKey([$request->user()->id, $user->id])->orderBy('id')->lockForUpdate()->get();
            $actor = $accounts->findOrFail($request->user()->id);
            abort_unless($actor->status === 'active' && $actor->isRole('admin'), 403);
            $user = $accounts->findOrFail($user->id);
            abort_if($user->status === 'closed', 409);
            $user->update(collect($data)->except('note')->all());
            if ($user->wasChanged(['role', 'status'])) {
                $user->moderationLogs()->create([
                    'moderator_id' => $request->user()->id,
                    'action' => 'admin_account_update',
                    'note' => $data['note'] ?? null,
                ]);

                return true;
            }

            return false;
        });

        if ($changed) {
            $user->notify(new PlatformNotification('messages.account_admin_update_notice', route('profile.edit'), 'account_status'));
        }

        return back()->with('success', __('messages.user_saved'));
    }
}
