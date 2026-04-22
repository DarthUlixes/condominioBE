<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LivePoll extends Model
{
    protected $fillable = ['title', 'is_active', 'created_by', 'assembly_event_id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assemblyEvent(): BelongsTo
    {
        return $this->belongsTo(AssemblyEvent::class, 'assembly_event_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(LivePollOption::class)->orderBy('sort_order');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(LivePollVote::class);
    }
}
