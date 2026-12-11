<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomPhoto extends Model
{
    protected $fillable = ['room_id', 'room_usage_id', 'user_id', 'kind', 'path', 'caption'];

    public function room() { return $this->belongsTo(Room::class); }

    public function user() { return $this->belongsTo(User::class); }

    public function usage() { return $this->belongsTo(RoomUsage::class, 'room_usage_id'); }

    /** Works on any host/port (does not depend on APP_URL). Needs `php artisan storage:link`. */
    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    public function getKindLabelAttribute(): string
    {
        return ['time_in' => 'Time in', 'time_out' => 'Time out', 'report' => 'Situation report'][$this->kind] ?? ucfirst($this->kind);
    }
}