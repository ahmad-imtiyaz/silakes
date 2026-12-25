<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peminjaman dan pengembalian alat (Panduan Bab 7.3, Bab 8.1 "pencatatan peminjaman").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->boolean('is_loanable')->default(true)->after('condition');
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->foreignId('borrower_id')->constrained('users');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('purpose', 255);
            $table->dateTime('starts_at');
            $table->dateTime('due_at');
            $table->string('status', 20)->default('requested')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('handed_over_by')->nullable()->constrained('users');
            $table->dateTime('handed_over_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->dateTime('returned_at')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->text('return_note')->nullable();
            $table->foreignId('damage_report_id')->nullable()->constrained('damage_reports')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'status']);
            $table->index(['borrower_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('is_loanable');
        });
    }
};
