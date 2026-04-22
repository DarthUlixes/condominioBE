<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LivePollVote extends Model
{
    protected $fillable = ['user_id', 'live_poll_id', 'live_poll_option_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(LivePoll::class, 'live_poll_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(LivePollOption::class, 'live_poll_option_id');
    }
}
