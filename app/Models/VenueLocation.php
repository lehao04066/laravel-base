<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VenueLocation extends Model
{
    protected $fillable = ['city', 'district'];

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class, 'district', 'district')
            ->whereColumn('venues.city', 'venue_locations.city');
    }
}
