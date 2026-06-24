<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Tags\HasTags;

class PcrIndicator extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['kpi'];

    public function details()
    {
        return $this->hasMany(PcrDetail::class, 'indicator_id', 'id');
    }
}
