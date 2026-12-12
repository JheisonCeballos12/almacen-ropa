<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StoreSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'trade_name',
        'legal_name',
        'tax_id',
        'address',
        'city',
        'phone',
        'email',
        'logo_path',
        'currency_code',
        'currency_symbol',
        'tax_name',
        'tax_rate',
        'tax_included',
        'invoice_footer',
        'electronic_invoicing_ready',
        'electronic_invoicing_provider',
    ];

    protected $appends = [
        'logo_url',
    ];

    protected function casts(): array
    {
        return [
            'tax_rate' => 'decimal:2',
            'tax_included' => 'boolean',
            'electronic_invoicing_ready' => 'boolean',
        ];
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'trade_name' => 'Almacén de Ropa',
                'legal_name' => null,
                'tax_id' => null,
                'address' => 'Calle Principal # 10 - 20',
                'city' => 'Bogotá',
                'phone' => '300 000 0000',
                'email' => 'contacto@almacenropa.local',
                'currency_code' => 'COP',
                'currency_symbol' => '$',
                'tax_name' => 'IVA',
                'tax_rate' => 19.00,
                'tax_included' => false,
                'invoice_footer' => 'Gracias por su compra. Documento equivalente interno de venta.',
                'electronic_invoicing_ready' => false,
                'electronic_invoicing_provider' => null,
            ]
        );
    }
}
