<?php

namespace App\Enums;

enum PersonTypeEnum: string
{
    case Visitor = 'visitor';
    case Member = 'member';
    case Obreiro = 'obreiro';

    public function label(): string
    {
        return match ($this) {
            self::Visitor => 'Visitante',
            self::Member => 'Membro',
            self::Obreiro => 'Obreiro',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
