<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireHead extends Model
{
    use HasFactory;

    protected $table = 'tbl_questionnaire_head';
    protected $primaryKey = "head_uid";
    protected $fillable = [
        'name',
        'report_type',
        'status'
    ];

    public $timestamps = true;
}
