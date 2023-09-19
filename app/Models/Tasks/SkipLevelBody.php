<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkipLevelBody extends Model
{
    use HasFactory;

    protected $table = 'tSkipLevelBody';
    protected $primaryKey = "id";
    protected $fillable = [
        'question',
        'question_group',
        'ordinal',
        'A',
        'B',
        'C',
        'skip_level_head_id',
        'empid',
    ];

    public $timestamps = false;
}
