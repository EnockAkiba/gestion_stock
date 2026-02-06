<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customers extends Model
{
     use SoftDeletes;

    protected $fillable = ['name', 'email', 'phone'];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
