<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * MySQL/MariaDB menolak nama indeks/foreign key lebih dari 64 karakter, sedangkan SQLite (dipakai
 * test) tidak. Penjaga ini menangkap nama otomatis yang terlalu panjang sebelum migrasi gagal di server.
 */
test('semua nama indeks dan foreign key muat dalam batas 64 karakter MySQL/MariaDB', function () {
    $indexes = collect(DB::select("select name from sqlite_master where type = 'index' and name not like 'sqlite_%'"))->pluck('name');

    // Nama foreign key mengikuti pola Laravel di MySQL: {tabel}_{kolom}_foreign.
    $foreign = collect(Schema::getTableListing(schemaQualified: false))
        ->flatMap(fn (string $table) => collect(Schema::getForeignKeys($table))
            ->map(fn (array $key) => strtolower($table.'_'.implode('_', $key['columns']).'_foreign')));

    expect($indexes)->not->toBeEmpty()->and($foreign)->not->toBeEmpty();
    expect($indexes->merge($foreign)->filter(fn (string $name) => strlen($name) > 64)->values()->all())->toBe([]);
});
