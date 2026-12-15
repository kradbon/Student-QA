@props(['question', 'saved' => []])
<article class="study-post">
    <div class="study-meta">
        <a href="{{ route('questions.index', ['category'=>$question->category_id]) }}">{{ $question->category->name }}</a>
        @if($question->accepted_answer_id)<span class="study-solved"><x-nav-icon name="check"/>{{ __('messages.accepted_answer') }}</span>@endif
        @if($question->status === 'closed')<span>{{ __('messages.status_closed') }}</span>@endif
        <time datetime="{{ $question->created_at->toIso8601String() }}">{{ $question->created_at->diffForHumans() }}</time>
    </div>
    <h2><a href="{{ route('questions.show', $question) }}">{{ $question->title }}</a></h2>
    <p>{{ Str::limit($question->body, 220) }}</p>
    <div class="study-row">
        <div class="study-meta">
            <a href="{{ route('questions.index', ['author'=>$question->user_id]) }}">{{ $question->author->name }}</a>
            <span>{{ (int) $question->votes_sum_value }} {{ __('messages.score') }}</span>
            <span>{{ $question->answers_count }} {{ __('messages.answers') }}</span>
            <span>{{ $question->views }} {{ __('messages.views') }}</span>
        </div>
        <x-save-post :question="$question" :saved="$saved"/>
    </div>
</article>
