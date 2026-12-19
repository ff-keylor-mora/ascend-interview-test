<h2 class="section__title section__title--stop">
    @include('public.partials.icon', ['name' => 'x'])
    What we don’t need
    @if (count($dontNeed) > 0)<span class="count">{{ count($dontNeed) }}</span>@endif
</h2>
@if (count($dontNeed) === 0)
    <p class="empty">No restrictions at the moment.</p>
@else
    <p class="section__hint">Please don’t bring these items right now.</p>
    <ul class="items items--stop">
        @foreach ($dontNeed as $name)
            <li>@include('public.partials.icon', ['name' => 'x'])<span>{{ $name }}</span><span class="sr-only"> (not needed)</span></li>
        @endforeach
    </ul>
@endif
