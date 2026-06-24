<?php

namespace App\Models\Pivot;

use App\Models\Employee;
use App\Models\Office;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Tags\HasTags;

class EmployeeOffice extends Pivot
{
    use SoftDeletes;
    use HasTags;

    protected $table = 'employee_office';

    protected $fillable = [
        'remarks',
        'designation',
        'start_date',
        'end_date',
        'office_id',
        'employee_id',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (EmployeeOffice $model) {
            $model->created_at = now();
            $model->updated_at = now();
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date:m/d/Y',
            'end_date' => 'date:m/d/Y',
        ];
    }

    public function officeData(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'office_id', 'id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }
}
