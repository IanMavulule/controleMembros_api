<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait SearchesFullName
{
    /**
     * Pesquisa cada palavra do termo no nome ou apelido ("Maria Cos" encontra "Maria Cossa").
     * Com $lastnameColumn = null, procura só no nome (nome completo num único campo).
     */
    protected function applyFullNameSearch(Builder $query, ?string $search, string $prefix = '', ?string $lastnameColumn = 'lastname'): void
    {
        $tokens = preg_split('/\s+/', trim((string) $search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($tokens === []) {
            return;
        }

        $name = $prefix ? "{$prefix}.name" : 'name';
        $lastname = match (true) {
            $lastnameColumn === null => null,
            $prefix !== '' => "{$prefix}.{$lastnameColumn}",
            default => $lastnameColumn,
        };

        foreach ($tokens as $token) {
            $query->where(function (Builder $q) use ($token, $name, $lastname) {
                $q->where($name, 'like', "%{$token}%");

                if ($lastname !== null) {
                    $q->orWhere($lastname, 'like', "%{$token}%");
                }
            });
        }
    }
}
