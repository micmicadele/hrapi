<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentTypes extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tLBT_Docs';
    protected $primaryKey = 'DocNo';

    protected $fillable = ['DocName', 'DocNo', 'Remarks'];

    protected $casts = [
        'DocName' => 'string',
        'DocNo' => 'string',
    ];

    public $timestamps = false;
}
