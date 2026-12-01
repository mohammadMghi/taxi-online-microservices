<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable('topic' , 'message' , 'published_at')]
class OutboxMessage extends Model
{
    protected function casts(): array
    {
        return [
            'message' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
