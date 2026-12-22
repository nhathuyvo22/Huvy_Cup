<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ToppingConflict extends Model
{
    protected $fillable = [
        'topping_id',
        'conflicting_topping_id',
        'type',
        'reason',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Topping thứ nhất
    public function topping(): BelongsTo
    {
        return $this->belongsTo(Topping::class);
    }

    // Topping thứ hai
    public function conflictingTopping(): BelongsTo
    {
        return $this->belongsTo(
            Topping::class,
            'conflicting_topping_id'
        );
    }

    // Chỉ lấy các quy tắc đang hoạt động
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Lọc theo loại xung đột
    public function scopeOfType(
        Builder $query,
        string $type
    ): Builder {
        return $query->where('type', $type);
    }

    // Tìm xung đột liên quan đến một Topping theo cả hai chiều
    public function scopeInvolving(
        Builder $query,
        int $toppingId
    ): Builder {
        return $query->where(function ($q) use ($toppingId) {
            $q->where('topping_id', $toppingId)
                ->orWhere('conflicting_topping_id', $toppingId);
        });
    }

    // Tìm xung đột giữa một cặp Topping bất kể thứ tự truyền vào
    public function scopeBetween(
        Builder $query,
        int $toppingAId,
        int $toppingBId
    ): Builder {
        $minId = min($toppingAId, $toppingBId);
        $maxId = max($toppingAId, $toppingBId);

        return $query->where('topping_id', $minId)
            ->where('conflicting_topping_id', $maxId);
    }
}
