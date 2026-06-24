<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;

use Spatie\Tags\HasTags;

class PcrArea extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['key_area'];

    public function pillar()
    {
        return $this->belongsTo(PcrPillar::class, 'pillar_id', 'id');
    }

    public function activities()
    {
        return $this->hasMany(PcrActivity::class, 'area_id', 'id');
    }
}
