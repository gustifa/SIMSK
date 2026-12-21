<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'semester', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}