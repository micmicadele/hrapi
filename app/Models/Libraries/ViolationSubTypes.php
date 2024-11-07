<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ViolationSubTypes extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'lbViolationSubType';
    protected $primaryKey = "svid";

    protected $fillable = [
      'vid',
      'svtype',
      'ordinal',
      'maxoffense',
      'remarks',
    ];

    public $timestamps = false;
}
