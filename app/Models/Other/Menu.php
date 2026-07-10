<?php

namespace App\Models\Other;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'hr_user_access_menu';
    protected $primaryKey = 'emp_id';

    protected $fillable = [
        'emp_id',
        'menu_id',
        'division',
        'payfreq',
        'access_level',
        'modified_by',
        'modified_at',
    ];

    public $timestamps = false;
}
