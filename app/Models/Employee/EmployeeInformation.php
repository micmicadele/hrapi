<?php

namespace App\Models\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeInformation extends Model
{
    use HasFactory;
    protected $table = 'tEmployee';
    protected $primaryKey = "EmpID";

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
    ];
    public $timestamps = false;
}
