<?php

namespace App\Models\Other\Mailer;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApproverDetails extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $fillable = [
        "to",
        "approver",
        "employee",
        "status",
    ];
}
