<?php

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/*
 * Memastikan setiap model menunjuk ke tabel yang benar-benar ada, dan setiap
 * kolom yang boleh diisi (fillable) memang ada di tabelnya. Test ini akan
 * menangkap salah ketik nama tabel/kolom antara model dan migrasi.
 */

function allModelClasses(): array
{
    $classes = [];

    foreach (File::allFiles(app_path('Models')) as $file) {
        $relative = str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        $class = 'App\\Models\\'.$relative;

        if (class_exists($class) && is_subclass_of($class, Model::class)) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('memiliki tabel untuk setiap model', function () {
    $classes = allModelClasses();

    expect($classes)->toHaveCount(186); // 185 model domain (+9 mutu lab, Langkah 28) + User

    foreach ($classes as $class) {
        /** @var Model $model */
        $model = new $class;

        expect(Schema::hasTable($model->getTable()))
            ->toBeTrue("Tabel {$model->getTable()} untuk {$class} tidak ada.");
    }
});

it('memiliki kolom untuk setiap atribut fillable', function () {
    foreach (allModelClasses() as $class) {
        /** @var Model $model */
        $model = new $class;
        $columns = Schema::getColumnListing($model->getTable());

        foreach ($model->getFillable() as $attribute) {
            expect(in_array($attribute, $columns, true))->toBeTrue("Kolom {$attribute} tidak ada di {$model->getTable()} ({$class}).");
        }
    }
});

it('memberi setiap tabel sim_* kolom sim_workspace_id', function () {
    foreach (allModelClasses() as $class) {
        $model = new $class;

        if (str_starts_with($model->getTable(), 'sim_') && ! in_array($model->getTable(), ['sim_workspaces', 'sim_datasets', 'sim_role_assignments', 'sim_workspace_archives'], true)) {
            expect(Schema::hasColumn($model->getTable(), 'sim_workspace_id'))->toBeTrue($model->getTable());
            expect(class_uses_recursive($class))->toHaveKey(BelongsToWorkspace::class);
        }
    }
});
