<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuideDayOff extends Model
{
    public $timestamps = false;

    protected $table = 'guide_days_off';

    protected $fillable = ['day'];

    protected function casts(): array
    {
        return ['day' => 'date'];
    }
}
