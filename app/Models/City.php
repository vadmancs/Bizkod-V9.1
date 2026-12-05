<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class City extends Model
{
    public $timestamps = false;

    protected $fillable = ['country_id', 'name', 'lat', 'lng'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }

    /**
     * The background photo of the city. Drop a real photo into
     * public/images/destinations/<city-slug>.jpg to replace the drawn one.
     */
    public function photoUrl(): string
    {
        $file = 'images/destinations/'.Str::slug($this->name).'.jpg';

        return asset(is_file(public_path($file)) ? $file : 'images/destinations/default.jpg');
    }
}
