<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Character extends Model
{
    protected $fillable = [
        'user_id', 'game_system_id', 'name', 'resource_mode', 'progression_mode',
        'nex', 'rank', 'origin_entry_id',
        'strength', 'agility', 'intellect', 'vigor', 'presence',
        'current_hp', 'current_pe', 'current_sanity', 'current_pd',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function gameSystem()
    {
        return $this->belongsTo(GameSystem::class);
    }

    public function origin()
    {
        return $this->belongsTo(CatalogEntry::class, 'origin_entry_id');
    }

    public function classProgressions()
    {
        return $this->hasMany(CharacterClass::class);
    }

    public function ruleSources()
    {
        return $this->belongsToMany(RuleSource::class, 'character_rule_sources')
            ->withPivot('game_system_id');
    }

    public function classes()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_classes', 'character_id', 'class_entry_id')
            ->withPivot(['game_system_id', 'role', 'stage_count']);
    }

    public function catalogEntries()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_powers', 'character_id', 'entry_id')
            ->withPivot('selection_type');
    }

    public function powers()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_powers', 'character_id', 'entry_id')
            ->withPivot(['game_system_id', 'selection_type']);
    }

    public function tormentaDetails()
    {
        return $this->hasOne(CharacterTormentaDetail::class);
    }

    public function spells()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_spells', 'character_id', 'entry_id')
            ->withPivot('game_system_id');
    }

    public function rituals()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_rituals', 'character_id', 'entry_id')
            ->withPivot('game_system_id');
    }

    public function skills()
    {
        return $this->belongsToMany(CatalogEntry::class, 'character_skills', 'character_id', 'entry_id')
            ->withPivot(['game_system_id', 'training']);
    }

    public function items()
    {
        return $this->hasMany(CharacterItem::class);
    }
}
