<?php

namespace App\Models\Others;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBPrivateMessage extends Model
{
    use HasFactory;

    protected $connection = 'sysdev';
    protected $table = 'lb_pm';
    protected $primaryKey =  'uid';

    protected $fillable = [
        'id1',
        'id2',

    ];

    public $timestamps = false;
}
