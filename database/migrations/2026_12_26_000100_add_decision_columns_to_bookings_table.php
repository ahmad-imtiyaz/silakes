<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking ruang (Langkah 11-1): nama kegiatan, catatan keputusan (alasan menolak), dan waktu keputusan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('title', 150)->nullable()->after('requester_id');
            $table->text('decision_note')->nullable()->after('approved_by');
            $table->dateTime('decided_at')->nullable()->after('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['title', 'decision_note', 'decided_at']);
        });
    }
};
