<?php

namespace App\Lab\Quality;

use Illuminate\Database\Eloquent\Model;

/**
 * Penomoran berurutan mutu lab (`RTL-0001`, `AKL-0001`). Dipanggil di dalam transaksi; baris terakhir dikunci
 * agar dua penyimpanan bersamaan tidak mendapat nomor sama.
 *
 * @template TModel of Model
 */
final class LabQualityNumbers
{
    /**
     * @param  class-string<Model>  $model
     */
    public static function next(string $model, string $prefix, string $column = 'number'): string
    {
        $last = $model::query()->where($column, 'like', $prefix.'%')->lockForUpdate()->orderByDesc($column)->value($column);
        $n = $last === null ? 0 : (int) substr((string) $last, strlen($prefix));

        return $prefix.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }
}
