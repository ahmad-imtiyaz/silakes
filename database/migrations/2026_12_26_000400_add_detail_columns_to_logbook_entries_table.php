<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Logbook Lampiran 3: jam selesai, tautan ke pemesanan ruang (isian manual), dan waktu paraf.
 * Ruang boleh kosong: sesi praktikum yang belum diberi ruang tetap tercatat, ruangnya dilengkapi laboran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logbook_entries', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->after('practicum_session_id')->constrained('bookings')->nullOnDelete();
            $table->dateTime('ended_at')->nullable()->after('started_at');
            $table->dateTime('signed_at')->nullable()->after('signed_by');
            $table->index('started_at');
            $table->foreignId('room_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('logbook_entries', function (Blueprint $table) {
            $table->dropIndex(['started_at']);
            $table->dropConstrainedForeignId('booking_id');
            $table->dropColumn(['ended_at', 'signed_at']);
            $table->foreignId('room_id')->nullable(false)->change();
        });
    }
};
