<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovedWFH extends Model
{
        use HasFactory;
        protected $connection = 'sqlsrv';
        protected $table = 'tWFH';
        protected $primaryKey = 'Projcode';


        protected $fillable = [
                'Projcode',
                'trdate',
                'noofday',
                'status',
                'Percentage',
                'Remarks',
                'evaluated',
                'evaluatedRem',
                'hrposted',
                'hrRem',
                'is_deleted'
        ];

        public $timestamps = false;
}
