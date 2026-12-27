<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · KemerBet</title>
    <link rel="stylesheet" href="{{ asset('css/kemerbet.css') }}?v={{ @filemtime(public_path('css/kemerbet.css')) }}">
</head>
<body class="fi-body kb-error">
    <main>
        @include('filament.brand')
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <a class="kb-btn is-primary" href="{{ url($href ?? '/admin') }}">{{ $action ?? 'Go to Home' }}</a>
    </main>
</body>
</html>
