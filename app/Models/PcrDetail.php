<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class PcrDetail extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['indicator_id', 'target', 'timeline', 'budget', 'accomplishment', 'verification', 'pcr_id', 'parent_indicator_id', 'activity_id'];


    public function pcr()
    {
        return $this->belongsTo(PqmPcr::class, 'pcr_id', 'id');
    }

    public function indicator()
    {
        return $this->belongsTo(PcrIndicator::class, 'indicator_id', 'id');
    }
    public function activity()
    {
        return $this->belongsTo(PcrActivity::class, 'activity_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(PcrDetail::class, 'parent_indicator_id', 'id');
    }
    public function children()
    {
        return $this->hasMany(PcrDetail::class, 'parent_indicator_id', 'id');
    }

    public function ratings()
    {
        return $this->hasMany(PcrRate::class, 'indicator_details_id', 'id');
    }

    public function performance_standards()
    {
        return $this->hasMany(PcrIndicatorStandard::class, 'indicator_details_id', 'id');
    }

    public function timelines()
    {
        return $this->hasMany(PcrTimeline::class, 'indicator_details_id', 'id');
    }
}
