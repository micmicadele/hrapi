<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchLibrary extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbBranch';
    protected $primaryKey = 'BrCode';

    protected $casts = [
        'BrCode' => 'string',
    ];

    protected $fillable = [
        'BranchID',
        'BrCode',
        'BrLoc',
        'Add1',
        'BusName',
        'Company',
        'Email',
        'TIN',
        'CellNum',
        'Landline',
        'BrAddress',
        'BrName',
        'report_details'
    ];

    public $timestamps = false;
}
