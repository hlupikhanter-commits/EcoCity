<?php

namespace App\Enums;

enum Entry: string
{
    case confirmed = 'confirmed';
    case waiting = 'waiting';
    case withdrawn = 'withdrawn';
    case excluded = 'excluded';
    case cancelled = 'cancelled';
    case expired = 'expired';

    public static function labels(): array
    {
        return ['confirmed' => 'Подтверждена', 'waiting' => 'В листе ожидания', 'withdrawn' => 'Отменена командой', 'excluded' => 'Исключена администратором', 'cancelled' => 'Отменена в связи с отменой мероприятия', 'expired' => 'Не подтверждена (лист ожидания истёк)'];
    }

    public function label(): string
    {
        return self::labels()[$this->value];
    }

    public function next(): array
    {
        return ['confirmed' => ['withdrawn', 'excluded', 'cancelled'], 'waiting' => ['confirmed', 'withdrawn', 'excluded', 'cancelled', 'expired']][$this->value] ?? [];
    }
}
