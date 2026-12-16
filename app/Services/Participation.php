<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Facades\DB;

class Participation
{
    public function published(Question $question): void
    {
        $this->mentions($question);
        $ids = $question->topics()->where('is_active', true)->pluck('categories.id')->push($question->category_id);
        User::where('status', 'active')->where('role', 'student')->where('topic_alerts', true)
            ->whereKeyNot($question->user_id)
            ->whereHas('followedTopics', fn ($q) => $q->whereIn('categories.id', $ids)->where('is_active', true))
            ->eachById(fn ($user) => $this->deliver($user, 'topic', $question), 100);
    }

    public function mentions(Question|Answer $post): void
    {
        preg_match_all('/(?<![\\w@])@([1-9][0-9]{0,9})\\b/u', $post->body, $matches);
        foreach (User::whereKey(array_slice(array_unique($matches[1]), 0, 5))->whereKeyNot($post->user_id)
            ->where('status', 'active')->where('mention_alerts', true)->get() as $recipient) {
            $this->deliver($recipient, 'mention', $post);
        }
    }

    private function deliver(User $recipient, string $kind, Question|Answer $post): void
    {
        DB::transaction(function () use ($recipient, $kind, $post) {
            $keys = ['user_id' => $recipient->id, 'kind' => $kind];
            $now = now();
            $windows = DB::table('alert_windows');
            if (! $windows->insertOrIgnore([...$keys, 'sent_at' => $now]) &&
                ! $windows->where($keys)->where('sent_at', '<=', $now->copy()->subMinutes($kind === 'topic' ? 1440 : 15))->update(['sent_at' => $now])) {
                return;
            }
            $url = $post instanceof Answer ? $post->permalink() : route('questions.show', $post);
            $recipient->notify(new PlatformNotification(__('apex.'.$kind.'_notice', [], $recipient->locale), $url, $kind));
        }, 3);
    }
}
