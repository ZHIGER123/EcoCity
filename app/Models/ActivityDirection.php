<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityDirection extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'placeholder_path',
    ];

    // --- Связи ---

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function volunteerApplications(): HasMany
    {
        return $this->hasMany(VolunteerApplication::class);
    }
}
