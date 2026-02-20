<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtractColumns extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'tbl_extractcolumn';
    protected $fillable = [];

    public $timestamps = false;
}
