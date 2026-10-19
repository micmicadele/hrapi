<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ELExempt extends Model
{
    use HasFactory;
    protected $table = 'tLBT_ELexempt';
    protected $primaryKey = 'id';
    protected $fillable = [
        'reason',
        'divisions',
        'fromDate',
        'toDate',
        'status',
        'created_by',
        'updated_by'
    ];

    public $timestamps = true;
}
