<?php

namespace App\Models\PayrollExtraction;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TDTRBranch extends Model
{
        use HasFactory;
        protected $connection = 'sqlsrv';

        protected $table = 'tDtrBranch';
        protected $primaryKey = 'uniqueid';

        protected $fillable =
        [
                "empid",
                "in1",
                "out1",
                "in2",
                "out2",
                "trdate",
                'late',
                'ut',
                'otcode',
                'ot',
                'nd',
                'absent',
                'sl',
                'el',
                'vl',
                'bl',
                'pl',
                'ml',
                'sus',
                'ob',
                'wfh',
                'wsus',
                "timeid",
                'hol',
                'pmonth',
                'pyear',
                'Remarks',
                'posted',
                'modified',
                'mcl',
                'in1brcode',
                'out1brcode',
                'in2brcode',
                'out2brcode'
        ];

        public $timestamps = false;
}
