<?php

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HealthDeclaration extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'tbl_ecq_hd_form';
    protected $primaryKey = 'uid';

    protected $fillable = [];

    public $timestamps = false;
}
