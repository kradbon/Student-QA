<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PlatformNotification extends Notification
{
    use Queueable;

    public const OPTIONAL = ['vote', 'answer', 'accepted_answer'];

    public function __construct(
        public string $message,
        public string $url,
        public string $kind,
    ) {}

    public static function destination(array $data): string
    {
        $path = parse_url((string) ($data['url'] ?? ''), PHP_URL_PATH);
        if (! is_string($path) || ! preg_match('~^/(?:questions/[0-9]+|notifications|profile|moderator/queue)$~D', $path)) {
            return route('notifications.index');
        }
        $fragment = parse_url($data['url'], PHP_URL_FRAGMENT);

        if (is_string($fragment) && preg_match('/^answer-([0-9]+)$/D', $fragment, $match)) {
            return url($path).'?answer='.$match[1].'#'.$fragment;
        }

        return url($path);
    }

    public function via(object $notifiable): array
    {
        if ($notifiable->status === 'closed') {
            return [];
        }

        return in_array($this->kind, self::OPTIONAL, true) && in_array($this->kind, $notifiable->muted_events ?? [], true)
            ? [] : ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = str_starts_with($this->message, 'messages.')
            ? __($this->message, [], $notifiable->locale) : $this->message;

        return ['message' => $message, 'url' => $this->url, 'kind' => $this->kind];
    }
}
