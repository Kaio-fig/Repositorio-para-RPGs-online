<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSystem extends Model
{
    protected $fillable = ['code', 'name'];

    public function sources()
    {
        return $this->hasMany(RuleSource::class);
    }

    public function entries()
    {
        return $this->hasMany(CatalogEntry::class);
    }
}
