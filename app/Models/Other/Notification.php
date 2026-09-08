<?php

namespace App\Models\Other;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'notifications';
    protected $primaryKey = 'id';

    protected $fillable =
    [
        'EmpID',
        'transaction_id',
        'transaction_type',
        'remarks',
        'status',
    ];

    public $timestamps = true;
}
