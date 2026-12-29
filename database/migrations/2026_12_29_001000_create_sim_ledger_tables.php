<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * U-05B pengembangan bagian pertama (langkah 24-2): jurnal berpasangan dan buku besar.
 * Rancangan: docs/erd/20-u05b-pengembangan.md.
 *
 * - sim_accounts.normal_balance: menimpa saldo normal bawaan jenis akun (mis. akumulasi penyusutan = kredit).
 * - sim_journal_mappings: akun yang dipakai usulan jurnal otomatis (kas, bank, piutang, utang, ...).
 * - sim_journals + sim_journal_lines: saldo awal SA-, usulan dari dokumen sumber, jurnal umum, jurnal balik.
 *   source_key diisi selama jurnal dokumen itu masih berlaku, jadi satu dokumen tidak bisa dijurnal dua kali;
 *   kunci dikosongkan saat jurnalnya dibalik sehingga dokumen bisa dijurnal ulang.
 * - sim_accounting_periods: status buku per bulan (penetapan laporan & tutup buku di langkah 24-4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_accounts', function (Blueprint $table) {
            $table->string('normal_balance', 10)->nullable()->after('type'); // null = bawaan jenis akun
        });

        Schema::create('sim_journal_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->foreignId('sim_account_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'key'], 'sim_journal_mappings_key_unique');
        });

        Schema::create('sim_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('journal_number', 20)->nullable(); // usulan otomatis bernomor saat diposting, jurnal umum saat diajukan
            $table->date('journal_date');
            $table->string('period', 7); // 2026-11
            $table->string('kind', 20); // opening | auto | general | reversal
            $table->string('status', 20); // proposed | draft | submitted | posted | rejected
            $table->string('source_type', 30)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_number', 60)->nullable();
            $table->date('source_date')->nullable(); // tanggal dokumen (berbeda bila dokumen dari bulan tertutup)
            $table->string('source_key', 80)->nullable(); // terisi selama jurnal dokumen ini berlaku
            $table->boolean('is_late')->default(false);
            $table->text('description');
            $table->string('support_note', 255)->nullable(); // keterangan dokumen pendukung jurnal umum
            $table->decimal('total_debit', 16, 2)->default(0);
            $table->decimal('total_credit', 16, 2)->default(0);
            $table->foreignId('reverses_journal_id')->nullable()->constrained('sim_journals')->nullOnDelete();
            $table->dateTime('reversed_at')->nullable(); // jurnal ini sudah dibalik (jurnal balik terposting)
            $table->text('reason')->nullable(); // alasan jurnal balik
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preparer_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('poster_sim_role', 30)->nullable();
            $table->dateTime('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'journal_number'], 'sim_journals_number_unique');
            $table->unique(['sim_workspace_id', 'source_key'], 'sim_journals_source_key_unique');
            $table->index(['sim_workspace_id', 'period', 'status'], 'sim_journals_period_status_index');
            $table->index(['source_type', 'source_id'], 'sim_journals_source_index');
        });

        Schema::create('sim_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sim_journal_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->foreignId('sim_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('sim_cost_center_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('debit', 16, 2)->default(0);
            $table->decimal('credit', 16, 2)->default(0);
            $table->string('description', 255)->nullable();
            $table->timestamps();
            $table->index(['sim_workspace_id', 'sim_account_id'], 'sim_journal_lines_account_index');
        });

        Schema::create('sim_accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_workspace_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            $table->string('status', 20); // open | submitted | closed
            $table->string('statement_number', 20)->nullable(); // LKB-2026-11
            $table->json('checks')->nullable();
            $table->json('statements')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submitter_sim_role', 30)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decider_sim_role', 30)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['sim_workspace_id', 'period'], 'sim_accounting_periods_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_accounting_periods');
        Schema::dropIfExists('sim_journal_lines');
        Schema::dropIfExists('sim_journals');
        Schema::dropIfExists('sim_journal_mappings');

        Schema::table('sim_accounts', function (Blueprint $table) {
            $table->dropColumn('normal_balance');
        });
    }
};
