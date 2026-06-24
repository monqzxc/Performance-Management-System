<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class PcrActivity extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['activity'];

    public function area()
    {
        return $this->belongsTo(PcrArea::class, 'area_id', 'id');
    }

    public function indicator_details()
    {
        return $this->hasMany(PcrDetail::class, 'activity_id', 'id');
    }
}
