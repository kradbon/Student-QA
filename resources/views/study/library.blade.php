@extends('layouts.app')
@section('title', __('study.library'))
@section('content')
<div class="study-wrap">
    <header class="study-row">
        <div><h1>{{ __('study.library') }}</h1><p>{{ __('apex.private') }}</p></div>
        <a class="study-button" href="{{ route('study.review') }}"><x-nav-icon name="content"/>{{ __('study.review') }} · {{ $due }}</a>
    </header>
    <nav class="study-tabs" aria-label="{{ __('study.folder') }}">
        <a href="{{ route('study.index') }}" @if($folder === null) aria-current="page" @endif>{{ __('study.all') }}</a>
        @foreach($folders as $name)
            <a href="{{ route('study.index', ['folder' => $name]) }}" @if($folder === $name) aria-current="page" @endif>{{ $name }}</a>
        @endforeach
    </nav>
    @if($folder!==null)
        <form class="study-panel study-form" action="{{ route('study.folder') }}" method="post">@csrf @method('PATCH')
            <input type="hidden" name="folder" value="{{ $folder }}">
            <label>{{ __('apex.rename') }}<input name="name" maxlength="64" value="{{ $folder }}"></label>
            <button class="study-button">{{ __('messages.save_changes') }}</button>
        </form>
    @endif
    <datalist id="folders">@foreach($folders as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
    @forelse($items as $item)
        @php($retry = (int) old('editing') === $item->id)
        <article class="study-panel">
            <div class="study-row study-meta">
                <span>{{ $item->question->category->name }} @if($item->folder) · {{ $item->folder }} @endif</span>
                @if($item->due_at)<span>{{ $item->due_at->isPast() ? __('study.due') : __('study.next').' · '.$item->due_at->format('Y-m-d H:i T') }} · {{ __('study.reviews') }} {{ $item->reviews }}</span>@endif
            </div>
            <h2><a href="{{ $item->sourceUrl() }}">{{ $item->question->title }}</a></h2>
            <p>{{ Str::limit($item->answer?->body ?? $item->question->body, 220) }}</p>
            @if($item->note)<blockquote>{{ $item->note }}</blockquote>@endif
            <details @if($retry) open @endif>
                <summary>{{ __('study.edit') }}</summary>
                <form method="post" class="study-form" action="{{ route('study.update', $item) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="editing" value="{{ $item->id }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label>{{ __('study.folder') }}<input list="folders" name="folder" maxlength="64" value="{{ $retry ? old('folder') : $item->folder }}"></label>
                        <label>{{ __('study.position') }}<input type="number" name="position" min="0" max="9999" required value="{{ $retry ? old('position') : $item->position }}"></label>
                    </div>
                    <label>{{ __('study.note') }}<textarea name="note" rows="2" maxlength="4000">{{ $retry ? old('note') : $item->note }}</textarea></label>
                    <p>{{ __('study.rules') }}</p>
                    <label>{{ __('study.prompt') }}<input name="prompt" maxlength="255" placeholder="{{ $item->question->title }}" value="{{ $retry ? old('prompt') : $item->prompt }}"></label>
                    <label>{{ __('apex.hint') }}<input name="hint" maxlength="500" value="{{ $retry ? old('hint') : $item->hint }}"></label>
                    @if(auth()->user()->public_profile)
                        <label><input type="checkbox" name="share_card" value="1" @checked($item->share_card)> {{ __('apex.share') }}</label>
                    @endif
                    <label>{{ __('study.solution') }}<textarea name="solution" rows="3" maxlength="4000">{{ $retry ? old('solution') : $item->solution }}</textarea></label>
                    <button class="study-button">{{ __('messages.save_changes') }}</button>
                </form>
                <form method="post" action="{{ route('study.destroy', $item) }}" data-confirm="{{ __('messages.confirm_delete') }}">@csrf @method('DELETE')
                    <button class="study-link">{{ __('study.remove') }}</button>
                </form>
            </details>
        </article>
    @empty
        <div class="study-panel"><p>{{ __('study.empty') }}</p><a class="study-link" href="{{ route('questions.index') }}">{{ __('messages.questions') }} <x-nav-icon name="arrow"/></a></div>
    @endforelse
    {{ $items->links() }}
    <a class="study-link" href="{{ route('study.export') }}">{{ __('study.export') }}</a>
</div>
@if($retained->count() || $retained->currentPage()>1)
    <section class="study-wrap mt-6"><h2>{{ __('apex.retained') }}</h2>
        @foreach($retained as $note)
            <article class="study-panel"><p>{{ $note->note }}</p>
                <form method="post" action="{{ route('study.forget',$note->id) }}" data-confirm="{{ __('messages.confirm_delete') }}">@csrf @method('DELETE')
                    <button class="study-link">{{ __('messages.delete') }}</button>
                </form>
            </article>
        @endforeach
        {{ $retained->links() }}
    </section>
@endif
@endsection
