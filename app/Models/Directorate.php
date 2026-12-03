<?php

namespace App\Models;

use Database\Factories\DirectorateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** "Dirección": top-level unit of CAPDAM; every departamento belongs to one. */
#[Fillable(['name', 'head'])]
class Directorate extends Model
{
    /** @use HasFactory<DirectorateFactory> */
    use HasFactory;

    /** @return HasMany<Department, $this> */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }
}
