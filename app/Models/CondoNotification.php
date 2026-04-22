<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CondoNotification extends Model
{
    public const TYPE_MESSAGE = 'mensaje';

    public const TYPE_FINE = 'multa';

    public const TYPE_ASSEMBLY = 'asamblea';

    public const TYPE_OVERDUE = 'pago_atrasado';

    protected $fillable = ['user_id', 'type', 'title', 'body', 'link', 'read_at'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
