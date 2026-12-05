<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'placeholder_image',
        'sort_order',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
