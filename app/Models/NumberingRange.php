<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class NumberingRange extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_type',
        'prefix',
        'start_number',
        'end_number',
        'current_number',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_number' => 'integer',
            'end_number' => 'integer',
            'current_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public static function nextNumberFor(string $documentType): array
    {
        $range = static::where('document_type', $documentType)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (! $range) {
            $defaultPrefix = $documentType === 'invoice' ? 'FAC-' : 'PED-';
            $range = static::create([
                'document_type' => $documentType,
                'prefix' => $defaultPrefix,
                'start_number' => 1,
                'end_number' => 999999,
                'current_number' => 0,
                'is_active' => true,
            ]);
        }

        $next = max((int) $range->current_number + 1, (int) $range->start_number);

        if ($next > (int) $range->end_number) {
            throw ValidationException::withMessages([
                'document' => "Se ha agotado el rango de numeración activo para {$documentType}.",
            ]);
        }

        $range->update(['current_number' => $next]);

        $formatted = $range->prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);

        return [
            'range_id' => $range->id,
            'number' => $formatted,
        ];
    }
}