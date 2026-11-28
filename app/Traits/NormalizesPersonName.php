<?php

namespace App\Traits;

use Illuminate\Support\Str;

/**
 * A pessoa tem um único campo com o nome completo.
 * Compatibilidade: se um cliente antigo ainda enviar "surname", é juntado ao nome.
 */
trait NormalizesPersonName
{
    protected function normalizePersonName(): void
    {
        $name = is_string($this->input('name')) ? $this->input('name') : null;
        $surname = is_string($this->input('surname')) ? $this->input('surname') : '';

        if ($name === null) {
            return;
        }

        $this->merge(['name' => Str::squish("{$name} {$surname}")]);
    }
}
