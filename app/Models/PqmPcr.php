<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class PqmPcr extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['title'];

    public function pcrable()
    {
        return $this->morphTo();
    }

    public function indicator_details()
    {
        return $this->hasMany(PcrDetail::class, 'pcr_id', 'id');
    }
}
