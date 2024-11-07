<?php

namespace App\Models\Other\Mailer;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayslipMessage extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $fillable = [
        "to",
        "first_paragraph",
        "second_paragraph",
        "third_paragraph",
        "fourth_paragraph",
        "salutation",
        "subject",
        "regards",
    ];
}
