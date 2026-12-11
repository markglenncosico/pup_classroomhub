<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per time-in / time-out session in a room.
        Schema::create('room_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('section');
            $t->string('source')->default('class');            // class | borrowed
            $t->foreignId('schedule_entry_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('room_request_id')->nullable()->constrained()->nullOnDelete();
            $t->string('subject')->nullable();
            $t->string('scheduled')->nullable();
            $t->date('date');
            $t->timestamp('time_in');
            $t->timestamp('ends_at');
            $t->timestamp('time_out')->nullable();
            $t->foreignId('time_out_by')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('auto_closed')->default(false);
            $t->string('note')->nullable();
            $t->string('out_note')->nullable();
            $t->timestamps();
            $t->index(['room_id', 'date']);
            $t->index(['user_id', 'time_out']);
        });

        // A room can only have ONE open session, and a user can only have ONE open session.
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX room_usages_one_open_per_room ON room_usages (room_id) WHERE time_out IS NULL');
            DB::statement('CREATE UNIQUE INDEX room_usages_one_open_per_user ON room_usages (user_id) WHERE time_out IS NULL');
        }

        // Photos of the classroom situation.
        Schema::create('room_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('room_usage_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind')->default('report');              // time_in | time_out | report
            $t->string('path');
            $t->string('caption')->nullable();
            $t->timestamps();
            $t->index(['room_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_photos');
        Schema::dropIfExists('room_usages');
    }
};