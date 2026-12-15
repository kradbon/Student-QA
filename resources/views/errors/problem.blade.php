<!doctype html>
<html lang="{{ app()->getLocale() === 'tj' ? 'tg' : app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · Student Q&amp;A</title>
    <style>
        :root { color-scheme: light dark; font: 100%/1.6 system-ui, sans-serif; }
        main { margin: 16vh auto; max-width: 36rem; padding: 1.5rem; border-top: 4px solid #f97316; }
        h1 { font-size: 1.5rem; line-height: 1.35; }
        a { color: inherit; display: inline-block; padding: .75rem 1rem .75rem 0; }
    </style>
</head>
<body>
    <main>
        <strong>Student Q&amp;A · {{ $code }}</strong>
        <h1>{{ __('errors.'.$code) }}</h1>
        <a href="{{ url('/') }}">{{ __('messages.landing_home') }}</a>
        <a href="{{ url('/questions') }}">{{ __('messages.questions') }}</a>
    </main>
</body>
</html>
