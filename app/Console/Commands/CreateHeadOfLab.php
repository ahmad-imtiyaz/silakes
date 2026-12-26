<?php

namespace App\Console\Commands;

use App\Enums\AppRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Membuat akun Kepala Lab pertama lewat terminal. Dipakai di server tanpa data demo
 * (SILAKES_DEMO=false): akun lain kemudian dibuat Kepala Lab lewat menu Pengguna.
 */
class CreateHeadOfLab extends Command
{
    protected $signature = 'silakes:admin
        {--name= : Nama lengkap}
        {--email= : Email untuk masuk}
        {--password= : Kata sandi (minimal 10 karakter)}';

    protected $description = 'Buat akun Kepala Lab (admin) pertama, untuk server tanpa data demo';

    public function handle(): int
    {
        if (! Role::query()->where('name', AppRole::KepalaLab->value)->exists()) {
            $this->components->error('Data dasar belum terisi. Jalankan php artisan silakes:install terlebih dahulu.');

            return self::FAILURE;
        }

        $interactive = $this->input->isInteractive();
        $input = [
            'name' => trim((string) ($this->option('name') ?: ($interactive ? text('Nama lengkap Kepala Lab', required: true) : ''))),
            'email' => mb_strtolower(trim((string) ($this->option('email') ?: ($interactive ? text('Email untuk masuk', required: true) : '')))),
            'password' => (string) ($this->option('password') ?: ($interactive ? password('Kata sandi (minimal 10 karakter)', required: true) : '')),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:10', 'max:100'],
        ], [
            'name.required' => 'Isi nama lengkap (--name).',
            'email.required' => 'Isi email untuk masuk (--email).',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.required' => 'Isi kata sandi (--password).',
            'password.min' => 'Kata sandi minimal 10 karakter.',
        ]);

        if ($validator->fails()) {
            $this->components->error('Akun belum dibuat.');
            $this->components->bulletList($validator->errors()->all());

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(AppRole::KepalaLab->value);

        activity('app')->event('user_created')->performedOn($user)
            ->withProperties(['roles' => [AppRole::KepalaLab->value], 'via' => 'terminal'])
            ->log("Akun Kepala Lab {$user->name} dibuat lewat terminal");

        $this->components->info("Akun Kepala Lab {$user->email} sudah dibuat. Masuk ke web, lalu buat akun lain lewat menu Pengguna.");

        return self::SUCCESS;
    }
}
