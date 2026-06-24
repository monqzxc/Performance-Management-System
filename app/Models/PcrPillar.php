<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class PcrPillar extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['pillar'];

    public function areas()
    {
        return $this->hasMany(PcrArea::class, 'pillar_id', 'id');
    }
}
