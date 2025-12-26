<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dependence extends Model
{
    use HasFactory;

    protected $fillable = [
        'name'
    ];

     public function items()
    {
        return $this->belongsToMany(
            Item::class,
            'dependence_items',
            'item_id',
            'dependence_id'
        )->withTimestamps();
    }
}
