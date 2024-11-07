<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkipLevelHead extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'tSkipLevelHead';
    protected $primaryKey = "id";
    protected $fillable = [
        'status',
        'period',
        'year',
        'date_posted',
        'evaluator',
        'evaluee',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public $timestamps = false;
}
