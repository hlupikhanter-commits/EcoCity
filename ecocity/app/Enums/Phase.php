<?php

namespace App\Enums;

enum Phase: string
{
    case draft = 'draft';
    case open = 'open';
    case closed = 'closed';
    case done = 'done';
    case cancelled = 'cancelled';

    public static function labels(): array
    {
        return ['draft' => 'Черновик', 'open' => 'Регистрация открыта', 'closed' => 'Регистрация закрыта', 'done' => 'Завершено', 'cancelled' => 'Отменено'];
    }

    public function label(): string
    {
        return self::labels()[$this->value];
    }

    public function next(): array
    {
        return ['draft' => ['open', 'cancelled'], 'open' => ['draft', 'closed', 'cancelled'], 'closed' => ['open', 'done', 'cancelled']][$this->value] ?? [];
    }
}
