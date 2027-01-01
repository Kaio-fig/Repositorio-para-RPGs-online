<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSystem extends Model
{
    public const CODES = ['OP', 'T20'];

    public static function forCode(mixed $code): self
    {
        abort_unless(is_string($code) && in_array($code, self::CODES, true), 404);

        return self::where('code', $code)->firstOrFail();
    }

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
