<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class PcrIndicatorStandard extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['indicator_details_id', 'standard_id'];


    public function indicator_detail()
    {
        return $this->belongsTo(PcrDetail::class, 'indicator_details_id', 'id');
    }
    public function performance_standard()
    {
        return $this->belongsTo(PqmStandard::class, 'standard_id', 'id');
    }
}
