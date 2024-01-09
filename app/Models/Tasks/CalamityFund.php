<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalamityFund extends Model
{
    use HasFactory;

    protected $table = 'tCfd';

    protected $fillable = [
        'empId',
        'effectivityDate',
        'reason',
        'addedBy',
        'approved',
        'status',
    ];

    public $timestamps = false;
}
