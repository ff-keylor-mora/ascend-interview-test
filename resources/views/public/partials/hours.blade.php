<h2 class="section__title">
    @include('public.partials.icon', ['name' => 'calendar'])
    Opening hours
</h2>
<table class="hours">
    <caption class="sr-only">Opening hours for the next 7 days</caption>
    <thead class="sr-only">
        <tr><th scope="col">Day</th><th scope="col">Hours</th></tr>
    </thead>
    <tbody>
        @foreach ($week as $day)
            <tr @class(['hours__today' => $day['isToday']])>
                <th scope="row">
                    {{ $day['dayName'] }}
                    <span class="hours__date">{{ $day['label'] }}</span>
                </th>
                <td>
                    @if ($day['hours'] === [])
                        <span class="hours__closed">Closed</span>
                    @else
                        @foreach ($day['hours'] as $hours)
                            <span class="hours__range">{{ $hours }}</span>
                        @endforeach
                    @endif
                    @foreach (array_filter([$day['note'], ...$day['shiftNotes']]) as $note)
                        <span class="hours__note">{{ $note }}</span>
                    @endforeach
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
