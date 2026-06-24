<?php

namespace App\Models;


use App\Traits\Remarkable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Human extends Model
{
    use Remarkable;
    // use HasInformation;

    protected $fillable = [
        'emp_id',
        'firstname',
        'lastname',
        'middlename',
        'date_of_birth',
        'name_ext',
        'honorifix',
        'sex',
        'civil_status_others',
        'religion',
        'ethnicity',
        'height',
        'weight',
        'blood_type',
        'tin_no',
        'gsis_no',
        'philhealth_no',
        'agency_no',
        'sss_no',
        'pagibig_no',
        'alt_email',
        'identifiable_type',
        'identifiable_id',
        'place_of_birth',
        'human',
        'bio',
        'middle_initial',
        'nickname',
    ];

    protected $hidden = [
        'emp_id',
        'creaetd_at',
        'updated_at',
        'deleted_at',
    ];

    protected $appends = [
        'isoName',
        'profile_picture',
        'age'
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:m/d/Y',
        ];
    }

    public function employee(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'identifiable_type', 'identifiable_id');
    }

    public function external_user(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'identifiable_type', 'identifiable_id');
    }

    public function identifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function fullName()
    {
        $mi = $this?->middle_initial ? $this?->middle_initial . '.' : null;
        if (!$mi && $this?->middlename) {
            $mi = $this->middlename[0] . '.';
        }
        return $this->firstname . ' ' . $mi . ' ' . $this->lastname;
    }

    public function getIsoNameAttribute()
    {
        return $this->isoName();
    }

    public function isoName()
    {
        return $this->lastname . ', ' . $this->firstname . ' ' . (($this->middlename) ? (Str::contains($this->middlename, '.') ? $this->middlename : $this->middlename . '.') : '');
    }

    public function getAgeAttribute()
    {
        return ($this->date_of_birth) ? $this->date_of_birth->diffInYears(now()) : null;
    }

    public function scopeRetirable($query, $years)
    {
        return $query->whereRaw("DATEDIFF(DATE_ADD(NOW(), INTERVAL {$years} YEAR), date_of_birth) > 55");
    }

    public function getProfilePictureAttribute()
    {
        return ($this->avatar) ? route('profile.avatar', ['id' => encrypt($this->id)]) : 'https://ui-avatars.com/api/?name=' . $this->fullName() . '&color=0e0e0e&background=ecf70d';
    }

    public function getBase64Profile()
    {
        return ($this->avatar) ? base64_encode(Storage::get($this->avatar)) : null;
    }



    public function father()
    {
        return $this->relatives()->father()->first();
    }

    public function mother()
    {
        return $this->relatives()->mother()->first();
    }

    public function spouse()
    {
        return $this->relatives()->spouse()->first();
    }

    public function children()
    {
        return $this->relatives()->child()->get();
    }


    public function scopeCreateHuman($query, $type, $request) //type is either employee or applicant
    {
        return $type->personal_info()->create($request->only($this->fillable));
    }

    public function scopeUpdateHuman($query, $request)
    {
        return $this->update($request->only($this->fillable));
    }

    public function scopeSearchHuman($query, $name)
    {
        if (empty($name)) {
            return $query;
        }

        $keywords = explode(' ', trim($name));

        return $query->where(function ($query) use ($keywords) {
            foreach ($keywords as $keyword) {
                $query->orWhere('firstname', 'LIKE', "%{$keyword}%")
                    ->orWhere('lastname', 'LIKE', "%{$keyword}%")
                    ->orWhere(DB::raw("CONCAT(TRIM(firstname), ' ', TRIM(lastname))"), 'LIKE', "%{$keyword}%")
                    ->orWhere(DB::raw("CONCAT(TRIM(lastname), ' ', TRIM(firstname))"), 'LIKE', "%{$keyword}%")
                    ->orWhere(DB::raw("CONCAT(TRIM(firstname), ' ', TRIM(middlename), ' ', TRIM(lastname))"), 'LIKE', "%{$keyword}%");

                $query->orWhere(DB::raw("SOUNDEX(firstname)"), '=', DB::raw("SOUNDEX('{$keyword}')"))
                    ->orWhere(DB::raw("SOUNDEX(lastname)"), '=', DB::raw("SOUNDEX('{$keyword}')"));
            }
        });
    }

    public function scopeSearchHumanByFullName($query, $name)
    {
        if (empty($name)) {
            return $query;
        }

        // Split by dot-space to get last name and the rest
        $name_parts = preg_split('/\.\s+/', $name);
        $beforeDot = trim($name_parts[0]); // "First Name"
        $lastname = trim($name_parts[1]);  // "Last Name"

        // If there are more parts after the dot, join them as first name
        $beforeDotParts = preg_split('/\s+/', $beforeDot);
        $firstname = $beforeDotParts[0] ?? '';

        return $query->where(function ($query) use ($lastname, $firstname) {
            $query->whereRaw('LOWER(lastname) = ?', [strtolower($lastname)])
                ->whereRaw('LOWER(firstname) LIKE ?', ['%' . strtolower($firstname) . '%']);
        });
    }

    public function scopeSearchBirthday($query, $dates, $type)
    {
        return array_map(function ($q) use ($type) {
            if ($type == 'month') {
                $m = date("m", strtotime($q));
                return $this->whereMonth('date_of_birth', $m)->get();
            }
        }, $dates);
    }
}
