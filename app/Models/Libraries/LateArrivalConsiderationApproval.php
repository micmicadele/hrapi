<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LateArrivalConsiderationApproval extends Model
{
        use HasFactory;
        protected $connaction = 'sqlsrv';
        protected $table = 'tLBT_4ApprLateArrivalConsideration';
        protected $primaryKey = 'UniqueID';

        protected $fillable = [
                'ApproverID',
                'EmpId',
                'RecordNo',
                'cStatus',
                'ApprLevel',
                'DateForwarded'
        ];

        public $timestamps = false;
}
