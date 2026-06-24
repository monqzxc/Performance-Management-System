<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class PqmStandard extends Model
{
    //
    use SoftDeletes;
    use HasTags;

    protected $fillable = ['rate', 'criterion', 'type'];


    public function indicators()
    {
        return $this->hasMany(PcrIndicatorStandard::class, 'standard_id', 'id');
    }
}
