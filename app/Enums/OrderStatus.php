<?php

namespace App\Enums;

enum OrderStatus : string
{
    case Pending   = 'pending';
    case Paying    = 'paying';
    case Paid      = 'paid';
    case Completed = 'completed';
    case Failed    = 'failed';

    public function transitionTo(self $next): void //Соблюдение порядка
    {
        $allowed = match ($this) {
            self::Pending   => [self::Paying], // Из создание в оплату
            self::Paying    => [self::Paid, self::Failed], //Либо оплачено либо провалено
            self::Paid      => [self::Completed], //Если оплачено завершено
            self::Completed => [],
            self::Failed    => [],
        };

        if (! in_array($next, $allowed, true)) {
            throw new \DomainException(
                "Неверный порядок статуса транзакций: {$this->value} → {$next->value}"
            );
        }
    }
}
