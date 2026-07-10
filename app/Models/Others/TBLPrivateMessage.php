<?php

namespace App\Models\Others;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TBLPrivateMessage extends Model
{
    use HasFactory;

    protected $connection = 'sysdev';
    protected $table = 'tbl_pm';
    protected $primaryKey =  'uid';

    protected $fillable = [
        'lb_uid',
        'sender',
        'msg',
        'msgsent',
        'msgread',
        'file_id',
        'file_attachment',
    ];

    public $timestamps = false;
}
