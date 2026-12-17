<?php

namespace App\Enums;

enum Decision: string
{
    case pending = 'pending';
    case approved = 'approved';
    case rejected = 'rejected';
    case void = 'void';
    case withdrawn = 'withdrawn';

    public static function labels(): array
    {
        return ['pending' => 'На рассмотрении', 'approved' => 'Одобрена', 'rejected' => 'Отклонена', 'void' => 'Аннулирована', 'withdrawn' => 'Отозвана'];
    }

    public function label(): string
    {
        return self::labels()[$this->value];
    }

    public function next(): array
    {
        return ['pending' => ['approved', 'rejected', 'void', 'withdrawn']][$this->value] ?? [];
    }
}
