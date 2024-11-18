<?php

namespace App\Models\Other;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'hr_user_access_menu';

    protected $fillable = [
        'emp_id',
        'menu_id',
        'division',
        'pay_freq',
        'added_by',
        'modified_at',
    ];

    public $timestamps = false;
}
