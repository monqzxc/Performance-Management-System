<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;

use Spatie\Tags\HasTags;

class PcrTimeline extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['month', 'details'];

    public function indicator_details()
    {
        return $this->belongsTo(PcrDetail::class, 'indicator_details_id', 'id');
    }

    // public function activities()
    // {
    //     return $this->hasMany(PcrActivity::class, 'area_id', 'id');
    // }
}
