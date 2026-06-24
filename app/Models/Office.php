<?php

namespace App\Models;

use App\Traits\HasPCR;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Tags\HasTags;

class Office extends Model
{
    //
    use SoftDeletes;
    use HasTags;
    use HasPCR;

    protected $fillable = ['name', 'shortname', 'description', 'classification', 'cluster', 'parent_office'];

    protected static function boot()
    {

        parent::boot();

        static::created(function (Office $model) {

            DB::table('cache')->where('key', 'like', '%office%')->delete();
            $model->classification = $model->officeType()['classification'];
            $model->attachTags([$model->officeType()['office_type']], 'office-type');
            $model->save();
        });
        static::updated(function (Office $model) {
            DB::table('cache')->where('key', 'like', '%office%')->delete();
        });
    }


    public function parent(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'parent_office', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Office::class, 'parent_office', 'id');
    }

    public function scopeSearchOffice($query, $name)
    {

        return $query->where(function ($q) use ($name) {
            $q->where('name', 'like', '%' . $name . '%')
                ->orWhere('shortname', 'like', '%' . $name . '%');
        })->orderBy('id');
    }
    public function officeType()
    {

        $office_type = "";
        $classification = "n/a";

        if ($this->classification == 'provincial' || str_contains($this->shortname, 'PO-') || str_contains($this->shortname, 'DO-')) {
            $office_type = 'provincial office';
            $classification = 'provincial';
        } elseif (str_contains($this->shortname, '-RTC') || str_contains($this->shortname, 'RTC-') || str_contains($this->shortname, 'PTC-') || str_contains($this->shortname, 'DTC-') || str_contains($this->shortname, 'NCR-QCLBSDC')) {
            $office_type = 'training center';
            $classification = 'local';
        } elseif ($this->classification == 'national' || str_contains($this->shortname, 'CO-')) {
            $office_type = 'central office';
            $classification = 'national';
        } elseif ($this->classification == 'regional' || str_contains($this->shortname, '-FASD') || str_contains($this->shortname, '-ORD') || str_contains($this->shortname, '-ROD')) {
            $office_type = 'regional office';
            $classification = 'regional';
        } else {
            $office_type = 'tesda administered school';
            $classification = 'local';
        }

        return ['office_type' => $office_type, 'classification' => $classification];
    }
}
