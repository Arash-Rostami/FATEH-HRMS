<?php

namespace App\Models;

use App\Enums\AppreciationSticker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appreciation extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'sticker', 'message'];

    protected function casts(): array
    {
        return ['sticker' => AppreciationSticker::class];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
