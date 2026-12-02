<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedOBL extends Model
{
        use HasFactory;
        protected $connection = 'sqlsrv';
        protected $table = 'tLBT_ObLunch';

        protected $primaryKey = 'RecordNo';

        protected $fillable = [
                'RecordNo',
                'EmpID',
                'OBDate',
                'DateFiled',
                'Purpose',
                'Approved1',
                'Approved2',
                'Approved3',
                'Approved4',
                'FinalStatus',
                'Remarks',
                'Cancelled',
                'uid',
                'fowardto',
                'is_deleted'
        ];

        public $timestamps = false;
}
