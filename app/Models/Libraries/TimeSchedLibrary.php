<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeSchedLibrary extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';

    protected $table = 'lbTimeSched';
    protected $primaryKey = 'timeid';
    public $incrementing = false;
    protected $fillable = [
        'timeid',
        'descript',
        'ndl_out',
        'ndl_in',
        'nd_out',
        'remarks',
        'NextDayLogOut',
        'isFlexi',
        'time_status',
        //monday
        'timein1',
        'timeout1',
        'timein2',
        'timeout2',
        //tuesday
        'timeintue1',
        'timeouttue1',
        'timeintue2',
        'timeouttue2',
        //wednesday
        'timeinwed1',
        'timeoutwed1',
        'timeinwed2',
        'timeoutwed2',
        //thursday
        'timeinthu1',
        'timeoutthu1',
        'timeinthu2',
        'timeoutthu2',
        //friday
        'timeinfri1',
        'timeoutfri1',
        'timeinfri2',
        'timeoutfri2',
        //saturday
        'timeinsat1',
        'timeoutsat1',
        'timeinsat2',
        'timeoutsat2',
        //sunday
        'timeinsun1',
        'timeoutsun1',
        'timeinsun2',
        'timeoutsun2',
    ];

    public $timestamps = false;
}
