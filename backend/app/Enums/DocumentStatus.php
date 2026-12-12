<?php

namespace App\Enums;

enum DocumentType: string
{
    case SERTIFIKAT = 'SERTIFIKAT';
    case KTP_SELLER = 'KTP_SELLER';
    case KTP_AGENT = 'KTP_AGENT';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::SERTIFIKAT => 'Sertifikat Properti',
            self::KTP_SELLER => 'KTP Penjual',
            self::KTP_AGENT => 'KTP Agen',
            self::LAINNYA => 'Dokumen Lainnya',
        };
    }

    public static function required(): array
    {
        return [self::SERTIFIKAT, self::KTP_SELLER];
    }

    public function isRequired(): bool
    {
        return in_array($this, self::required(), true);
    }

    public static function uploadableBySeller(): array
    {
        return [self::SERTIFIKAT, self::KTP_SELLER, self::LAINNYA];
    }

    public static function toArray(): array
    {
        return array_map(fn (self $type) => [
            'value' => $type->value,
            'label' => $type->label(),
        ], self::cases());
    }

    public static function labelFrom(?string $value): string
    {
        return self::tryFrom($value ?? '')?->label() ?? '-';
    }

    /** Aturan umum untuk pemakaian internal yang memang mengizinkan semua tipe. */
    public static function validationRule(): string
    {
        return 'in:' . implode(',', array_map(fn (self $type) => $type->value, self::cases()));
    }

    /** Khusus form unggah seller: KTP_AGENT tidak boleh dipilih seller. */
    public static function sellerUploadValidationRule(): string
    {
        return 'in:' . implode(',', array_map(
            fn (self $type) => $type->value,
            self::uploadableBySeller()
        ));
    }
}
