<?php

namespace App\Enums;

enum LedgerRecipientRole: string
{
    case SELLER = 'SELLER';
    case AGENT = 'AGENT';
    case PLATFORM = 'PLATFORM';

    public function label(): string
    {
        return match ($this) {
            self::SELLER => 'Penjual',
            self::AGENT => 'Agen',
            self::PLATFORM => 'Platform',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SELLER => 'primary',
            self::AGENT => 'info',
            self::PLATFORM => 'dark',
        };
    }

    public function percentage(): float
    {
        return match ($this) {
            self::SELLER => 95.00,
            self::AGENT => 3.00,
            self::PLATFORM => 2.00,
        };
    }

    /** Nilai harus sesuai enum entry_type pada tabel escrow_ledger. */
    public function entryType(): string
    {
        return match ($this) {
            self::SELLER => 'OUT_SELLER',
            self::AGENT => 'OUT_AGENT',
            self::PLATFORM => 'OUT_PLATFORM',
        };
    }

    public static function split(): array
    {
        $result = [];
        foreach (self::cases() as $role) {
            $result[$role->value] = $role->percentage();
        }
        return $result;
    }

    public static function totalPercentage(): float
    {
        return array_sum(array_map(fn (self $role) => $role->percentage(), self::cases()));
    }

    public static function toArray(): array
    {
        return array_map(fn (self $role) => [
            'value' => $role->value,
            'label' => $role->label(),
            'percentage' => $role->percentage(),
        ], self::cases());
    }

    public static function labelFrom(?string $value): string
    {
        return self::tryFrom($value ?? '')?->label() ?? '-';
    }
}
