<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = ['code', 'name', 'is_delinquent'];

    protected function casts(): array
    {
        return [
            'is_delinquent' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(DepartmentFine::class);
    }

    public function maintenanceCharges(): HasMany
    {
        return $this->hasMany(MaintenanceCharge::class);
    }
}
