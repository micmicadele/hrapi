<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingAndEvalBody extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'table_training_and_eval_body';
    protected $primaryKey = "id";
    protected $fillable = [
        'event_id',
        'empid',
        'BrCode',
        'comments',
        'status',
        'with_bond',
    ];

    public $timestamps = true;
}
