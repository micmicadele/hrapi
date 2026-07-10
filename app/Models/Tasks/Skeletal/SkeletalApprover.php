<?php

namespace App\Models\Tasks\Skeletal;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkeletalApprover extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';
    protected $table = 'tSkeletalApprover';
    protected $fillable = [
        'brcode',
        'Approver',
        'Trdate',
        'Branch',
        'HeadId',
        'ApprLevel',
    ];

    public $timestamps = false;
}
