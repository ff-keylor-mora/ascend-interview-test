<!DOCTYPE html>
<html lang="en" data-etag="{{ $etag }}" data-snapshot-url="{{ route('api.public.snapshot') }}" data-poll-seconds="{{ config('pantry.poll_seconds') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Opening hours and what {{ $info['name'] }} needs right now.">
    <meta name="theme-color" content="#166534">
    <title>{{ $info['name'] }} · What we need &amp; opening hours</title>
    @vite(['resources/css/public.css', 'resources/js/public.ts'])
</head>
<body>
    <a class="skip" href="#need">Skip to what we need</a>

    <header class="masthead">
        <div class="wrap">
            <h1>{{ $info['name'] }}</h1>
        </div>
    </header>

    {{-- Stays at the top while scrolling (only this compact bar, so small screens keep their space). --}}
    <nav aria-label="On this page" class="jumpbar">
        <div class="wrap">
            <a href="#status">Open?</a>
            <a href="#need">We need</a>
            <a href="#dont-need">We don’t need</a>
            <a href="#hours">Hours</a>
            @if ($info['address'] || $info['phone'] || $info['mapUrl'])<a href="#info">Find us</a>@endif
        </div>
    </nav>

    <main class="wrap">
        <div data-section="announcement">@include('public.partials.announcement')</div>

        <section id="status" aria-label="Open or closed" data-section="status" aria-live="polite" aria-atomic="true">
            @include('public.partials.status')
        </section>

        <section id="need" class="section" data-section="need">@include('public.partials.need')</section>

        <section id="dont-need" class="section" data-section="dont-need">@include('public.partials.dont-need')</section>

        <p class="updated" data-section="updated">@include('public.partials.updated')</p>

        <section id="hours" class="section" data-section="hours">@include('public.partials.hours')</section>

        <section id="info" class="section" data-section="info">@include('public.partials.info')</section>
    </main>

</body>
</html>
