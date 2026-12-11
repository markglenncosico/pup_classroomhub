@extends('layouts.app')
@section('title', 'History')
@section('content')
@php($admin = auth()->user()->isAdmin())
<h1>Time In / Out History</h1>
<p class="sub">@if($admin) Every room session, with the photos taken. @else Your section's room sessions and photos. @endif</p>

<div class="panel">
    <form class="row" method="GET" action="{{ route('history') }}">
        <div><label>From</label><input type="date" name="from" value="{{ $from }}"></div>
        <div><label>To</label><input type="date" name="to" value="{{ $to }}"></div>
        <div><label>Room</label>
            <select name="room_id"><option value="">— all —</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((string) request('room_id') === (string) $room->id)>{{ $room->name }}</option>@endforeach</select></div>
        @if($admin)
        <div><label>Section</label>
            <select name="section"><option value="">— all —</option>@foreach($sections as $s)<option @selected(request('section') === $s)>{{ $s }}</option>@endforeach</select></div>
        @endif
        <button class="btn">Filter</button>
        <a class="btn ghost" href="{{ route('history') }}">Reset</a>
    </form>
</div>

<div class="panel"><h2>Sessions</h2>
    @if($usages->isEmpty())<div class="empty">No sessions found.</div>@else
    <div class="scroll"><table>
        <tr><th>Date</th><th>Room</th>@if($admin)<th>Section</th>@endif<th>Class / purpose</th><th>Time in</th><th>Time out</th><th>Duration</th><th>Status</th><th>Photos</th></tr>
        @foreach($usages as $h)
            <tr>
                <td>{{ $h->date->format('D, M j, Y') }}</td>
                <td><b>{{ $h->room->name }}</b></td>
                @if($admin)<td>{{ $h->section }}</td>@endif
                <td>{{ $h->subject }}<br><span class="muted">{{ $h->scheduled }}@if($h->note) · {{ $h->note }}@endif @if($h->out_note) · out: {{ $h->out_note }}@endif</span></td>
                <td>{{ $h->time_in->format('g:i A') }}</td>
                <td>{{ $h->time_out ? $h->time_out->format('g:i A') : '—' }}</td>
                <td>{{ $h->duration }}</td>
                <td>
                    @if(! $h->time_out)<span class="tag Occupied">In use</span>
                    @elseif($h->auto_closed)<span class="tag Reserved" title="Nobody timed out; the system closed it at the end of the slot.">Auto timed-out</span>
                    @else<span class="tag approved">Completed</span>@endif
                </td>
                <td>
                    @foreach($h->photos as $p)
                        <a href="{{ $p->url }}" target="_blank" title="{{ $p->kind_label }}{{ $p->caption ? ': '.$p->caption : '' }}"><img class="thumb" src="{{ $p->url }}" alt="{{ $p->kind_label }}" loading="lazy"></a>
                    @endforeach
                </td>
            </tr>
        @endforeach
    </table></div>
    <div class="pager">
        @if($usages->previousPageUrl())<a class="btn ghost sm" href="{{ $usages->previousPageUrl() }}">← Newer</a>@endif
        <span class="muted">Page {{ $usages->currentPage() }} of {{ $usages->lastPage() }}</span>
        @if($usages->nextPageUrl())<a class="btn ghost sm" href="{{ $usages->nextPageUrl() }}">Older →</a>@endif
    </div>
    @endif
</div>

<div class="panel"><h2>Room situation reports</h2>
    @if($reports->isEmpty())<div class="empty">No situation photos yet.</div>@else
    <div class="photo-grid">
        @foreach($reports as $p)
            <div class="photo-card">
                <a href="{{ $p->url }}" target="_blank"><img src="{{ $p->url }}" alt="Room {{ $p->room->name }}" loading="lazy"></a>
                <div>
                    <b>Room {{ $p->room->name }}</b>
                    <div class="muted">{{ $p->user->name }} · {{ $p->created_at->format('M j, g:i A') }}</div>
                    @if($p->caption)<div>{{ $p->caption }}</div>@endif
                    @if($admin || $p->user_id === auth()->id())
                        <form method="POST" action="{{ route('photos.destroy', $p) }}" onsubmit="return confirm('Delete this photo?')" style="margin-top:8px;">@csrf @method('DELETE')
                            <button class="btn red sm">Delete</button></form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="pager">
        @if($reports->previousPageUrl())<a class="btn ghost sm" href="{{ $reports->previousPageUrl() }}">← Newer</a>@endif
        <span class="muted">Page {{ $reports->currentPage() }} of {{ $reports->lastPage() }}</span>
        @if($reports->nextPageUrl())<a class="btn ghost sm" href="{{ $reports->nextPageUrl() }}">Older →</a>@endif
    </div>
    @endif
</div>
@endsection