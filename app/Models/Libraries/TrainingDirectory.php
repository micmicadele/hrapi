<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingDirectory extends Model
{
    use HasFactory;
protected $connection = 'sqlsrv';

    protected $table = 'training_directories';
    protected $primaryKey = "id";
    protected $fillable = [
        'trainor_name',
        'contact_number',
        'specialization',
        'id_presented',
        'id_number',
    ];

    public $timestamps = true;
}
