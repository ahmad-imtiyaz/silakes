<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengelolaan lab Tahap 1 dan gambar tampilan (docs/erd/07-pengelolaan-lab.md):
 * booking ruang, inventaris, alat per skenario, checklist, logbook, site_images.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose', 30); // practicum | research | community_service | training
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('attendees');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('practicum_session_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['room_id', 'status', 'starts_at', 'ends_at']); // cek bentrok
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // U03-001
            $table->string('name');
            $table->text('specification')->nullable();
            $table->string('brand')->nullable();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition', 20)->default('good'); // good | minor_damage | major_damage | in_service
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('acquired_on')->nullable();
            $table->string('funding_source')->nullable();
            $table->string('qr_label')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('inventory_item_scenario', function (Blueprint $table) {
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity_needed')->default(1);
            $table->primary(['inventory_item_id', 'scenario_id']);
        });

        Schema::create('checklist_templates', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // readiness | closing | k3
            $table->string('name');
            $table->json('items');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('checklist_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_template_id')->constrained()->restrictOnDelete();
            $table->morphs('runnable'); // sesi praktikum atau booking
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('results');
            $table->boolean('all_ok')->default(false);
            $table->dateTime('run_at');
            $table->timestamps();
        });

        Schema::create('logbook_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practicum_session_id')->nullable()->unique()->constrained()->nullOnDelete(); // kosong = isian manual
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('started_at');
            $table->text('activity');
            $table->unsignedSmallInteger('student_count')->default(0);
            $table->text('equipment_used')->nullable();
            $table->text('condition_start')->nullable();
            $table->text('condition_end')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('site_images', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 60)->unique(); // hero-beranda, unit-u01, kosong-pasien, ...
            $table->string('path');
            $table->string('alt_text');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_images');
        Schema::dropIfExists('logbook_entries');
        Schema::dropIfExists('checklist_runs');
        Schema::dropIfExists('checklist_templates');
        Schema::dropIfExists('inventory_item_scenario');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('bookings');
    }
};
