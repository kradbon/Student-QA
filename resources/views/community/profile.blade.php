@extends('layouts.app')
@section('title', $member->name)
@section('content')
<div class="study-wrap">
    <header class="study-panel">
        <div class="study-row"><h1>{{ $member->name }}</h1><x-reputation-badge :points="$member->reputation"/></div>
        @if($member->mention_alerts)<p>{{ __('apex.mention') }} <code>{{ '@'.$member->id }}</code></p>@endif
        <p>{{ __('messages.accepted_answer') }} · {{ $accepted }} @if($accepted) · {{ __('apex.mentor') }} @endif</p>
    </header>
    @if($cards->isNotEmpty())
        <section class="study-panel"><h2>{{ __('apex.shared') }}</h2>
            @foreach($cards as $card)<details><summary>{{ $card->prompt }}</summary><p>{{ $card->solution }}</p></details>@endforeach
        </section>
    @endif
    <h2>{{ __('messages.questions') }}</h2>
    @foreach($posts as $post)<a class="study-source" href="{{ route('questions.show',$post) }}">{{ $post->title }}</a>@endforeach
    {{ $posts->links() }}
</div>
@endsection
