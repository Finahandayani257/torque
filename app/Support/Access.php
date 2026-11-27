<?php

namespace App\Support;

class Access
{
    public static function owner(): bool
    {
        return auth()->check() && auth()->user()->role === 'owner';
    }

    public static function rupiah(int|float|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
