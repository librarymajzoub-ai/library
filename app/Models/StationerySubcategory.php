<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StationerySubcategory extends Model
{
    protected $fillable = ['name'];

    public function stationeries()
    {
        return $this->hasMany(Stationery::class);
    }
}
