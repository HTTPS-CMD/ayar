<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceTick extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price' => 'float', 'at' => 'immutable_datetime'];
    }
}
