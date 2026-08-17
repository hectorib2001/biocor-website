<?php

namespace App\Enums;

enum ServiceCategory: string
{
    case Consultation = 'CONSULTATION';
    case Study = 'STUDY';

    public function label(): string
    {
        return match ($this) {
            self::Consultation => 'Consulta',
            self::Study => 'Estudio',
        };
    }
}
