@if ($announcement)
    <div class="announcement">
        @include('public.partials.icon', ['name' => 'megaphone'])
        <p><strong>Announcement:</strong> {{ $announcement }}</p>
    </div>
@endif
