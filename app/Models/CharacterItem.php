<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CharacterItem extends Model
{
    protected $fillable = ['character_id', 'entry_id', 'game_system_id', 'quantity', 'notes'];

    public function character()
    {
        return $this->belongsTo(Character::class);
    }

    public function entry()
    {
        return $this->belongsTo(CatalogEntry::class, 'entry_id');
    }

    public function modifications()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_item_modifications', 'character_item_id', 'entry_id')
            ->withPivot('game_system_id');
    }
}
