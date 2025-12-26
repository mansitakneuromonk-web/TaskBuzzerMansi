<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'process_id',
        'createdBy_User_id',
        'item_name',
        //'created_by',
        'assignee_id',
        // 'reporter_id',
        'assign_time',
        'item_description',
        'attachment',
        // 'dependencies_id'
    ];

    public function user()
    {
        return $this->belongsTo(User::class,'createdBy_User_id','id');
    }

    public function process()
    {
        return $this->belongsTo(Process::class);
    }
    public function dependences()
    {
        return $this->belongsToMany(
            Dependence::class,
            'dependence_items',
            'item_id',
            'dependence_id'
        )->withTimestamps();
    }
    public function reporters()
    {
        return $this->belongsToMany(
            User::class,
            'item_reporters',
            'item_id',
            'user_id',
        )->withTimestamps();
    }

    
}
