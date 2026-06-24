<?php

namespace App\Traits;

use App\Models\PqmPcr;

trait HasPCR
{
    //
    public function pcr()
    {
        return $this->morphMany(PqmPcr::class, 'pcrable');
    }
}
