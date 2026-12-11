<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\RoomRequest;
use App\Models\RoomUsage;
use App\Models\ScheduleEntry;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UsageController extends Controller
{
    /** Change to true to make a photo mandatory on every time-in. */
    private const REQUIRE_PHOTO_ON_TIME_IN = false;

    /** Allowed photo types and max size (KB). */
    private const PHOTO_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    /** Time in / time out page. Sections see their own session; admins see every open session. */
    public function index(Request $r)
    {
        RoomUsage::closeStale();
        $u = $r->user();
        abort_unless($u->isAdmin() || $u->section, 403, 'This account is not linked to a section.');

        $active = $u->section
            ? RoomUsage::with(['room', 'photos'])->where('user_id', $u->id)->whereNull('time_out')->first()
            : null;

        return view('usage', [
            'active' => $active,
            'slots' => ($u->section && ! $active) ? $this->eligibleSlots($u) : collect(),
            'rooms' => Room::orderBy('name')->get(),
            'allActive' => $u->isAdmin() ? RoomUsage::with('room')->whereNull('time_out')->orderBy('time_in')->get() : collect(),
            'recent' => $u->section ? RoomUsage::with(['room', 'photos'])->where('user_id', $u->id)->latest('time_in')->limit(5)->get() : collect(),
            'requirePhoto' => self::REQUIRE_PHOTO_ON_TIME_IN,
            'early' => RoomUsage::EARLY_MINUTES,
        ]);
    }

    public function timeIn(Request $r)
    {
        $u = $r->user();
        abort_unless($u->section, 403, 'Only section accounts can time in.');
        RoomUsage::closeStale();

        $data = $r->validate([
            'slot' => 'required|string',
            'note' => 'nullable|string|max:200',
            'photo' => array_merge([self::REQUIRE_PHOTO_ON_TIME_IN ? 'required' : 'nullable'], self::PHOTO_RULES),
        ]);

        if (RoomUsage::where('user_id', $u->id)->whereNull('time_out')->exists()) {
            return back()->withErrors(['slot' => 'You are already timed in. Time out first.']);
        }

        // Re-computed on the server: the form value is only a key, never trusted on its own.
        $slot = $this->eligibleSlots($u)->firstWhere('key', $data['slot']);
        if (! $slot) {
            return back()->withErrors(['slot' => 'That class or booking is not open for time-in right now.']);
        }

        // A previous section whose slot already ended but forgot to time out must not block this one.
        RoomUsage::whereNull('time_out')->where('room_id', $slot->room_id)->where('ends_at', '<=', now())->get()->each->autoClose();

        $busy = RoomUsage::where('room_id', $slot->room_id)->whereNull('time_out')->first();
        if ($busy) {
            return back()->withErrors(['slot' => "Room {$slot->room_name} is still marked in use by {$busy->section}. Ask them to time out, or contact the admin."]);
        }

        try {
            DB::transaction(function () use ($u, $slot, $data, $r) {
                $usage = RoomUsage::create([
                    'room_id' => $slot->room_id, 'user_id' => $u->id, 'section' => $u->section,
                    'source' => $slot->source,
                    'schedule_entry_id' => $slot->schedule_entry_id, 'room_request_id' => $slot->room_request_id,
                    'subject' => $slot->subject, 'scheduled' => $slot->label,
                    'date' => now()->toDateString(), 'time_in' => now(), 'ends_at' => $slot->ends_at,
                    'note' => $data['note'] ?? null,
                ]);
                if ($r->hasFile('photo')) {
                    $this->savePhoto($r->file('photo'), $usage->room_id, $usage->id, $u->id, 'time_in', $data['note'] ?? null);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['slot' => 'Someone just timed in to that room. Please refresh.']);
        }

        return redirect()->route('usage')->with('ok', "Timed in to room {$slot->room_name} at " . now()->format('g:i A') . '.');
    }

    public function timeOut(Request $r, RoomUsage $usage)
    {
        $u = $r->user();
        $this->ownsOrAdmin($u, $usage);

        if ($usage->time_out) {
            return back()->withErrors(['usage' => 'This session is already timed out.']);
        }

        $data = $r->validate([
            'note' => 'nullable|string|max:200',
            'photo' => array_merge(['nullable'], self::PHOTO_RULES),
        ]);

        $usage->update(['time_out' => now(), 'time_out_by' => $u->id, 'out_note' => $data['note'] ?? null]);

        if ($r->hasFile('photo')) {
            $this->savePhoto($r->file('photo'), $usage->room_id, $usage->id, $u->id, 'time_out', $data['note'] ?? null);
        }

        return redirect()->route('usage')->with('ok', "Timed out of room {$usage->room->name} at " . now()->format('g:i A') . " · total {$usage->duration}.");
    }

    /** Upload a classroom-situation photo: for the open session, or a standalone report for any room. */
    public function photoStore(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || $u->section, 403);

        $data = $r->validate([
            'photo' => array_merge(['required'], self::PHOTO_RULES),
            'room_id' => 'required_without:room_usage_id|nullable|exists:rooms,id',
            'room_usage_id' => 'nullable|exists:room_usages,id',
            'caption' => 'nullable|string|max:200',
        ]);

        $roomId = (int) ($data['room_id'] ?? 0);
        $usageId = null;
        if (! empty($data['room_usage_id'])) {
            $usage = RoomUsage::findOrFail($data['room_usage_id']);
            $this->ownsOrAdmin($u, $usage);
            $usageId = $usage->id;
            $roomId = $usage->room_id;
        }

        $this->savePhoto($r->file('photo'), $roomId, $usageId, $u->id, 'report', $data['caption'] ?? null);

        return back()->with('ok', 'Photo uploaded.');
    }

    public function photoDestroy(Request $r, RoomPhoto $photo)
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || $photo->user_id === $u->id, 403, 'You can only delete your own photos.');

        Storage::disk('public')->delete($photo->path);
        $photo->delete();

        return back()->with('ok', 'Photo deleted.');
    }

    /**
     * What this section may time in to RIGHT NOW: today's uncancelled classes and today's approved
     * bookings, from EARLY_MINUTES before the start until the scheduled end.
     */
    private function eligibleSlots(User $u): Collection
    {
        if (! $u->section) {
            return collect();
        }

        $now = now();
        $d = $now->toDateString();
        $min = $now->hour * 60 + $now->minute;
        $early = RoomUsage::EARLY_MINUTES;
        $midnight = $now->copy()->startOfDay();

        $classes = ScheduleEntry::with(['room', 'cancellations' => fn ($q) => $q->where('date', $d)])
            ->where('section', $u->section)->where('day', $now->dayOfWeekIso)
            ->where('start_min', '<=', $min + $early)->where('end_min', '>', $min)
            ->get()
            ->filter(fn ($e) => $e->cancellations->isEmpty())
            ->map(fn ($e) => (object) [
                'key' => 'class:' . $e->id, 'source' => 'class',
                'room_id' => $e->room_id, 'room_name' => $e->room->name,
                'subject' => $e->subject_code, 'label' => $e->time,
                'ends_at' => $midnight->copy()->addMinutes($e->end_min),
                'schedule_entry_id' => $e->id, 'room_request_id' => null,
            ]);

        $borrowed = RoomRequest::with('room')
            ->where('status', 'approved')->where('section', $u->section)->whereDate('date', $d)
            ->where('start_min', '<=', $min + $early)->where('end_min', '>', $min)
            ->get()
            ->map(fn ($q) => (object) [
                'key' => 'borrow:' . $q->id, 'source' => 'borrowed',
                'room_id' => $q->room_id, 'room_name' => $q->room->name,
                'subject' => 'Borrowed: ' . $q->purpose, 'label' => $q->time,
                'ends_at' => $midnight->copy()->addMinutes($q->end_min),
                'schedule_entry_id' => null, 'room_request_id' => $q->id,
            ]);

        return $classes->concat($borrowed)->values();
    }

    private function savePhoto(UploadedFile $file, int $roomId, ?int $usageId, int $userId, string $kind, ?string $caption): RoomPhoto
    {
        return RoomPhoto::create([
            'room_id' => $roomId, 'room_usage_id' => $usageId, 'user_id' => $userId,
            'kind' => $kind, 'caption' => $caption,
            'path' => $file->store('room-photos/' . now()->format('Y-m'), 'public'),
        ]);
    }

    private function ownsOrAdmin(User $u, RoomUsage $usage): void
    {
        abort_unless($u->isAdmin() || $usage->user_id === $u->id, 403, 'You can only manage your own time in/out.');
    }
}