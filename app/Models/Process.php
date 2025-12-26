<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Process extends Model
{
    use HasFactory;
    protected $fillable = [
        'process_name',
        'process_logo',
        'process_description',
        // 'category_id',
        'tag_id'
    ];

    public function item()
    {
        return $this->hasMany(
            Item::class
        );
    }
    public function categories()
    {
        return $this->belongsToMany(
            Category::class,
            'process_category',
            'process_id',
            'category_id'
        )->withTimestamps();
    }


    public function tag()
    {
        return $this->belongsTo(Tag::class);
    }

    //  protected $casts = [
    //     'category_id' => 'array',
    //    // 'tag_id' => 'array',
    // ];
}
