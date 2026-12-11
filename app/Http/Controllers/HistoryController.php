<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\RoomUsage;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    /** Time in/out history (+ standalone situation photos). Sections see their own; admins see everything. */
    public function index(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || $u->section, 403);
        RoomUsage::closeStale();

        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query($key)) ? $r->query($key) : null;
        $from = $date('from');
        $to = $date('to');

        $usages = RoomUsage::with(['room', 'photos', 'user'])
            ->when(! $u->isAdmin(), fn ($q) => $q->where('section', $u->section))
            ->when($u->isAdmin() && $r->filled('section'), fn ($q) => $q->where('section', $r->query('section')))
            ->when($r->filled('room_id'), fn ($q) => $q->where('room_id', (int) $r->query('room_id')))
            ->when($from, fn ($q) => $q->where('date', '>=', $from))
            ->when($to, fn ($q) => $q->where('date', '<=', $to))
            ->latest('time_in')
            ->paginate(20, ['*'], 'page')
            ->withQueryString();

        $reports = RoomPhoto::with(['room', 'user'])
            ->whereNull('room_usage_id')
            ->when(! $u->isAdmin(), fn ($q) => $q->where('user_id', $u->id))
            ->when($r->filled('room_id'), fn ($q) => $q->where('room_id', (int) $r->query('room_id')))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(12, ['*'], 'rpage')
            ->withQueryString();

        return view('history', [
            'usages' => $usages,
            'reports' => $reports,
            'rooms' => Room::orderBy('name')->get(),
            'sections' => $u->isAdmin() ? RoomUsage::distinct()->orderBy('section')->pluck('section') : collect(),
            'from' => $from, 'to' => $to,
        ]);
    }
}