<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    //
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Id real de un rol por nombre. Nunca hardcodear ids de roles: el orden
     * de inserción en el seeder no garantiza qué id le tocó a cada nombre.
     */
    public static function idFor(string $name): ?int
    {
        return static::where('name', $name)->value('id');
    }
}
