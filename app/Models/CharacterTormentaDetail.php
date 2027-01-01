<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CharacterTormentaDetail extends Model
{
    protected $table = 'character_t20_details';
    protected $primaryKey = 'character_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['character_id', 'game_system_id', 'race_entry_id', 'level', 'attributes', 'choices', 'current_mana', 'casting_path'];

    protected function casts(): array
    {
        return ['attributes' => 'array', 'choices' => 'array', 'level' => 'integer'];
    }

    public function race()
    {
        return $this->belongsTo(CatalogEntry::class, 'race_entry_id');
    }
}
