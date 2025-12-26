<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $fillable = [
        'name'
    ];

    public function processes()
    {
        return $this->belongsToMany(
            Process::class,
            'process_category',
            'category_id',
             'process_id'
        );
    }
     
}
