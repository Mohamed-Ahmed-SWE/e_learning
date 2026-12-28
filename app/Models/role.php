<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'role';

    protected $fillable = ['role_name'];

    public $timestamps = false;

    public function users()
    {
        return $this->belongsToMany(User::class, 'rolegroup');
    }
}
