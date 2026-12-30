<?php

namespace App\Livewire\Lab\Quality\Concerns;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Closure;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Menjalankan action mutu lab dari komponen Livewire: aturan bisnis & izin → toast, kesalahan validasi → error
 * bag dengan awalan nama properti formulir (mis. `aFinding`).
 */
trait RunsLabQualityActions
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T|null
     */
    protected function attempt(Closure $callback, ?string $success = null, string $errorPrefix = ''): mixed
    {
        $this->resetErrorBag();

        try {
            $result = $callback();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($errorPrefix === '' ? $key : $errorPrefix.str_replace(' ', '', ucwords(str_replace('_', ' ', $key))), $messages[0]);
            }

            return null;
        } catch (BusinessRuleException|AuthorizationException $e) {
            Flux::toast($e->getMessage(), heading: 'Belum bisa disimpan', variant: 'danger');

            return null;
        }

        if ($success !== null) {
            Flux::toast($success, variant: 'success');
        }

        return $result;
    }

    protected function actor(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
