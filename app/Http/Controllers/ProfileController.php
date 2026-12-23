<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($request->user()->id)],
            'locale' => ['required', 'in:tj,ru,en'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'current_password' => [Rule::requiredIf($request->input('email') !== $request->user()->email), 'required_with:password', 'nullable', 'string', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        abort_if($user->email_challenge && $user->email !== $data['email'], 409);
        $oldAvatar = $user->avatar_path;
        $avatar = $request->file('avatar');
        $database = config('filesystems.database_uploads');
        unset($data['remove_avatar'], $data['avatar']);
        unset($data['current_password'], $data['password_confirmation']);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if ($avatar) {
            $data['avatar_path'] = $database ? $avatar->hashName('avatars') : $avatar->store('avatars', 'public');
        } elseif ($request->boolean('remove_avatar')) {
            $data['avatar_path'] = null;
        }

        if ($user->email !== $data['email']) {
            Password::deleteToken($user);
            $user->email_verified_at = null;
            $user->audit('email_changed');
        }
        $user->public_profile = $request->boolean('public_profile');
        if (! $user->public_profile) {
            $user->studyItems()->where('share_card', true)->update(['share_card' => false]);
        }
        if (isset($data['password'])) {
            $user->setRememberToken(Str::random(60));
            $user->audit('password_changed');
            Password::deleteToken($user);
        }
        DB::transaction(function () use ($user, $data, $database, $avatar) {
            $user->update($data);
            if (array_key_exists('avatar_path', $data)) {
                $contents = DB::table('upload_contents')->where('user_id', $user->id);
                if ($database && $avatar) {
                    $contents->updateOrInsert(['user_id' => $user->id], ['base64' => base64_encode($avatar->get())]);
                } else {
                    $contents->delete();
                }
            }
        });
        if (isset($data['password'])) {
            $request->session()->regenerate();
        }
        if (! $database && $oldAvatar && $oldAvatar !== $user->avatar_path) {
            Storage::disk('public')->delete($oldAvatar);
        }
        $request->session()->put('locale', $data['locale']);

        return back()->with('success', __('messages.profile_saved'));
    }
}
