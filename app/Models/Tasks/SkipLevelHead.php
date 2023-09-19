<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkipLevelHead extends Model
{
    use HasFactory;

    protected $table = 'tSkipLevel';
    protected $primaryKey = "id";
    protected $fillable = [
        'total_score_A',
        'total_score_B',
        'total_score_C',
        'status',
        'period',
        'year',
        'date_posted',
        'evaluator',
        'evaluee',
    ];

    public $timestamps = false;
}
