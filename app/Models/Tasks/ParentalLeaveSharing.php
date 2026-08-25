<?php

namespace App\Models\Tasks;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParentalLeaveSharing extends Model
{
    use HasFactory;
    protected $table = 'tbl_parental_leave_sharing';
    protected $primaryKey = 'UniqueID';

    protected $fillable = [
        'employee_id',
        'employee_partner_id',
        'leave_days_shared',
        'year',
        'status',
        'remarks',
        'forward_to',
    ];

    public $timestamps = true;
}
