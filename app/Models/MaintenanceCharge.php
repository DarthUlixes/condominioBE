<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceCharge extends Model
{
    protected $fillable = [
        'department_id',
        'period',
        'amount',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isOverdueUnpaid(): bool
    {
        if ($this->paid_at !== null) {
            return false;
        }

        return $this->period->lt(now()->startOfMonth());
    }

    /**
     * Cuota sin pagar del mes en curso o anterior: avisar al departamento (R04).
     * El flag "moroso" en departamento sigue usando solo meses ya cerrados (ver controlador).
     */
    public function shouldNotifyDepartment(): bool
    {
        if ($this->paid_at !== null) {
            return false;
        }

        $periodMonth = $this->period->copy()->startOfMonth();

        return $periodMonth->lte(now()->startOfMonth());
    }

    public function overdueNotificationTitle(): string
    {
        if ($this->paid_at !== null) {
            return '';
        }

        return $this->period->lt(now()->startOfMonth())
            ? 'Cuota de mantenimiento atrasada'
            : 'Cuota de mantenimiento pendiente';
    }
}
