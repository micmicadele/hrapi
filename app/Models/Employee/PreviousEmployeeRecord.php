<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PreviousEmployeeRecord extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';

    protected $table = 'temployee_prevrec';
    protected $primaryKey = "EmpID";
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'EmpID',
        'Lname',
        'Fname',
        'Mname',
        'SSSNo',
        'TIN',
        'PAGNo',
        'NickN',
        'DOB',
        'POB',
        'HAddr',
        'HTelno',
        'PAddr',
        'PTelno',
        'Email',
        'Sex',
        'Height',
        'Weight',
        'Religion',
        'Citizen',
        'ConPer',
        'ConNum',
        'CStatus',
        'Wname',
        'Division',
        'DivID',
        'Department',
        'DeptID',
        'Positn',
        'eStatus',
        'eRem',
        'dHired',
        'PinCde',
        'LevelID',
        'TimeID',
        'BSalary',
        'CoType',
        'PayFreq',
        'PayCo',
        'ECOLA1',
        'GPtodate',
        'TExempt',
        'NoDep',
        'PAGCON',
        'Suffix',
        'SL',
        'VL',
        'eSSSstat',
        'PhilHealthID',
        'atmAcctNum',
        'eReason',
        'Mother',
        'Father',
        'dateMe',
        'CompanyType',
        'Spouse',
        'JOB',
        'permanency',
        'separatedate',
        'separatereason',
        'EmpIdNew',
        'branchacct',
        'EMailAddress',
        'pagIBIGMP2acctno',
        'PagIBIGMP2',
        'payslippin',
        'leveltype',
        "hunit",
        "hlot",
        "hstreet",
        "hbuilding",
        "hsubd",
        "hregion",
        "hprovince",
        "hcity",
        "hbrgy",
        "punit",
        "plot",
        "pstreet",
        "pbuilding",
        "psubd",
        "pregion",
        "pprovince",
        "pcity",
        "pbrgy",
        "PayrollCutoff",
        'sourceOfRecruitment',
        'dateUpdated',
    ];
    public $timestamps = false;
}
