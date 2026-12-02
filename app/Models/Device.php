<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Enums\LoanStatus;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
     * Suche (Name, Inventar-Nr., Hersteller, Seriennr.) und Filter für Listen.
     *
     * @param  Builder<Device>  $query
     */
    public function scopeFilter(Builder $query, string $search = '', ?DeviceStatus $status = null, ?int $categoryId = null): void
    {
        $query
            ->when($search !== '', function (Builder $query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(fn (Builder $q) => $q
                    ->whereLike('name', $term)
                    ->orWhereLike('inventory_number', $term)
                    ->orWhereLike('manufacturer', $term)
                    ->orWhereLike('serial_number', $term));
            })
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId));
    }

    /**
     * Prüfpflichtige, nicht ausgemusterte Geräte in einem Fristfenster:
     * 'ueberfaellig' (vor heute), 'bald' (heute bis +30 Tage), sonst alle.
     *
     * @param  Builder<Device>  $query
     */
    public function scopeInspectionWindow(Builder $query, string $window = 'alle'): void
    {
        $query
            ->where('requires_inspection', true)
            ->where('status', '!=', DeviceStatus::Ausgemustert)
            ->when($window === 'ueberfaellig', fn (Builder $q) => $q->whereDate('next_inspection_due', '<', today()))
            ->when($window === 'bald', fn (Builder $q) => $q
                ->whereDate('next_inspection_due', '>=', today())
                ->whereDate('next_inspection_due', '<=', today()->addDays(30)));
    }

    /**
     * Prüffrist-Zustand: 'overdue' (überfällig), 'due_soon' (heute bis +30 Tage),
     * 'ok' oder null (nicht prüfpflichtig / kein Datum).
     */
    public function inspectionState(): ?string
    {
        if (! $this->requires_inspection || ! $this->next_inspection_due) {
            return null;
        }

        $due = $this->next_inspection_due->copy()->startOfDay();

        return match (true) {
            $due->lt(today()) => 'overdue',
            $due->lte(today()->addDays(30)) => 'due_soon',
            default => 'ok',
        };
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

    /**
     * @return HasMany<Inspection, $this>
     */
    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    /**
     * @return HasOne<Inspection, $this>
     */
    public function latestInspection(): HasOne
    {
        return $this->hasOne(Inspection::class)->latestOfMany(['inspected_at', 'id']);
    }
}
