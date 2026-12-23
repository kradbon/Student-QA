<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function manage(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'action' => ['required', 'in:export,sessions,challenge,close'],
            'confirm' => ['accepted_if:action,close'],
        ]);
        $user = $request->user();
        $request->session()->regenerate(true);
        if ($data['action'] === 'export') {
            $user->audit('export');

            return response()->streamDownload(function () use ($user) {
                $encode = fn ($value) => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                echo '{"account":'.$encode($user->only(['name', 'email', 'locale', 'role', 'created_at', 'reputation', 'public_profile', 'topic_alerts', 'mention_alerts']));
                $datasets = [
                    'questions' => $user->questions()->select('id', 'title', 'body', 'status', 'created_at'),
                    'answers' => $user->answers()->select('id', 'question_id', 'body', 'status', 'created_at'),
                    'study' => $user->studyItems()->select('id', 'folder', 'prompt', 'solution', 'hint', 'note', 'due_at'),
                    'notes' => DB::table('retained_notes')->where('user_id', $user->id)->select('id', 'note'),
                    'events' => DB::table('account_events')->where('user_id', $user->id)->select('id', 'event', 'created_at'),
                    'reputation' => $user->reputationTransactions()->select('id', 'reason', 'points', 'created_at'),
                ];
                foreach ($datasets as $name => $query) {
                    echo ',"'.$name.'":[';
                    $comma = '';
                    foreach ($query->lazyById(100) as $item) {
                        echo $comma.$encode($item);
                        $comma = ',';
                    }
                    echo ']';
                }
                echo '}';
            }, 'account.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store']);
        }
        if ($data['action'] === 'close') {
            abort_unless($user->isRole('student'), 403);
            $avatar = $user->avatar_path;
            DB::transaction(function () use ($user) {
                $account = User::lockForUpdate()->findOrFail($user->id);
                abort_unless($account->isRole('student') && $account->password === $user->password, 409);
                Password::deleteToken($account);
                $account->notifications()->delete();
                $account->studyItems()->delete();
                $account->followedTopics()->detach();
                foreach (['retained_notes', 'alert_windows', 'path_progress', 'sessions'] as $table) {
                    DB::table($table)->where('user_id', $account->id)->delete();
                }
                $account->forceFill(['status' => 'closed', 'email' => Str::uuid().'@deleted.invalid', 'email_verified_at' => null,
                    'name' => __('messages.deleted_user'), 'avatar_path' => null, 'password' => Str::random(60), 'remember_token' => null,
                    'public_profile' => false, 'email_challenge' => false, 'mention_alerts' => false, 'topic_alerts' => false])->save();
                DB::table('upload_contents')->where('user_id', $account->id)->delete();
                $account->audit('closed');
            });
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if (! config('filesystems.database_uploads') && $avatar && preg_match('~^avatars/[a-zA-Z0-9]+\\.[a-zA-Z0-9]+$~D', $avatar)) {
                Storage::disk('public')->delete($avatar);
            }

            return redirect()->route('home');
        }
        if ($data['action'] === 'challenge') {
            abort_unless(config('mail.account_delivery') && $user->hasVerifiedEmail(), 403);
            $user->email_challenge = ! $user->email_challenge;
            $user->save();
            $user->audit($user->email_challenge ? 'challenge_enabled' : 'challenge_disabled');
        }
        Auth::logoutOtherDevices($data['current_password']);
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $user->audit('sessions_revoked');

        return back()->with('success',__('messages.settings_saved'));
    }
}
