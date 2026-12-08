<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guardian extends Model
{
    protected $table = 'guardians';

    protected $fillable = ['user_id', 'nama', 'no_hp', 'alamat'];

    public function anak(): HasMany
    {
        return $this->hasMany(Child::class, 'guardian_id');
    }
}
