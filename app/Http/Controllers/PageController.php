<?php

namespace App\Http\Controllers;

use App\Models\Cancellation;
use App\Models\RoomRequest;
use App\Models\ScheduleEntry;
use App\Support\Availability;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PageController extends Controller
{
    /** Availability checker + direct borrowing. Pick Day + Start + End. */
    public function availability(Request $r)
    {
        $now = now();
        $day = (int) $r->query('day', $now->dayOfWeekIso === 7 ? 1 : $now->dayOfWeekIso);
        $day = isset(Availability::DAYS[$day]) ? $day : 1;

        $time = fn (string $key, int $fallback) => preg_match('/^\d{1,2}:\d{2}$/', (string) $r->query($key))
            ? Availability::toMin($r->query($key)) : $fallback;
        $defStart = max(420, min(1170, $now->hour * 60 + intdiv($now->minute, 30) * 30));
        $startMin = $time('start', $defStart);
        $endMin = $time('end', $startMin + 60);

        $date = Availability::nextDate($day);
        $error = $endMin <= $startMin ? 'End time must be later than start time.' : null;
        $rooms = $error ? collect() : Availability::check($date, $startMin, $endMin);

        $cancelledToday = ScheduleEntry::with(['room', 'cancellations' => fn ($q) => $q->where('date', $date->toDateString())])
            ->where('day', $day)
            ->whereHas('cancellations', fn ($q) => $q->where('date', $date->toDateString()))
            ->orderBy('start_min')->get();

        $u = $r->user();

        // The logged-in section's own assigned rooms
        $mySchedule = $u->section !== null
            ? ScheduleEntry::with('room')->where('section', $u->section)->orderBy('day')->orderBy('start_min')->get()->groupBy('day')
            : collect();
        $myToday = $u->section !== null
            ? ScheduleEntry::with(['room', 'cancellations' => fn ($q) => $q->where('date', now()->toDateString())])
                ->where('section', $u->section)->where('day', now()->dayOfWeekIso)->orderBy('start_min')->get()
            : collect();
        $myApproved = $u->section !== null
            ? RoomRequest::with('room')->where('section', $u->section)->where('status', 'approved')
                ->whereDate('date', '>=', now()->toDateString())->orderBy('date')->orderBy('start_min')->limit(10)->get()
            : collect();

        // My borrow requests (all statuses, newest first) — used by blade section "My borrow requests"
        $mine = $u->section !== null
            ? RoomRequest::with('room')->where('section', $u->section)
                ->orderByDesc('date')->orderBy('start_min')->get()
            : collect();

        return view('availability', [
            'day' => $day,
            'date' => $date,
            // Blade uses $start/$end in <input type="time"> and passes them to Availability::toMin(),
            // so they must be "13:30" strings, NOT minutes (810).
            'start' => Availability::hhmm($startMin),
            'end' => Availability::hhmm($endMin),
            'rooms' => $rooms,
            'error' => $error,
            'cancelledToday' => $cancelledToday,
            'mySchedule' => $mySchedule,
            'myToday' => $myToday,
            'myApproved' => $myApproved,
            'mine' => $mine,
            'canBorrow' => $u->section !== null,
        ]);
    }

    /** A section account asks to borrow a room that is free (from the availability page). */
    public function borrowStore(Request $r)
    {
        $u = $r->user();
        abort_unless($u->section, 403, 'Only section accounts can borrow rooms.');

        $data = $r->validate([
            'room_id' => 'required|exists:rooms,id',
            'date' => 'required|date|after_or_equal:today',
            'start' => 'required|date_format:H:i',
            'end' => 'required|date_format:H:i|after:start',
            'purpose' => 'required|string|max:200',
        ]);

        $date = Carbon::parse($data['date'])->startOfDay();
        $s = Availability::toMin($data['start']);
        $e = Availability::toMin($data['end']);
        $room = Availability::check($date, $s, $e)->firstWhere('id', (int) $data['room_id']);
        $back = ['day' => $date->dayOfWeekIso, 'start' => $data['start'], 'end' => $data['end']];

        if (! $room) {
            return redirect()->route('availability', $back)->withErrors(['room_id' => 'Room not found.']);
        }

        if ($room->status !== 'Available') {
            return redirect()->route('availability', $back)->withErrors(['room_id' => "Room {$room->name} is {$room->status} at that time ({$room->note})."]);
        }

        RoomRequest::create([
            'room_id' => $room->id, 'user_id' => $u->id, 'section' => $u->section,
            'date' => $date->toDateString(), 'start_min' => $s, 'end_min' => $e, 'purpose' => $data['purpose'],
        ]);

        return redirect()->route('availability', $back)->with('ok', "Request for room {$room->name} sent. An administrator will review it.");
    }

    /** Cancel one class meeting on one date. Sections can only touch their own classes; admins can touch any. */
    public function manage(Request $r)
    {
        $u = $r->user();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('date')) ? Carbon::parse($r->query('date')) : Carbon::today();
        $d = $date->toDateString();
        $section = $u->isAdmin() ? $r->query('section') : $u->section;

        $entries = ($u->isAdmin() || $section)
            ? ScheduleEntry::with(['room', 'cancellations' => fn ($q) => $q->where('date', $d)])
                ->where('day', $date->dayOfWeekIso)
                ->when($section, fn ($q) => $q->where('section', $section))
                ->orderBy('start_min')->orderBy('section')->get()
            : collect();

        return view('manage', [
            'date' => $date, 'entries' => $entries, 'section' => $section,
            'sections' => $u->isAdmin() ? ScheduleEntry::distinct()->orderBy('section')->pluck('section') : collect(),
        ]);
    }

    public function cancel(Request $r)
    {
        $data = $r->validate(['entry_id' => 'required|exists:schedule_entries,id', 'date' => 'required|date|after_or_equal:today', 'reason' => 'nullable|string|max:150']);
        $entry = ScheduleEntry::findOrFail($data['entry_id']);
        $this->ownsOrAdmin($r, $entry);
        $date = Carbon::parse($data['date']);

        if ($date->dayOfWeekIso !== (int) $entry->day) {
            return back()->withErrors(['date' => 'That class does not meet on that date.']);
        }

        Cancellation::firstOrCreate(
            ['schedule_entry_id' => $entry->id, 'date' => $date->toDateString()],
            ['reason' => $data['reason'] ?? null, 'user_id' => $r->user()->id]
        );

        return redirect()->route('manage', ['date' => $date->toDateString(), 'section' => $r->input('section')])
            ->with('ok', "Cancelled {$entry->section} {$entry->subject_code} on {$date->format('M j')}. The room is now free.");
    }

    public function restore(Request $r)
    {
        $data = $r->validate(['entry_id' => 'required|exists:schedule_entries,id', 'date' => 'required|date']);
        $this->ownsOrAdmin($r, ScheduleEntry::findOrFail($data['entry_id']));
        Cancellation::where('schedule_entry_id', $data['entry_id'])->whereDate('date', $data['date'])->delete();

        return redirect()->route('manage', ['date' => $data['date'], 'section' => $r->input('section')])
            ->with('ok', 'Class restored to the regular schedule.');
    }

    private function ownsOrAdmin(Request $r, ScheduleEntry $entry): void
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || ($u->section !== null && $u->section === $entry->section), 403, 'You can only manage your own section’s classes.');
    }
}