@extends('layouts.app')
@section('title', 'Time in / out')
@section('content')
@php($u = auth()->user())
<h1>Time In / Time Out</h1>
<p class="sub">Record when your section enters and leaves a room, and attach a photo of how the classroom looks.</p>

@if($u->section)
    @if($active)
        <div class="panel">
            <h2>You are timed in <span class="tag Occupied">In use</span></h2>
            <p><b>Room {{ $active->room->name }}</b> · {{ $active->subject }}</p>
            <p class="muted">Timed in at {{ $active->time_in->format('g:i A') }} · scheduled {{ $active->scheduled }} · running
                <b id="elapsed" data-start="{{ $active->time_in->toIso8601String() }}">{{ $active->duration }}</b></p>

            @if($active->photos->isNotEmpty())
                <div style="margin:12px 0;">
                    @foreach($active->photos as $p)
                        <a href="{{ $p->url }}" target="_blank" title="{{ $p->kind_label }}"><img class="thumb" src="{{ $p->url }}" alt="{{ $p->kind_label }}" loading="lazy"></a>
                    @endforeach
                </div>
            @endif

            <form class="row" method="POST" action="{{ route('usage.out', $active) }}" enctype="multipart/form-data" style="margin-top:14px;">
                @csrf
                <div><label>Photo of the room when leaving (optional)</label><input type="file" name="photo" accept="image/*"></div>
                <div><label>Note (optional)</label><input name="note" maxlength="200" placeholder="e.g. chairs arranged, lights off"></div>
                <button class="btn red">Time out</button>
            </form>
        </div>

        <div class="panel">
            <h2>Add another photo to this session</h2>
            <form class="row" method="POST" action="{{ route('photos.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="room_usage_id" value="{{ $active->id }}">
                <div><label>Photo</label><input type="file" name="photo" accept="image/*" required></div>
                <div><label>Caption</label><input name="caption" maxlength="200" placeholder="e.g. broken chair, projector not working"></div>
                <button class="btn ghost">Upload photo</button>
            </form>
        </div>
    @else
        <div class="panel">
            <h2>Time in</h2>
            @if($slots->isEmpty())
                <div class="empty">No class or approved booking is open for time-in right now.<br>
                    You can time in from {{ $early }} minutes before the scheduled start until the scheduled end.</div>
            @else
                <form class="row" method="POST" action="{{ route('usage.in') }}" enctype="multipart/form-data">
                    @csrf
                    <div><label>Class / booking</label>
                        <select name="slot" required style="min-width:280px;">
                            @foreach($slots as $s)
                                <option value="{{ $s->key }}">Room {{ $s->room_name }} · {{ $s->subject }} · {{ $s->label }}</option>
                            @endforeach
                        </select></div>
                    <div><label>Photo of the room {{ $requirePhoto ? '' : '(optional)' }}</label><input type="file" name="photo" accept="image/*" @required($requirePhoto)></div>
                    <div><label>Note (optional)</label><input name="note" maxlength="200" placeholder="e.g. room is clean"></div>
                    <button class="btn green">Time in</button>
                </form>
            @endif
        </div>
    @endif
@endif

<div class="panel">
    <h2>Report a room situation</h2>
    <p class="muted" style="margin-bottom:12px;">Photo of any room (messy, damaged, equipment problem, etc.). Administrators can see it in History.</p>
    <form class="row" method="POST" action="{{ route('photos.store') }}" enctype="multipart/form-data">
        @csrf
        <div><label>Room</label>
            <select name="room_id" required>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id', $active->room_id ?? null) == $room->id)>{{ $room->name }}</option>@endforeach</select></div>
        <div><label>Photo</label><input type="file" name="photo" accept="image/*" required></div>
        <div><label>Caption</label><input name="caption" maxlength="200" placeholder="What is the situation?"></div>
        <button class="btn">Upload report</button>
    </form>
</div>

@if($u->isAdmin())
    <div class="panel"><h2>Rooms in use right now</h2>
        @if($allActive->isEmpty())<div class="empty" style="padding:10px;">No open sessions.</div>@else
        <div class="scroll"><table>
            <tr><th>Room</th><th>Section</th><th>Class</th><th>Timed in</th><th>Running</th><th></th></tr>
            @foreach($allActive as $a)
                <tr>
                    <td><b>{{ $a->room->name }}</b></td><td>{{ $a->section }}</td><td>{{ $a->subject }}</td>
                    <td>{{ $a->time_in->format('g:i A') }}</td><td>{{ $a->duration }}</td>
                    <td><form method="POST" action="{{ route('usage.out', $a) }}" class="inline" onsubmit="return confirm('Force time out for {{ $a->section }}?')">@csrf
                        <button class="btn ghost sm">Force time out</button></form></td>
                </tr>
            @endforeach
        </table></div>@endif
    </div>
@endif

@if($u->section)
    <div class="panel"><h2>My recent sessions</h2>
        @if($recent->isEmpty())<div class="empty" style="padding:10px;">No sessions yet.</div>@else
        <div class="scroll"><table>
            <tr><th>Date</th><th>Room</th><th>Class</th><th>In</th><th>Out</th><th>Duration</th><th>Photos</th></tr>
            @foreach($recent as $h)
                <tr>
                    <td>{{ $h->date->format('D, M j') }}</td><td>{{ $h->room->name }}</td><td>{{ $h->subject }}</td>
                    <td>{{ $h->time_in->format('g:i A') }}</td>
                    <td>{{ $h->time_out ? $h->time_out->format('g:i A') : '—' }}@if($h->auto_closed) <span class="muted">(auto)</span>@endif</td>
                    <td>{{ $h->duration }}</td>
                    <td>@foreach($h->photos as $p)<a href="{{ $p->url }}" target="_blank"><img class="thumb" src="{{ $p->url }}" alt="" loading="lazy"></a>@endforeach</td>
                </tr>
            @endforeach
        </table></div>@endif
        <p style="margin-top:12px;"><a class="btn ghost sm" href="{{ route('history') }}">Full history →</a></p>
    </div>
@endif

<script>
(function () {
    var el = document.getElementById('elapsed');
    if (!el) return;
    var start = new Date(el.dataset.start);
    function tick() {
        var m = Math.max(0, Math.floor((Date.now() - start) / 60000));
        el.textContent = (m >= 60 ? Math.floor(m / 60) + 'h ' : '') + (m % 60) + 'm';
    }
    tick();
    setInterval(tick, 30000);
})();
</script>
@endsection