<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerifierAssignment extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tblVerifierAssignments';

    protected $casts = [
        'active' => 'boolean',
    ];

    protected $fillable = [
        'module',
        'action',
        'empid',
        'active',
    ];
}
