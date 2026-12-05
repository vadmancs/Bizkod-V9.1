<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** In-app copy of an e-mail or SMS. Written by App\Services\Outbox. */
class OutboxMessage extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'read_at' => 'datetime'];
    }
}
