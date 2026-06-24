<?php

namespace App\Models;


use App\Models\Pivot\EmployeeOffice;
use App\Traits\HasPCR;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class Employee extends Model
{
    //
    use SoftDeletes;
    use HasTags;
    use HasPCR;

    protected $fillable = ['employee_id', 'position'];


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id', 'id');
    }


    public function current_office()
    {
        return $this->hasOne(EmployeeOffice::class, 'employee_id', 'id')->whereHas('tags', function ($q) {
            $q->containing('current');
        });
    }
}
