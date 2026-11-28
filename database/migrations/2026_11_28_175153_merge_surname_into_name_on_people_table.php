<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A pessoa passa a ter um único campo com o nome completo: o apelido é juntado ao nome
 * ("Maria" + "Cossa" → "Maria Cossa").
 *
 * A coluna surname NÃO é apagada nesta versão: fica opcional e vazia, para o deploy ser seguro
 * (o frontend antigo continua a funcionar) e para o rollback repor os dados. Será removida
 * numa migração futura, depois de confirmado em produção.
 */
return new class extends Migration
{
    /**
     * Fora de transacção para poder desligar as chaves estrangeiras em SQLite: alterar a coluna
     * recria a tabela people e, com as chaves ligadas, apagaria as presenças em cascata.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        $fullName = DB::getDriverName() === 'sqlite'
            ? "TRIM(name || ' ' || surname)"
            : "TRIM(CONCAT(name, ' ', surname))";

        DB::transaction(function () use ($fullName) {
            DB::table('people')
                ->whereNotNull('surname')
                ->where('surname', '!=', '')
                ->update(['name' => DB::raw($fullName)]);
        });

        Schema::withoutForeignKeyConstraints(function () {
            Schema::table('people', function (Blueprint $table) {
                $table->string('surname')->nullable()->default(null)->change();
            });
        });

        DB::table('people')->update(['surname' => null]);
    }

    /**
     * Repõe o apelido separando a primeira palavra (nome) do resto (apelido).
     */
    public function down(): void
    {
        DB::transaction(function () {
            DB::table('people')->orderBy('id')->each(function (object $person) {
                $parts = explode(' ', $person->name, 2);

                DB::table('people')->where('id', $person->id)->update([
                    'name' => $parts[0],
                    'surname' => $parts[1] ?? '',
                ]);
            });
        });

        Schema::withoutForeignKeyConstraints(function () {
            Schema::table('people', function (Blueprint $table) {
                $table->string('surname')->nullable(false)->change();
            });
        });
    }
};
