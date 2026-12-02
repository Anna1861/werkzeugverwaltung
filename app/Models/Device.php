<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Enums\LoanStatus;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'inventory_number',
    'name',
    'category_id',
    'manufacturer',
    'model',
    'serial_number',
    'storage_location',
    'requires_inspection',
    'inspection_interval_months',
    'next_inspection_due',
    'notes',
])]
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'status' => 'verfuegbar',
        'requires_inspection' => false,
    ];

    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            $device->qr_token ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'requires_inspection' => 'boolean',
            'inspection_interval_months' => 'integer',
            'next_inspection_due' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * @return HasOne<Loan, $this>
     */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->whereIn('status', LoanStatus::active());
    }

    /**
     * @return HasMany<DefectReport, $this>
     */
    public function defectReports(): HasMany
    {
        return $this->hasMany(DefectReport::class);
    }
}
