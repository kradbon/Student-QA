@props(['case','type'])
<div class="mt-3 space-y-2 text-sm">
    @if($case->escalated_at)<strong>{{ __('apex.escalated') }}</strong>@endif
    @if($case->assigned_to)<p>{{ __('apex.assigned') }} · {{ $case->assignee?->name }}</p>@endif
    @if(!$case->escalated_at || auth()->user()->isRole('admin'))
        @if(!$case->assigned_to || $case->assigned_to === auth()->id() || auth()->user()->isRole('admin'))
            <form method="post" action="{{ route('moderator.assign',[$type,$case->id]) }}" class="flex flex-wrap items-center gap-3">@csrf
                <input type="hidden" name="case_version" value="{{ $case->case_version }}">
                @if($case->assigned_to !== auth()->id())<button name="action" value="claim" class="study-link">{{ __('apex.claim') }}</button>@endif
                @if($case->assigned_to)<button name="action" value="release" class="study-link">{{ __('apex.release') }}</button>@endif
                @unless($case->escalated_at)
                    <details class="w-full"><summary class="study-link">{{ __('apex.escalate') }}</summary>
                        <label class="mt-2 block">{{ __('messages.action_note') }}<input name="note" class="field w-full" maxlength="1000"></label>
                        <button class="btn-secondary mt-2" name="action" value="escalate">{{ __('apex.escalate') }}</button>
                    </details>
                @endunless
            </form>
        @endif
    @endif
    @if($case->moderationLogs->isNotEmpty())
        <details><summary class="study-link">{{ __('messages.moderation_history') }}</summary>
            @foreach($case->moderationLogs as $log)
                <p class="mt-2 break-words">{{ $log->created_at->diffForHumans() }} · {{ str_starts_with($log->action,'case_') ? __('apex.'.substr($log->action,5)) : $log->action }} · {{ $log->note }}</p>
            @endforeach
        </details>
    @endif
</div>
