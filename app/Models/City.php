<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class City extends Model
{
    public $timestamps = false;

    protected $fillable = ['region_id', 'name', 'lat', 'lng'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** "Novi Sad, Vojvodina" – or just "Belgrade", where the town and its region have the same name. */
    public function label(): string
    {
        return $this->region->name === $this->name ? $this->name : $this->name.', '.$this->region->name;
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }

    /**
     * The photo of the town: public/images/destinations/<slug>.jpg
     * (fetched by tools/fetch-photos.php; credits on the /credits page).
     */
    public function photoUrl(): string
    {
        $file = 'images/destinations/'.Str::slug($this->name).'.jpg';

        return asset(is_file(public_path($file)) ? $file : 'images/destinations/default.jpg');
    }
}
