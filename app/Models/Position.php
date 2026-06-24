<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class Position extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['title', 'code', 'description'];

    public function office()
    {
        return $this->belongsTo(Office::class, 'office_id', 'id');
    }
}
