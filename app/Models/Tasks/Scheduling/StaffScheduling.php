<?php

namespace App\Models\Tasks\Scheduling;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffScheduling extends Model
{
    use HasFactory;

    protected $table = 'staff_scheduling';
    protected $primaryKey = 'schedule_id';

    protected $fillable = [];

    public $timestamps = true;
}
