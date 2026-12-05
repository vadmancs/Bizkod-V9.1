<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One weekday of a guide's working hours. */
class GuideAvailability extends Model
{
    public $timestamps = false;

    protected $fillable = ['weekday', 'starts', 'ends'];
}
