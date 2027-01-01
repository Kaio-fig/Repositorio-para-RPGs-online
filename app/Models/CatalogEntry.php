<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogEntry extends Model
{
    protected $fillable = [
        'game_system_id', 'rule_source_id', 'owner_id', 'entry_type', 'name',
        'search_name', 'summary', 'requirements', 'mechanics', 'source_page', 'is_homebrew',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'mechanics' => 'array',
            'is_homebrew' => 'boolean',
        ];
    }

    public function source()
    {
        return $this->belongsTo(RuleSource::class, 'rule_source_id');
    }

    public function gameSystem()
    {
        return $this->belongsTo(GameSystem::class);
    }
}
