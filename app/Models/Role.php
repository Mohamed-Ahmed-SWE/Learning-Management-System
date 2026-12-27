<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name'];

    /** The id of a role by its name. The ids can differ from one database to another. */
    public static function idFor(string $name): int
    {
        return static::firstOrCreate(['name' => $name])->id;
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
