<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Log;

class Remark extends Model
{
    protected $fillable = ['remarks', 'user_id'];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($remark) {
            if (app()->runningInConsole()) {
            } else {
                $remark['user_id'] = auth()->user()->id;
                Log::info('Creating Remark:' . $remark);
            }
        });
    }

    public function remarkable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
