@if ($info['address'] || $info['phone'] || $info['mapUrl'])
    <h2 class="section__title">
        @include('public.partials.icon', ['name' => 'pin'])
        Find us
    </h2>
    <ul class="contact">
        @if ($info['address'])
            <li>
                @include('public.partials.icon', ['name' => 'pin'])
                <span>
                    {!! nl2br(e($info['address'])) !!}
                    @if ($info['mapUrl'])
                        <br><a href="{{ $info['mapUrl'] }}" rel="noopener noreferrer" target="_blank">Open in maps<span class="sr-only"> (opens a new tab)</span></a>
                    @endif
                </span>
            </li>
        @elseif ($info['mapUrl'])
            <li>
                @include('public.partials.icon', ['name' => 'pin'])
                <a href="{{ $info['mapUrl'] }}" rel="noopener noreferrer" target="_blank">Open in maps<span class="sr-only"> (opens a new tab)</span></a>
            </li>
        @endif
        @if ($info['phone'])
            <li>
                @include('public.partials.icon', ['name' => 'phone'])
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $info['phone']) }}">{{ $info['phone'] }}</a>
            </li>
        @endif
    </ul>
@endif
