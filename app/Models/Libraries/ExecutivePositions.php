<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExecutivePositions extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tbl_executive_positions';

    protected $fillable = [
        'name',
        'company',
        'position',
        'EmpID',
    ];

    public $timestamps = true;
}
