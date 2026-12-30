<?php

namespace App\Enums;

enum CreditType: string
{
    case Purchase = 'purchase';
    case Assignment = 'assignment';
    case Adjustment = 'adjustment';
    case Reservation = 'reservation';
    case Consumption = 'consumption';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Compra',
            self::Assignment => 'Asignación',
            self::Adjustment => 'Ajuste',
            self::Reservation => 'Apartado',
            self::Consumption => 'Uso',
            self::Refund => 'Devolución',
        };
    }
}
