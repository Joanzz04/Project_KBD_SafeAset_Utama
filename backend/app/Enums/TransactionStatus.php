<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case AWAITING_ESCROW = 'AWAITING_ESCROW';
    case ESCROW_FUNDED   = 'ESCROW_FUNDED';
    case IN_VERIFICATION = 'IN_VERIFICATION';
    case COMPLETED       = 'COMPLETED';
    case CANCELLED       = 'CANCELLED';
    case DISPUTED        = 'DISPUTED';

    public function label(): string
    {
        return match ($this) {
            self::AWAITING_ESCROW => 'Menunggu Dana Escrow',
            self::ESCROW_FUNDED   => 'Dana di Escrow',
            self::IN_VERIFICATION => 'Dalam Verifikasi',
            self::COMPLETED       => 'Selesai',
            self::CANCELLED       => 'Dibatalkan',
            self::DISPUTED        => 'Sengketa',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AWAITING_ESCROW => 'secondary',
            self::ESCROW_FUNDED   => 'info',
            self::IN_VERIFICATION => 'warning',
            self::COMPLETED       => 'success',
            self::CANCELLED       => 'danger',
            self::DISPUTED        => 'dark',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED], true);
    }

    public function toArray(): array
    {
        return array_map(
            fn (self $c) => ['value' => $c->value, 'label' => $c->label()],
            self::cases()
        );
    }

    public static function labelFrom(?string $value): string
    {
        return self::tryFrom($value ?? '')?->label() ?? '-';
    }
}