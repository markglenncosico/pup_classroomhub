@extends('layouts.app')
@section('title', 'Room availability')
@section('content')
<div class="responsive-page">
<h1>Room Availability</h1>
<p class="sub">Pick a day and time. Rooms follow the weekly semester schedule; cancelled classes free their room for that date.</p>

    @if(auth()->user()->section)
<div class="panel">
    <h2>My assigned rooms · {{ auth()->user()->section }}</h2>
    @if($mySchedule->isEmpty())
        <div class="flash err" style="margin:0;">No room is assigned to {{ auth()->user()->section }} yet. Ask the administrator to check that your section name matches the schedule.</div>
    @else
        <p style="margin-bottom:8px;"><b>Today · {{ now()->format('l, M j') }}</b></p>
        @if($myToday->isEmpty())
            <div class="empty" style="padding:10px;">No classes today.</div>
        @else
            <div class="scroll"><table>
                <tr><th>Time</th><th>Subject</th><th>Room</th><th>Status</th></tr>
                @foreach($myToday as $e)
                    <tr>
                        <td>{{ $e->time }}</td><td>{{ $e->subject_code }}</td><td><b>{{ $e->room->name }}</b></td>
                        <td>@if($e->cancellations->isNotEmpty())<span class="tag cancelled">Cancelled</span>@else<span class="tag approved">Regular</span>@endif</td>
                    </tr>
                @endforeach
            </table></div>
        @endif

        <p style="margin:16px 0 8px;"><b>Weekly schedule</b></p>
        <div class="scroll"><table>
            <tr><th>Day</th><th>Time</th><th>Subject</th><th>Room</th></tr>
            @foreach($mySchedule as $day => $entries)
                @foreach($entries as $e)
                    <tr>
                        <td>{{ \App\Support\Availability::DAYS[$day] ?? $day }}</td><td>{{ $e->time }}</td>
                        <td>{{ $e->subject_code }}</td><td><b>{{ $e->room->name }}</b></td>
                    </tr>
                @endforeach
            @endforeach
        </table></div>
    @endif

    @if($myApproved->isNotEmpty())
        <p style="margin:16px 0 8px;"><b>Approved borrowed rooms</b></p>
        <div class="scroll"><table>
            <tr><th>Date</th><th>Time</th><th>Room</th><th>Purpose</th></tr>
            @foreach($myApproved as $q)
                <tr><td>{{ $q->date->format('D, M j') }}</td><td>{{ $q->time }}</td><td><b>{{ $q->room->name }}</b></td><td>{{ $q->purpose }}</td></tr>
            @endforeach
        </table></div>
    @endif
</div>
@endif
<div class="panel">
    <form class="row" method="GET" action="{{ route('availability') }}">
        <div><label>Day</label>
            <select name="day">@foreach(\App\Support\Availability::DAYS as $n => $name)<option value="{{ $n }}" @selected($day == $n)>{{ $name }}</option>@endforeach</select></div>
        <div><label>Start time</label><input type="time" name="start" value="{{ $start }}" required></div>
        <div><label>End time</label><input type="time" name="end" value="{{ $end }}" required></div>
        <button class="btn">Check rooms</button>
    </form>
</div>

@if($error)
    <div class="flash err">{{ $error }}</div>
@else
    <p style="margin-bottom:12px;"><b>{{ $date->format('l, F j, Y') }}</b>
        <span class="muted">· {{ \App\Support\Availability::fmt(\App\Support\Availability::toMin($start)) }} – {{ \App\Support\Availability::fmt(\App\Support\Availability::toMin($end)) }}</span>
        @if($canBorrow)<span class="muted"> · Borrowing as <b>{{ auth()->user()->section }}</b></span>@endif</p>
    <div class="chips">
        @foreach(['Available','Occupied','Reserved'] as $s)
            <span class="tag {{ $s }}">{{ $rooms->where('status',$s)->count() }} {{ $s }}</span>
        @endforeach
        <span class="tag cancelled">{{ $cancelledToday->count() }} cancelled class{{ $cancelledToday->count() === 1 ? '' : 'es' }} today</span>
    </div>
    <div class="grid">
        @foreach($rooms as $room)
            <div class="room {{ $room->status }}">
                <b>{{ $room->name }}</b>
                <span class="tag {{ $room->status }}" style="margin-top:6px;">{{ $room->status }}</span>
                @foreach($room->lines as $line)<small>{{ $line }}</small>@endforeach
                @foreach($room->cancelled as $line)<small class="cx">✕ Cancelled: {{ $line }}</small>@endforeach

                @if($room->status === 'Available' && $canBorrow)
                    <details class="borrow">
                        <summary class="btn ghost sm">Borrow this room</summary>
                        <form method="POST" action="{{ route('borrow.store') }}">@csrf
                            <input type="hidden" name="room_id" value="{{ $room->id }}">
                            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                            <input type="hidden" name="start" value="{{ $start }}">
                            <input type="hidden" name="end" value="{{ $end }}">
                            <input name="purpose" placeholder="Purpose (e.g. make-up class)" required>
                            <button class="btn sm">Send request</button>
                        </form>
                    </details>
                @endif
            </div>
        @endforeach
    </div>

    <div class="panel" style="margin-top:22px;"><h2>Cancelled classes on {{ $date->format('l, M j') }}</h2>
        @if($cancelledToday->isEmpty())<div class="empty" style="padding:10px;">No cancelled classes.</div>@else
        <div class="scroll"><table>
            <tr><th>Time</th><th>Section</th><th>Subject</th><th>Room</th><th>Reason</th></tr>
            @foreach($cancelledToday as $e)
                <tr><td>{{ $e->time }}</td><td>{{ $e->section }}</td><td>{{ $e->subject_code }}</td><td>{{ $e->room->name }}</td><td class="muted">{{ $e->cancellations->first()->reason ?: '—' }}</td></tr>
            @endforeach
        </table></div>@endif
    </div>
@endif

@if($canBorrow)
<div class="panel"><h2>My borrow requests</h2>
    @if($mine->isEmpty())<div class="empty" style="padding:10px;">No requests yet.</div>@else
    <div class="scroll"><table>
        <tr><th>Date</th><th>Time</th><th>Room</th><th>Purpose</th><th>Status</th></tr>
        @foreach($mine as $q)
            <tr><td>{{ $q->date->format('D, M j') }}</td><td>{{ $q->time }}</td><td>{{ $q->room->name }}</td><td>{{ $q->purpose }}</td><td><span class="tag {{ $q->status }}">{{ ucfirst($q->status) }}</span></td></tr>
        @endforeach
    </table></div>@endif
</div>
@endif
</div>
@endsection