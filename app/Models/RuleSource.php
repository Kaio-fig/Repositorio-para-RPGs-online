<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RuleSource extends Model
{
    protected $fillable = ['game_system_id', 'name', 'edition', 'is_core'];

    protected function casts(): array
    {
        return ['is_core' => 'boolean'];
    }

    public function getDisplayNameAttribute(): string
    {
        return match (true) {
            str_starts_with($this->name, 'Ordem Paranormal') => 'Ordem Paranormal',
            str_contains($this->name, 'Sobrevivendo') => 'Sobrevivendo ao Horror',
            str_contains($this->name, 'Arquivos Secretos') => 'Arquivos Secretos',
            default => $this->name,
        };
    }

    public function gameSystem()
    {
        return $this->belongsTo(GameSystem::class);
    }

    public function entries()
    {
        return $this->hasMany(CatalogEntry::class);
    }
}
