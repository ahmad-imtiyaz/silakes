<?php

namespace App\Backup;

use Illuminate\Database\Connection;

/**
 * Memasukkan baris dari cadangan ke satu tabel. Kolom yang tidak ada di skema sekarang dilewati
 * (dicatat), kolom baru memakai nilai bawaan basis data.
 */
final class TableInserter
{
    private const CHUNK = 100;

    /** @var array<string, array<string, true>> kolom yang bisa diisi per tabel */
    private array $columns = [];

    /** @var array<string, array<string, true>> kolom terhitung (generated) per tabel: diisi basis data sendiri */
    private array $generated = [];

    public function __construct(private Connection $connection) {}

    /**
     * @param  iterable<array<string, mixed>>  $rows
     * @return array{inserted: int, skipped_columns: list<string>}
     */
    public function insert(string $table, iterable $rows): array
    {
        $this->describe($table);
        $known = $this->columns[$table];
        $generated = $this->generated[$table];
        $skipped = [];
        $chunk = [];
        $inserted = 0;

        foreach ($rows as $row) {
            foreach (array_keys(array_diff_key($row, $known, $generated)) as $column) {
                $skipped[$column] = true;
            }

            $chunk[] = array_intersect_key($row, $known);

            if (count($chunk) >= self::CHUNK) {
                $this->connection->table($table)->insert($chunk);
                $inserted += count($chunk);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            $this->connection->table($table)->insert($chunk);
            $inserted += count($chunk);
        }

        return ['inserted' => $inserted, 'skipped_columns' => array_map('strval', array_keys($skipped))];
    }

    private function describe(string $table): void
    {
        if (isset($this->columns[$table])) {
            return;
        }

        $this->columns[$table] = [];
        $this->generated[$table] = [];

        foreach ($this->connection->getSchemaBuilder()->getColumns($table) as $column) {
            if (($column['generation'] ?? null) !== null) {
                $this->generated[$table][$column['name']] = true;
            } else {
                $this->columns[$table][$column['name']] = true;
            }
        }
    }
}
