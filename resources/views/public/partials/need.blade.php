<h2 class="section__title section__title--need">
    @include('public.partials.icon', ['name' => 'check'])
    What we need
    @if (count($need) > 0)<span class="count">{{ count($need) }}</span>@endif
</h2>
@if (count($need) === 0)
    <p class="empty">Nothing specific right now. Thank you for thinking of us!</p>
@else
    <p class="section__hint">Donations of these items help the most.</p>
    <ul class="items items--need">
        @foreach ($need as $name)
            <li>@include('public.partials.icon', ['name' => 'check'])<span>{{ $name }}</span><span class="sr-only"> (needed)</span></li>
        @endforeach
    </ul>
@endif
