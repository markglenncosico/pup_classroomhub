<?php

namespace App\Support;

use App\Models\Room;
use App\Models\RoomRequest;
use App\Models\ScheduleEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Availability
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    /** "13:30" -> 810 */
    public static function toMin(string $time): int
    {
        [$h, $m] = array_pad(array_map('intval', explode(':', $time)), 2, 0);
        return $h * 60 + $m;
    }

    /** 810 -> "1:30 PM" */
    public static function fmt(int $min): string
    {
        return Carbon::today()->addMinutes($min)->format('g:i A');
    }

    /** 810 -> "13:30" (for <input type="time">) */
    public static function hhmm(int $min): string
    {
        return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
    }

    /** Next calendar date (today included) that falls on ISO weekday $day (1=Mon). */
    public static function nextDate(int $day): Carbon
    {
        $today = Carbon::today();
        return $today->copy()->addDays(($day - $today->dayOfWeekIso + 7) % 7);
    }

    /**
     * Status of every room for a date and [start, end) window. Returns plain objects:
     * id, name, status, lines (what is happening / why), cancelled (cancelled classes in the window), note.
     *   Occupied  = a regular class meets then (and was not cancelled that date)
     *   Reserved  = an approved borrowing request, or the room is restricted
     *   Available = none of the above (cancelled classes are listed under it)
     */
    public static function check(Carbon $date, int $start, int $end): Collection
    {
        $d = $date->toDateString();

        $meetings = ScheduleEntry::with(['cancellations' => fn ($q) => $q->where('date', $d)])
            ->where('day', $date->dayOfWeekIso)
            ->where('start_min', '<', $end)->where('end_min', '>', $start)
            ->orderBy('start_min')->get();
        $classes = $meetings->filter(fn ($e) => $e->cancellations->isEmpty())->groupBy('room_id');
        $cancelled = $meetings->filter(fn ($e) => $e->cancellations->isNotEmpty())->groupBy('room_id');

        $borrowed = RoomRequest::where('status', 'approved')->whereDate('date', $d)
            ->where('start_min', '<', $end)->where('end_min', '>', $start)
            ->get()->groupBy('room_id');

        return Room::orderBy('name')->get()->map(function (Room $r) use ($classes, $cancelled, $borrowed) {
            if ($classes->has($r->id)) {
                $status = 'Occupied';
                $lines = $classes[$r->id]->map(fn ($e) => "{$e->section} · {$e->subject_code} · {$e->time}")->values()->all();
            } elseif ($borrowed->has($r->id)) {
                $status = 'Reserved';
                $lines = $borrowed[$r->id]->map(fn ($q) => "Borrowed by {$q->section} · {$q->time}")->values()->all();
            } elseif ($r->restricted) {
                $status = 'Reserved';
                $lines = [$r->restriction_note ?: 'Restricted'];
            } else {
                $status = 'Available';
                $lines = ['No scheduled class'];
            }

            $cx = $cancelled->get($r->id, collect())->map(function ($e) {
                $why = $e->cancellations->first()->reason;
                return "{$e->section} · {$e->subject_code} · {$e->time}" . ($why ? " ({$why})" : '');
            })->values()->all();

            return (object) [
                'id' => $r->id, 'name' => $r->name, 'status' => $status,
                'lines' => $lines, 'cancelled' => $cx, 'note' => implode('; ', $lines),
            ];
        });
    }
}