<div class="status {{ $status['isOpen'] ? 'status--open' : 'status--closed' }}">
    @include('public.partials.icon', ['name' => $status['isOpen'] ? 'open' : 'closed', 'class' => 'status__icon'])
    <div>
        <p class="status__headline">{{ $status['headline'] }}</p>
        <p class="status__detail">{{ $status['detail'] }}</p>
        <p class="status__today">
            <span class="muted">Today:</span>
            @if ($status['todayHours'] === [])
                Closed
            @else
                {{ implode(', ', $status['todayHours']) }}
            @endif
            @if ($status['todayNote'])
                <br><span class="muted">{{ $status['todayNote'] }}</span>
            @endif
        </p>
    </div>
</div>
