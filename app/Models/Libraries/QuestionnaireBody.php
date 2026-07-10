<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireBody extends Model
{
    use HasFactory;
    protected $table = 'tbl_questionnaire_body';
    protected $primaryKey = "id";
    protected $fillable = [
        'head_uid',
        'order',
        'type',
        'question',
        'options',
        'category',
        'categoryReference',
    ];

    public $timestamps = true;
}
