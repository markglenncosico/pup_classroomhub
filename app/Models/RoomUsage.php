<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomUsage extends Model
{
    /** A section may time in this many minutes BEFORE the scheduled start. */
    public const EARLY_MINUTES = 15;

    /** If nobody times out, the system closes the session this many minutes AFTER the scheduled end. */
    public const GRACE_MINUTES = 15;

    protected $table = 'room_usages';

    protected $fillable = [
        'room_id', 'user_id', 'section', 'source', 'schedule_entry_id', 'room_request_id',
        'subject', 'scheduled', 'date', 'time_in', 'ends_at', 'time_out', 'time_out_by',
        'auto_closed', 'note', 'out_note',
    ];

    protected $casts = [
        'date' => 'date',
        'time_in' => 'datetime',
        'ends_at' => 'datetime',
        'time_out' => 'datetime',
        'auto_closed' => 'boolean',
    ];

    public function room() { return $this->belongsTo(Room::class); }

    public function user() { return $this->belongsTo(User::class); }

    public function photos() { return $this->hasMany(RoomPhoto::class)->orderBy('id'); }

    public function getIsActiveAttribute(): bool
    {
        return $this->time_out === null;
    }

    /** "2h 15m" (or the running time while the session is still open). */
    public function getDurationAttribute(): string
    {
        $mins = max(0, (int) round($this->time_in->diffInMinutes($this->time_out ?? now())));
        return $mins >= 60 ? intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm' : $mins . 'm';
    }

    /** Close this session on behalf of the system (nobody timed out). */
    public function autoClose(): void
    {
        $this->update([
            'time_out' => $this->ends_at->isFuture() ? now() : $this->ends_at,
            'auto_closed' => true,
        ]);
    }

    /** Close every open session whose slot ended more than GRACE_MINUTES ago. */
    public static function closeStale(): void
    {
        static::whereNull('time_out')
            ->where('ends_at', '<', now()->subMinutes(self::GRACE_MINUTES))
            ->get()
            ->each->autoClose();
    }
}