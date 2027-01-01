<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CharacterClass extends Model
{
    protected $table = 'character_classes';

    public $timestamps = false;

    protected $fillable = ['character_id', 'class_entry_id', 'trail_entry_id', 'game_system_id', 'role', 'stage_count'];

    public function character()
    {
        return $this->belongsTo(Character::class);
    }

    public function classEntry()
    {
        return $this->belongsTo(CatalogEntry::class, 'class_entry_id');
    }

    public function trailEntry()
    {
        return $this->belongsTo(CatalogEntry::class, 'trail_entry_id');
    }
}
