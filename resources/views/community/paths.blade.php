@extends('layouts.app')
@section('title', __('paths.title'))
@section('content')
<div class="study-wrap">
    <header><h1>{{ __('paths.title') }}</h1><p class="mt-2">{{ __('paths.intro') }}</p></header>
    @if(auth()->user()?->isRole('moderator', 'admin'))
        <details class="study-panel" @if($errors->any()) open @endif>
            <summary>{{ __('paths.create') }}</summary>
            <p>{{ __('paths.steps') }}</p>
            @if($choices->count() >= 2)
                <form action="{{ route('paths.store') }}" method="post" class="study-form">@csrf
                    <label>{{ __('paths.name') }}<input required name="name" value="{{ old('name') }}" maxlength="120"></label>
                    @foreach(['prerequisite_id','previous_id'] as $field)
                        <label>{{ __('apex.'.$field) }}<select class="field w-full" name="{{ $field }}">
                            <option value="">—</option>
                            @foreach($catalogue as $id=>$name)<option value="{{ $id }}" @selected(old($field) == $id)>{{ $name }}</option>@endforeach
                        </select></label>
                    @endforeach
                    @for($i=0; $i<6; $i++)
                        <label>{{ __('paths.step') }} {{ $i+1 }}
                            <select name="steps[]" class="field w-full" @required($i<2)>
                                <option value="">—</option>
                                @foreach($choices as $id=>$title)<option value="{{ $id }}" @selected(old('steps.'.$i) == $id)>{{ $title }}</option>@endforeach
                            </select>
                        </label>
                    @endfor
                    <button class="study-button">{{ __('paths.create') }}</button>
                </form>
            @endif
        </details>
    @endif
    @forelse($paths as $path)
        @continue($path->steps->count() !== $path->length)
        @php($completed = $progress[$path->id] ?? 0)
        <article class="study-panel" id="path-{{ $path->id }}">
            <div class="study-row">
                <h2>{{ $path->name }} @if($path->version>1) · v{{ $path->version }} @endif</h2>
                @if(auth()->user()?->isRole('student'))<span>{{ $completed }} / {{ $path->length }}</span>@endif
            </div>
            @if($path->prerequisite)
                <p>{{ __('apex.prerequisite_id') }} · <a class="study-link" href="{{ route('paths.index',['focus'=>$path->prerequisite_id]) }}">{{ $path->prerequisite->name }}</a></p>
            @endif
            <ol>
                @foreach($path->steps as $step)
                    <li class="study-source"><a href="{{ route('questions.show', $step) }}">{{ $loop->iteration }} · {{ $step->title }}</a>
                        @if($completed >= $loop->iteration)<span class="study-solved"><x-nav-icon name="check"/>{{ __('paths.done') }}</span>@endif
                    </li>
                @endforeach
            </ol>
            @if(auth()->user()?->isRole('student'))
                <form class="study-row" action="{{ route('paths.progress', $path) }}" method="post">@csrf @method('PUT')
                    @if($completed < $path->length)
                        <button class="study-button" name="completed" value="{{ $completed+1 }}">{{ __('paths.step') }} {{ $completed+1 }} · {{ __('paths.done') }}</button>
                    @else<strong>{{ __('paths.finished') }}</strong>@endif
                    @if($completed)<button class="study-link" name="completed" value="{{ $completed-1 }}">{{ __('paths.undo') }}</button>@endif
                </form>
            @elseif(auth()->user()?->isRole('moderator', 'admin'))
                <form action="{{ route('paths.archive', $path) }}" method="post" data-confirm="{{ __('paths.archive') }}?">@csrf @method('PATCH')
                    <button class="study-link">{{ __('paths.archive') }}</button>
                </form>
            @endif
        </article>
    @empty<p>{{ __('paths.empty') }}</p>@endforelse
    {{ $paths->links() }}
</div>
@endsection
