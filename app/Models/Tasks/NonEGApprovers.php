<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NonEGApprovers extends Model
{
    use HasFactory;

    protected $table = 'lib_non_eg_approvers';
    protected $primaryKey = 'UniqueID';

    protected $fillable = [
        'EmpID',
        'Level',
        'ApproverName',
        'ApproverID',
    ];

    public $timestamps = true;
}
