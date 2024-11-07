<?php

namespace App\Models\Other;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonToNotify extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'persons_to_notify';

    protected $fillable =
    [
        'empid',
        'feature',
    ];

    public $timestamps = true;
}
