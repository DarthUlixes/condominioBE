<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssemblyEvent extends Model
{
    protected $table = 'condo_assembly_events';

    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function livePolls(): HasMany
    {
        return $this->hasMany(LivePoll::class, 'assembly_event_id');
    }
}
