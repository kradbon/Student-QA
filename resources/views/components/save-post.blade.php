@props(['question', 'answer' => null, 'saved' => []])
@if(auth()->user()?->isRole('student') && in_array($question->status, ['published', 'closed'], true))
    @if(isset($saved[$answer ? 'a:'.$answer->id : 'q:'.$question->id]))
        <a class="study-link" href="{{ route('study.index') }}"><x-nav-icon name="bookmark" fill="currentColor"/>{{ __('study.saved_link') }}</a>
    @else
        <form method="post" action="{{ route('study.store', $question) }}">@csrf @method('PUT')
            @if($answer)<input type="hidden" name="answer_id" value="{{ $answer->id }}">@endif
            <button class="study-link"><x-nav-icon name="bookmark"/>{{ __('study.save') }}</button>
        </form>
    @endif
@endif
