<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContracualOvertime extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tContractualOvertime';

    protected $primaryKey  = 'id';

    protected $fillable = [
        'EmpID',
        'trdate',
        'status', // 0 pending 1 approved 2 disapproved
    ];

    public $timestamps = true;
}
