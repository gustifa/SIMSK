<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    use HasUlids;

    protected $fillable = ['code', 'name'];

    public function majors()
    {
        return $this->hasMany(Major::class);
    }
}