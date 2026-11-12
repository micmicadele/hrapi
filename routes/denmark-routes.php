<?php

use App\Http\Controllers\Dashboard\AnalyticsCtrl;
use App\Http\Controllers\Employee\CertificatesCtrl;
use App\Http\Controllers\Employee\NonReportingCtrl;
use App\Http\Controllers\Library\ContractualsCtrl;
use App\Http\Controllers\Employee\COECtrl;
use App\Http\Controllers\Employee\DisciplinaryActionCtrl;
use App\Http\Controllers\Employee\EmployeeAwardsAndRecogCtrl;
use App\Http\Controllers\Employee\EmployeeInformationCtrl;
use App\Http\Controllers\Employee\EmploymentRecordsCtrl;
use App\Http\Controllers\Employee\EmployeeSalaryEntryCtrl;
use App\Http\Controllers\Employee\EmployeeStatusCtrl;
use App\Http\Controllers\Employee\EntryInterviewCtrl;
use App\Http\Controllers\Employee\ExitInterviewCtrl;
use App\Http\Controllers\Employee\ScheduledLeaveCtrl;
use App\Http\Controllers\Employee\SuspensionEntryCtrl;
use App\Http\Controllers\Employee\TemporaryBranchAssignmentCtrl;
use App\Http\Controllers\Employee\TimeLogsCtrl;
use App\Http\Controllers\Employee\TrainingBondCtrl;
use App\Http\Controllers\Library\AccidentTypeCtrl;
use App\Http\Controllers\Library\DepartmentCtrl;
use App\Http\Controllers\Library\DivisionCtrl;
use App\Http\Controllers\Library\LogsEncoderCtrl;
use App\Http\Controllers\Library\QuestionnaireLibraryCtrl;
use App\Http\Controllers\Other\PayrollCustomCtrl;
use App\Http\Controllers\Tasks\ApplicantCtrl;
use App\Http\Controllers\Library\HolidayCtrl;
use App\Http\Controllers\Library\JobClassCtrl;
use App\Http\Controllers\Library\LeaveLedgerCtrl;
use App\Http\Controllers\Library\PayingCompanyCtrl;
use App\Http\Controllers\Library\PositionCtrl;
use App\Http\Controllers\Library\SSSCtrl;
use App\Http\Controllers\Library\TimeSchedCtrl;
use App\Http\Controllers\Library\TrainingDirectoryCtrl;
use App\Http\Controllers\Library\WorkSuspensionCtrl;
use App\Http\Controllers\Other\LibraryCtrl;
use App\Http\Controllers\Other\LoDAPI\EmployeeDataTransferCtrl;
use App\Http\Controllers\Other\MenuCreatorCtrl;
use App\Http\Controllers\Other\NotificationsCtrl;
use App\Http\Controllers\Other\PHGeoCode\PhilGeoCodeCtrl;
use App\Http\Controllers\Other\QrCode\QrCodeController;
use App\Http\Controllers\Payroll\AttendanceSummaryCtrl;
use App\Http\Controllers\Payroll\ThirteenthMonthAttendance;
use App\Http\Controllers\Reports\AdvancesLedgerCtrl;
use App\Http\Controllers\Reports\AwardsCtrl;
use App\Http\Controllers\Reports\EmployeeInformationExtractorCtrl;
use App\Http\Controllers\Reports\LoanLedgerCtrl;
use App\Http\Controllers\Reports\OvertimeAuthorizationCtrl;
use App\Http\Controllers\Reports\PayslipCtrl;
use App\Http\Controllers\Reports\WAIRCtrl;
use App\Http\Controllers\Tasks\AcknowledgementLetterCtrl;
use App\Http\Controllers\Tasks\APECtrl;
use App\Http\Controllers\Tasks\BoxToolsCtrl;
use App\Http\Controllers\Tasks\CalamityFundCtrl;
use App\Http\Controllers\Tasks\EmployeeEnrollmentCtrl;
use App\Http\Controllers\Tasks\EvalMonitoringCtrl;
use App\Http\Controllers\Tasks\EventEvaluationCtrl;
use App\Http\Controllers\Tasks\LVOBOTWFHCtrl;
use App\Http\Controllers\Tasks\ManpowerRequestCtrl;
use App\Http\Controllers\Tasks\OrganizationalChartCtrl;
use App\Http\Controllers\Tasks\PayrollAdjustmentCtrl;
use App\Http\Controllers\Tasks\SkeletalScheduleCtrl;
use App\Http\Controllers\Tasks\SkipLevelCtrl;
use App\Http\Controllers\Tasks\StaffSchedulingCtrl;
use App\Http\Controllers\Tasks\StaffToSupCtrl;
use App\Http\Controllers\Tasks\TimeLogsExtractorCtrl;
use App\Http\Controllers\Tasks\TrainingAndEvaluation;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Http\Controllers\Library\EarlyDismissalController;
use App\Http\Controllers\Library\RetroactiveDateCtrl;
use App\Http\Controllers\Payroll\ProRateComputationCtrl;
use App\Http\Controllers\Reports\HealthDeclarationCtrl;
use App\Http\Controllers\Reports\PayrollAdjustmentsCtrl;
use App\Http\Controllers\Reports\TimeAdjustmentReportCtrl;
use App\Http\Controllers\Reports\TimeAdjustmentsCtrl;
use App\Http\Controllers\Tasks\DocumentUploadCtrl;
use App\Http\Controllers\Tasks\ELExemptController;
use App\Http\Controllers\Tasks\LateArrivalCtrl;
use App\Http\Controllers\Tasks\ParentalLeaveSharingCtrl;
use Illuminate\Support\Facades\Route;

// Get Menu
Route::group(
    ['prefix' => 'init'],
    function () {
        Route::get('/getUAC/{empid}', [MenuCreatorCtrl::class, 'show']);
        Route::get('/showAssignedUAC/{empid}', [MenuCreatorCtrl::class, 'UACShow']);
        Route::post('/setUAC', [MenuCreatorCtrl::class, 'store']);

        // dashboards
        Route::group(
            ['prefix' => '/dashboard'],
            function () {
                Route::get('/retention/{year}', [AnalyticsCtrl::class, 'fetchRetentionRate']);
                Route::get('/{year}', [AnalyticsCtrl::class, 'fetchHRAnalytics']);
                Route::post('/fetch-ee-info', [AnalyticsCtrl::class, 'fetchEEInformation']);
            }
        );
    }
);

Route::group(
    ['prefix' => 'dashboard'],
    function () {
        Route::get('/my-performance-comparison', [AnalyticsCtrl::class, 'myPerformanceComparison']);
    }
);

//COE
Route::group(
    ['prefix' => 'employee/coe-application'],
    function () {
        Route::get('/', [COECtrl::class, 'index']);
        Route::get('/{id}', [COECtrl::class, 'show']);
        Route::get('/requestor/{id}', [COECtrl::class, 'getCoeByRequestor']);
        Route::get('/print/{id}/{empid}', [COECtrl::class, 'printCoe']);
        Route::post('/print', [COECtrl::class, 'printCoePost']);
        Route::post('/save', [COECtrl::class, 'store']);
        Route::patch('/update/{id}', [COECtrl::class, 'update']);
        Route::patch('/approval', [COECtrl::class, 'updateApproval']);
        Route::post('/batch-approval', [COECtrl::class, 'approveCOE']);
        Route::get('/for-approval/{empid}', [COECtrl::class, 'getForApproval']);
    }
);

//Certificate
Route::group(
    ['prefix' => 'employee/certificate'],
    function () {
        Route::get('/{year}/{empid}', [CertificatesCtrl::class, 'index']);
        Route::get('/print/{event_id}/{empid}', [CertificatesCtrl::class, 'print']);
        Route::post('/print', [CertificatesCtrl::class, 'printPost']);
    }
);

//Employee Info Sheet
Route::group(
    ['prefix' => 'employee/information-sheet'],
    function () {
        Route::get('/get-contribution-status/{EmpID}', [EmployeeInformationCtrl::class, 'getContriStatus']);
        Route::get('/fetch-non-hr-data/{EmpID}', [EmployeeInformationCtrl::class, 'dataForNonHR']);
        Route::get('/get-requests-for-email', [EmployeeInformationCtrl::class, 'getEmailRequests']);
        Route::get('/show/{EmpID}/{HrID}', [EmployeeInformationCtrl::class, 'show']);
        Route::get('/last-emp-id', [EmployeeInformationCtrl::class, 'getLatestEmployeeID']);
        Route::get('/', [EmployeeInformationCtrl::class, 'index']);
        Route::post('/job-classification/upload-excel-file', [EmployeeInformationCtrl::class, 'updateJobClassification']);
        Route::post('/extract-information-sheet', [EmployeeInformationCtrl::class, 'extractEmployeeInformation']);
        Route::post('/reset-password', [EmployeeInformationCtrl::class, 'resetPassword']);
        Route::post('/upload-image', [EmployeeInformationCtrl::class, 'saveImage']);
        Route::post('/set-email', [EmployeeInformationCtrl::class, 'setEmail']);
        Route::post('/store', [EmployeeInformationCtrl::class, 'store']);
        Route::patch('/change-contribution-status/{EmpID}', [EmployeeInformationCtrl::class, 'changeContriStatus']);
        Route::patch('/update/{EmpID}', [EmployeeInformationCtrl::class, 'update']);
    }
);

//Employee Records
Route::group(
    ['prefix' => 'employee/records'],
    function () {
        Route::get('/get-dashboard/{EmpID}/{UserID}', [EmploymentRecordsCtrl::class, 'index']);
        Route::get('/print/{EmpID}/{UserID}', [EmploymentRecordsCtrl::class, 'print']);
        Route::get('/show/{EmpID}', [EmploymentRecordsCtrl::class, 'show']);
        Route::post('/print', [EmploymentRecordsCtrl::class, 'printPost']);
        Route::post('/save', [EmploymentRecordsCtrl::class, 'store']);
        Route::post('/upload-excel-file', [EmploymentRecordsCtrl::class, 'uploadRecords']);
        Route::delete('/delete/{id}/{UserID}', [EmploymentRecordsCtrl::class, 'destroy']);
    }
);

//Employee awards
Route::group(
    ['prefix' => 'employee/awards-and-recognition'],
    function () {
        Route::get('/{EmpID}', [EmployeeAwardsAndRecogCtrl::class, 'index']);
        Route::post('/save', [EmployeeAwardsAndRecogCtrl::class, 'store']);
        Route::post('/upload-excel-file', [EmployeeAwardsAndRecogCtrl::class, 'uploadRecords']);
        Route::delete('/delete/{id}/{UserID}', [EmployeeAwardsAndRecogCtrl::class, 'destroy']);
    }
);

//Employee Info Sheet
Route::group(
    ['prefix' => 'employee/status'],
    function () {
        Route::get('/show/status/details/{uid}', [EmployeeStatusCtrl::class, 'show']);
        Route::get('/{month}/{year}', [EmployeeStatusCtrl::class, 'index']);
        Route::post('/save', [EmployeeStatusCtrl::class, 'save']);
        Route::patch('/cancel/{uid}', [EmployeeStatusCtrl::class, 'deleteRow']);
    }
);

//Employee Info Sheet
Route::group(
    ['prefix' => 'employee/salary-information'],
    function () {
        Route::get('/', [EmployeeSalaryEntryCtrl::class, 'index']);
        Route::get('/view/{EmpID}', [EmployeeSalaryEntryCtrl::class, 'viewInfo']);
        Route::get('/edit/{EmpID}', [EmployeeSalaryEntryCtrl::class, 'show']);
        Route::post('/upload-excel-file', [EmployeeSalaryEntryCtrl::class, 'uploadRecords']);
        Route::patch('/update/{EmpID}', [EmployeeSalaryEntryCtrl::class, 'update']);
    }
);

//Entry Interview
Route::group(
    ['prefix' => 'employee/entry-interview'],
    function () {
        Route::get('/', [EntryInterviewCtrl::class, 'index']);
        Route::get('/show/{headid}/{empid}', [EntryInterviewCtrl::class, 'show']);
        Route::get('/print/{headid}', [EntryInterviewCtrl::class, 'print']);
        Route::post('/print', [EntryInterviewCtrl::class, 'printPost']);
        Route::get('/tagInterviewAsFinished/{headid}/{empid}', [EntryInterviewCtrl::class, 'tagInterviewAsFinished']);
        Route::post('/save', [EntryInterviewCtrl::class, 'store']);
        Route::patch('/update/{headid}', [EntryInterviewCtrl::class, 'update']);
        Route::patch('/setInterview/{headid}', [EntryInterviewCtrl::class, 'setInterview']);
    }
);

//Exit Interview
Route::group(
    ['prefix' => 'employee/exit-interview'],
    function () {
        Route::get('/posted-interviews/{EmpID}', [ExitInterviewCtrl::class, 'getPostedExitInterviews']);
        Route::get('/{year}', [ExitInterviewCtrl::class, 'index']);
        Route::get('/tagInterviewAsFinished/{headid}/{empid}', [ExitInterviewCtrl::class, 'tagInterviewAsFinished']);
        Route::get('/show/{headid}/{empid}', [ExitInterviewCtrl::class, 'show']);
        Route::post('/mark-interviews-as-read', [ExitInterviewCtrl::class, 'markInterviewAsRead']);
        Route::post('/print-summary-report', [ExitInterviewCtrl::class, 'getSummaryReportOfReasons']);
        Route::post('/print-blank', [ExitInterviewCtrl::class, 'printBlank']);
        Route::post('/print', [ExitInterviewCtrl::class, 'print']);
        Route::patch('/update/{headid}', [ExitInterviewCtrl::class, 'update']);
        Route::patch('/setInterview/{headid}', [ExitInterviewCtrl::class, 'setInterview']);
    }
);

//Suspension Entry
Route::group(
    ['prefix' => 'employee/suspension-entry'],
    function () {
        Route::get('/extract-rendered-suspensions/{UniqueId}', [SuspensionEntryCtrl::class, 'extractRenderedDates']);
        Route::get('/unrendered-suspensions/{empid}', [SuspensionEntryCtrl::class, 'fetchUnrenderedSuspensions']);
        Route::get('/for-approval-staff/{empid}', [SuspensionEntryCtrl::class, 'hrStaffNotif']);
        Route::get('/employees-with-violations', [SuspensionEntryCtrl::class, 'getEmployeesWithViolation']);
        Route::get('/fetch-suspensions/{EmpID}', [SuspensionEntryCtrl::class, 'getViolationOfEmployee']);
        Route::get('/removal-requests/{empid}', [SuspensionEntryCtrl::class, 'showForApproval']);
        Route::get('/for-approval/{empid}', [SuspensionEntryCtrl::class, 'forApproval']);
        Route::get('/details/{headuid}', [SuspensionEntryCtrl::class, 'getSuspensionDetails']);
        Route::get('/non-hr/{empid}', [SuspensionEntryCtrl::class, 'getSusAppr']);
        Route::get('/', [SuspensionEntryCtrl::class, 'index']);
        Route::post('/extract-unrendered-suspensions', [SuspensionEntryCtrl::class, 'extractUnrenderedDates']);
        Route::post('/remove-suspension-date', [SuspensionEntryCtrl::class, 'removeSusDate']);
        Route::post('/tag-suspension/{id}', [SuspensionEntryCtrl::class, 'tagSuspension']);
        Route::post('/approve-requests', [SuspensionEntryCtrl::class, 'approveRemovalOfSuspension']);
        Route::post('/save-suspensions', [SuspensionEntryCtrl::class, 'store']);
        Route::patch('/mark-as-read', [SuspensionEntryCtrl::class, 'markHrStaffNotifAsRead']);
        Route::patch('/approve', [SuspensionEntryCtrl::class, 'approveSuspensionEntry']);
    }
);

//DA
Route::group(
    ['prefix' => 'employee/disciplinary-action'],
    function () {
        Route::get('/details/summary/{empid}/{cancelled}', [DisciplinaryActionCtrl::class, 'fetchEmployeeDAList']);
        Route::get('/summary-report/{EmpID}/{start_date}/{end_date}', [DisciplinaryActionCtrl::class, 'summaryOfViolations']);
        Route::get('/details/{vid}/{vdate}/{empid}', [DisciplinaryActionCtrl::class, 'getPreviousViolations']);
        Route::get('/print/{id}/{UserID}', [DisciplinaryActionCtrl::class, 'printViolation']);
        Route::get('/show-da/{id}', [DisciplinaryActionCtrl::class, 'show']);
        Route::get('/fetch/{EmpID}', [DisciplinaryActionCtrl::class, 'getEmployeeViolations']);
        Route::get('/{year}', [DisciplinaryActionCtrl::class, 'index']);
        Route::post('/extract-filings', [DisciplinaryActionCtrl::class, 'getFiledApplications']);
        Route::post('/save-da', [DisciplinaryActionCtrl::class, 'store']);
        Route::post('/extract', [DisciplinaryActionCtrl::class, 'extractForDA']);
        Route::post('/print', [DisciplinaryActionCtrl::class, 'printForDA']);
        Route::patch('/update/{id}', [DisciplinaryActionCtrl::class, 'update']);
    }
);

//branch assignment
Route::group(
    ['prefix' => 'employee/temporary-branch-assignment'],
    function () {
        Route::get('/hr/{year}', [TemporaryBranchAssignmentCtrl::class, 'getDataHR']);
        Route::get('/non-hr/{year}/{UserID}', [TemporaryBranchAssignmentCtrl::class, 'getDataNonHR']);
        Route::get('/show/{id}', [TemporaryBranchAssignmentCtrl::class, 'show']);
        Route::post('/save', [TemporaryBranchAssignmentCtrl::class, 'store']);
        Route::patch('/update/{id}', [TemporaryBranchAssignmentCtrl::class, 'update']);
        Route::patch('/tag-data/{id}/{end_date}', [TemporaryBranchAssignmentCtrl::class, 'tagAsDone']);
        Route::delete('/delete/{id}', [TemporaryBranchAssignmentCtrl::class, 'destroy']);
    }
);

//branch assignment
Route::group(
    ['prefix' => 'employee/training-certificates'],
    function () {
        Route::get('/{year}/{empid}', [CertificatesCtrl::class, 'index']);
        Route::get('/print/{event_id}/{empid}', [CertificatesCtrl::class, 'print']);
        Route::post('/print', [CertificatesCtrl::class, 'printPost']);
    }
);

//schedule
Route::group(
    ['prefix' => 'employee/scheduled-leave'],
    function () {
        Route::get('/get-employee-schedules/{UserID}/{year}', [ScheduledLeaveCtrl::class, 'getLeaveSchedules']);
        Route::get('/get-employee-details/{EmpID}/{year}', [ScheduledLeaveCtrl::class, 'getEmployeeDetails']);
        Route::get('/print/{EmpID}/{year}', [ScheduledLeaveCtrl::class, 'printScheduledLeave']);
        Route::post('/print', [ScheduledLeaveCtrl::class, 'printScheduledLeavePost']);
        Route::get('/get-dashboard/{EmpID}/{year}', [ScheduledLeaveCtrl::class, 'index']);
        Route::get('/show-details/{id}', [ScheduledLeaveCtrl::class, 'show']);
        Route::get('/for-approval/{EmpID}', [ScheduledLeaveCtrl::class, 'forApproval']);
        Route::post('/save', [ScheduledLeaveCtrl::class, 'store']);
        Route::post('/compute', [ScheduledLeaveCtrl::class, 'computeCredits']);
        Route::patch('/update/{id}', [ScheduledLeaveCtrl::class, 'update']);
        // Route::delete('/delete-schedule/{id}', [ScheduledLeaveCtrl::class, 'delete']);
        Route::patch('/approve', [ScheduledLeaveCtrl::class, 'approveSchedLeaveRequest']);
    }
);

//pro rate
Route::group(
    ['prefix' => 'employee/pro-rate'],
    function () {
        Route::post('/remove-data', [ProRateComputationCtrl::class, 'removeProRate']);
        Route::post('/upload-excel', [ProRateComputationCtrl::class, 'extractExcelFile']);
        Route::post('/dashboard', [ProRateComputationCtrl::class, 'index']);
        Route::post('/print', [ProRateComputationCtrl::class, 'printDetails']);
        Route::post('/fetch', [ProRateComputationCtrl::class, 'fetchEmployeeDetails']);
        Route::post('/save', [ProRateComputationCtrl::class, 'store']);
        Route::post('/show', [ProRateComputationCtrl::class, 'show']);
    }
);

//non reporting
Route::group(
    ['prefix' => 'employee/non-reporting'],
    function () {
        Route::post('/print-memorandum', [NonReportingCtrl::class, 'printMemo']);
        Route::post('/cancel-notice', [NonReportingCtrl::class, 'cancelNotice']);
        Route::post('/fetch-details', [NonReportingCtrl::class, 'fetchDetails']);
        Route::post('/save-details', [NonReportingCtrl::class, 'saveData']);
        Route::post('/approve', [NonReportingCtrl::class, 'approveNonReporting']);
        Route::post('/extract', [NonReportingCtrl::class, 'getNonReporting']);
        Route::get('/for-approval/{empid}', [NonReportingCtrl::class, 'getForApproval']);
        Route::get('/dashboard', [NonReportingCtrl::class, 'getProfiled']);
    }
);

//leave supp docs
Route::group(
    ['prefix' => 'employee/leave-supporting-documents'],
    function () {
        Route::post('/save', [DocumentUploadCtrl::class, 'store']);
        Route::get('/dashboard/{empid}/{is_hr}', [DocumentUploadCtrl::class, 'getUploadedDocuments']);
        Route::get('/doc-types', [DocumentUploadCtrl::class, 'getDocumentTypes']);
    }
);

// Leave ledger
Route::group(
    ['prefix' => 'reports/leave-ledger'],
    function () {
        Route::get('/get-leave-details/{year}', [HelpersCtrl::class, 'extractLeaveDetails']);
        Route::get('/for-approval/{empid}', [LeaveLedgerCtrl::class, 'getForApproval']);
        Route::get('/{EmpID}/{year}', [LeaveLedgerCtrl::class, 'show']);
        Route::post('/upload-audited-and-finalized-leave-report', [LeaveLedgerCtrl::class, 'uploadAuditedLeaveCredits']);
        Route::post('/generate-finalized-leave-report/{type}', [LeaveLedgerCtrl::class, 'getPaidLeave']);
        Route::post('/generate-all-ee-credits', [LeaveLedgerCtrl::class, 'getLeaveCreditsOfAllEmployees']);
        Route::post('/generate-new-ee-credits', [LeaveLedgerCtrl::class, 'getLeaveCreditsOnDateRange']);
        Route::post('/edit-leave-credits', [LeaveLedgerCtrl::class, 'editLeaveCredits']);
        Route::post('/fetch-filed-leave', [LeaveLedgerCtrl::class, 'getLeaveDetails']);
        Route::post('/fetch-all', [LeaveLedgerCtrl::class, 'index']);
        Route::post('/approve', [LeaveLedgerCtrl::class, 'approveEditOfLeaveCredits']);
    }
);


// advances ledger
Route::group(
    ['prefix' => 'reports/advances'],
    function () {
        Route::get('get-advances-list', [AdvancesLedgerCtrl::class, "getAdvancesLibrary"]);
        Route::get('get-advances/{EmpID}/{userID}', [AdvancesLedgerCtrl::class, 'getAdvances']);
        Route::post('save', [AdvancesLedgerCtrl::class, 'save']);
        Route::post('print-advances', [AdvancesLedgerCtrl::class, 'printAdvancesPost']);
        Route::get('print-advances/{advances_id}/{employee_id}/{user_id}', [AdvancesLedgerCtrl::class, 'printAdvances']);
    }
);

// Leave ledger
Route::group(
    ['prefix' => 'reports/loans'],
    function () {
        Route::post('/print-loan', [LoanLedgerCtrl::class, 'printLoanPost']);
        Route::get('/print-loan/{loan_id}/{employee_id}/{user_id}', [LoanLedgerCtrl::class, 'printLoan']);
        Route::get('/fetch-loan/{loan_id}/{employee_id}', [LoanLedgerCtrl::class, 'show']);
        Route::get('/get-loans/{EmpID}', [LoanLedgerCtrl::class, 'getLoans']);
        Route::post('/save-loan', [LoanLedgerCtrl::class, 'store']);
        Route::patch('/update-loan/{loan_id}', [LoanLedgerCtrl::class, 'update']);
        Route::delete('/delete-loan/{loan_id}', [LoanLedgerCtrl::class, 'delete']);
    }
);

// Employee Extractor
Route::group(
    ['prefix' => 'reports/employee-information-extractor'],
    function () {
        Route::get('/', [EmployeeInformationExtractorCtrl::class, 'index']);
        Route::post('/', [EmployeeInformationExtractorCtrl::class, 'store']);
    }
);

// PerEmp Finalized DTR
Route::group(
    ['prefix' => 'reports/finalized-dtr'],
    function () {
        Route::post('/print-range', [TimeLogsCtrl::class, 'printRange']);
        Route::post('/get-cutoff', [TimeLogsCtrl::class, 'getCutOff']);
        Route::post('/print-all', [TimeLogsCtrl::class, 'printAllLogs']);
        Route::post('/print', [TimeLogsCtrl::class, 'printLogs']);
    }
);

// awards
Route::group(
    ['prefix' => 'reports/awards'],
    function () {
        Route::get('/best-in-attendance/{quarter}/{year}/{brcode}/{UserID}', [AwardsCtrl::class, 'extractBestInAttendance']);
        Route::get('/service-year-awardees/{year}/{UserID}', [AwardsCtrl::class, 'getServiceYearAwardees']);
        Route::get('/birthday-celebrants/{month}/{UserID}', [AwardsCtrl::class, 'getBirthdayCelebrants']);
    }
);

Route::group(
    ['prefix' => 'reports/health-declaration'],
    function () {
        Route::post('/extract', [HealthDeclarationCtrl::class, 'fetchData']);
        Route::post('/print', [HealthDeclarationCtrl::class, 'printHealthDeclaration']);
    }
);

Route::group(
    ['prefix' => 'reports/payroll-adjustment'],
    function () {
        Route::post('/extract', [PayrollAdjustmentsCtrl::class, 'extractData']);
    }
);

Route::group(
    ['prefix' => 'reports/time-adjustment'],
    function () {
        Route::post('fetch-logs', [TimeAdjustmentsCtrl::class, 'fetchLogs']);
        Route::post('/extract', [TimeAdjustmentReportCtrl::class, 'extractData']);
        Route::post('/delete', [TimeAdjustmentsCtrl::class, 'removeFiledApplication']);
        Route::post('/print', [TimeAdjustmentReportCtrl::class, 'printTimeAdjustment']);
        Route::post('/save', [TimeAdjustmentsCtrl::class, 'saveTimeAdjustment']);
    }
);

//lvobotwfh monitoring
Route::group(
    ['prefix' => 'reports/lvobotwfh-monitoring'],
    function () {
        Route::get('/print-filed-obt/{recordNo}/{UserID}', [LVOBOTWFHCtrl::class, 'printOBForm']);
        Route::get('/print-filed-lvobotwfh/{params}', [LVOBOTWFHCtrl::class, 'print']);
        Route::get('/get-employee-list/{UserID}', [LVOBOTWFHCtrl::class, 'getEmployees']);
        Route::post('/remove-filed-lvobotwfh', [LVOBOTWFHCtrl::class, 'delete']);
        Route::post('/fetch-filed-lvobotwfh', [LVOBOTWFHCtrl::class, 'fetchFiledApplication']);
        Route::post('/get-filed-lvobotwfh', [LVOBOTWFHCtrl::class, 'show']);
        Route::post('/check-for-violation', [LVOBOTWFHCtrl::class, 'checkIfForDA']);
        Route::post('/save-manual-filing', [LVOBOTWFHCtrl::class, 'saveFiledApplication']);
        Route::post('/set-arrival-date', [LVOBOTWFHCtrl::class, 'setOBArrivalDate']);
        Route::post('/forward-filing', [LVOBOTWFHCtrl::class, 'forwardFiling']);
        Route::post('/review-filing', [LVOBOTWFHCtrl::class, 'checkIfDataIsValid']);
    }
);


//payslip (posted)
Route::group(
    ['prefix' => 'reports/payslip'],
    function () {
        Route::get('/print-individual/{month}/{year}/{empid}/{UserID}/{type}', [PayslipCtrl::class, 'printPaySlip']);
        Route::get('/print-batch/{month}/{year}/{division}/{pay_freq}/{UserID}', [PayslipCtrl::class, 'printBatchPaySlip']);
        Route::post('/cutoffs', [PayslipCtrl::class, 'getIndividualPayrollCutoffs']);
        Route::post('/send-email/{month}/{year}', [PayslipCtrl::class, 'sendEmail']);
    }
);

//ot (overtime authorization)
Route::group(
    ['prefix' => 'reports/overtime-authorization'],
    function () {
        Route::post('/extract', [OvertimeAuthorizationCtrl::class, 'extractOvertimePost']);
        Route::post('/print', [OvertimeAuthorizationCtrl::class, 'printOvertimeAuthorizationPost']);
        Route::get('/extract/{params}', [OvertimeAuthorizationCtrl::class, 'extractOvertime']);
        Route::get('/print/{params}', [OvertimeAuthorizationCtrl::class, 'printOvertimeAuthorization']);
    }
);

//wair
Route::group(
    ['prefix' => 'reports/work-accident-report'],
    function () {
        Route::get('/print-wair-form/{id}', [WAIRCtrl::class, 'printWAIRForm']);
        Route::get('/print-wair-employees/{id}', [WAIRCtrl::class, 'printWAIREmployees']);
        Route::post('/print-wair-form', [WAIRCtrl::class, 'printWAIRFormPost']);
        Route::post('/print-wair-employees', [WAIRCtrl::class, 'printWAIREmployeesPost']);

        Route::get('/show/{id}', [WAIRCtrl::class, 'show']);
        Route::get('/year-{year}', [WAIRCtrl::class, 'index']);
        Route::delete('/delete/{id}', [WAIRCtrl::class, 'delete']);
        Route::post('/save', [WAIRCtrl::class, 'store']);
        // fetch
        Route::get('/accident-types/{type}', [WAIRCtrl::class, 'getAccidentTypes']);
        Route::get('/personnels', [WAIRCtrl::class, 'getPersonnels']);
        Route::get('/employees', [WAIRCtrl::class, 'getEmployees']);
        Route::get('/personnel-involved-count/{id}', [WAIRCtrl::class, 'getPersonnelInvolvedCount']);
        // test
        Route::get('/test/{empid}', [WAIRCtrl::class, 'getTimeSchedOfEmployee']);
    }
);

//
Route::group(
    ['prefix' => 'tasks/staff-scheduling'],
    function () {
        Route::get('/print-schedule/{id}/{UserID}', [StaffSchedulingCtrl::class, 'printSchedule']);
        Route::post('/print-schedule', [StaffSchedulingCtrl::class, 'printSchedulePost']);
        Route::get('/branches/{UserID}/{is_hr}', [StaffSchedulingCtrl::class, 'getBranchAccess']);
        Route::get('/get-all/{UserID}/{is_hr}', [StaffSchedulingCtrl::class, 'index']);
        Route::get('/for-approval/{empid}', [StaffSchedulingCtrl::class, 'forApproval']);
        Route::get('/set-time-id/{id}', [StaffSchedulingCtrl::class, 'setTimeID']);
        Route::get('/view/{id}', [StaffSchedulingCtrl::class, 'show']);
        Route::post('/generate-schedule', [StaffSchedulingCtrl::class, 'generateSchedule']);
        Route::post('/branch/employees', [LibraryCtrl::class, 'getEmployeesByBranch']);
        Route::post('/delete', [StaffSchedulingCtrl::class, 'delete']);
        Route::post('/save', [StaffSchedulingCtrl::class, 'store']);
        Route::patch('/update/{id}', [StaffSchedulingCtrl::class, 'update']);
        Route::patch('/approve', [StaffSchedulingCtrl::class, 'approveSchedule']);
    }
);

//mrf
Route::group(
    ['prefix' => 'tasks/mrf'],
    function () {
        Route::get('/requests-for-tech-assessments', [ManpowerRequestCtrl::class, 'getRequestsForAssessment']);
        Route::get('/approve/{mrf_no}', [ManpowerRequestCtrl::class, 'approveMRF']);
        Route::get('/requestor/{id}', [ManpowerRequestCtrl::class, 'getManpowerRequestByRequestor']);
        // start
        Route::get('/department-list/{division}', [ManpowerRequestCtrl::class, 'getDepartments']);
        Route::get('/branch-list/{company}', [ManpowerRequestCtrl::class, 'getBranches']);
        Route::get('/company-list', [ManpowerRequestCtrl::class, 'getCompanies']);
        //   end
        Route::get('/print-jd/{id}/{posid}', [ManpowerRequestCtrl::class, 'printJobDescription']);
        Route::get('/print/{id}', [ManpowerRequestCtrl::class, 'printManpowerRequest']);
        Route::post('/print', [ManpowerRequestCtrl::class, 'printManpowerRequestPost']);
        Route::get('/for-pool', [ManpowerRequestCtrl::class, 'getApplicantsPool']);
        Route::get('/{id}', [ManpowerRequestCtrl::class, 'show']);
        Route::get('/', [ManpowerRequestCtrl::class, 'index']);

        Route::post('/extract-charts-and-graph-data', [ManpowerRequestCtrl::class, 'fetchChartData']);
        Route::post('/extract-application-excel', [ManpowerRequestCtrl::class, 'uploadApplicants']);
        Route::post('/tag-requests-as-done', [ManpowerRequestCtrl::class, 'tagRequestAsDone']);
        Route::post('/extract-positions', [ManpowerRequestCtrl::class, 'getPositions']);
        Route::post('/extract-excel', [ManpowerRequestCtrl::class, 'uploadMRFExcel']);
        Route::post('/move-to-mrf', [ManpowerRequestCtrl::class, 'addApplicantToNewMRF']);
        Route::post('/generate', [ManpowerRequestCtrl::class, 'generateExcel']);
        Route::post('/save', [ManpowerRequestCtrl::class, 'store']);
        Route::patch('/delete/{id}', [ManpowerRequestCtrl::class, 'destroy']);
        Route::patch('/update/{id}', [ManpowerRequestCtrl::class, 'update']);
    }
);


//late arrival
Route::group(
    ['prefix' => 'tasks/late-arrival'],
    function () {
        Route::get('/dashboard', [LateArrivalCtrl::class, 'showDashboard']);
    }
);

//applicant monitoring
Route::resource('tasks/applicants', ApplicantCtrl::class);

//el exemption
Route::group(
    ['prefix' => 'tasks/el-exemption'],
    function () {
        Route::get('/show/{id}', [ELExemptController::class, 'show']);
        Route::get('/', [ELExemptController::class, 'index']);
        Route::post('/save', [ELExemptController::class, 'store']);
        Route::patch('/cancel/{id}/{UserID}', [ELExemptController::class, 'cancel']);
    }
);

//AL
Route::group(
    ['prefix' => 'tasks/acknowledgement-letter'],
    function () {
        Route::get('/employees/resigned', [AcknowledgementLetterCtrl::class, 'getResignedEmployees']);
        Route::post('/generate-summary-of-accountability-forms', [AcknowledgementLetterCtrl::class, 'printAccountabilityForms']);
        Route::post('/generate-clearance-forms', [AcknowledgementLetterCtrl::class, 'printClearanceForms']);
        Route::post('/print', [AcknowledgementLetterCtrl::class, 'printAL']);
    }
);

//cfd
Route::group(
    ['prefix' => 'tasks/cfd'],
    function () {
        Route::get('/', [CalamityFundCtrl::class, 'index']);
        Route::get('/enrollment', [CalamityFundCtrl::class, 'enrollmentIndex']);
        Route::get('/enrollment/employees', [CalamityFundCtrl::class, 'getEnrollmentEmployees']);
        Route::get('/enrollment/employee/{empid}', [CalamityFundCtrl::class, 'getEnrollmentEmployee']);
        Route::get('/enrollment/status/{empid}', [CalamityFundCtrl::class, 'getEnrollmentStatus']);
        Route::get('/enrollment/verifier', [CalamityFundCtrl::class, 'getEnrollmentVerifier']);
        Route::get('/enrollment/verifier/assignments', [CalamityFundCtrl::class, 'getEnrollmentVerifierAssignments']);
        Route::patch('/enrollment/verifier', [CalamityFundCtrl::class, 'updateEnrollmentVerifier']);
        Route::patch('/enrollment/verifier/assignments/{id}/status', [CalamityFundCtrl::class, 'updateEnrollmentVerifierAssignmentStatus']);
        Route::get('/enrollment/for-approval/{empid}', [CalamityFundCtrl::class, 'enrollmentForApproval']);
        Route::get('/enrollment/requestor/{empid}', [CalamityFundCtrl::class, 'getEnrollment']);
        Route::get('/enrollment/show/{id}', [CalamityFundCtrl::class, 'showEnrollment']);
        Route::get('/enrollment/current/{empid}', [CalamityFundCtrl::class, 'currentEnrollment']);
        Route::post('/enrollment/update-request', [CalamityFundCtrl::class, 'storeEnrollmentUpdate']);
        Route::post('/enrollment/save', [CalamityFundCtrl::class, 'storeEnrollment']);
        Route::patch('/enrollment/approve', [CalamityFundCtrl::class, 'approveEnrollmentRequest']);
        Route::get('/members', [CalamityFundCtrl::class, 'getCFDMembers']);
        Route::get('/for-approval/{empid}', [CalamityFundCtrl::class, 'forApproval']);
        Route::get('/requestor/{empid}', [CalamityFundCtrl::class, 'getCFD']);
        Route::get('/check-if-member/{empid}', [CalamityFundCtrl::class, 'checkIfCFDMember']);
        Route::get('/print-extracted-data/{type}/{year}/{UserID}', [CalamityFundCtrl::class, 'printExtractedData']);
        Route::post('/print-extracted-data', [CalamityFundCtrl::class, 'printExtractedDataPost']);
        Route::post('/save', [CalamityFundCtrl::class, 'store']);
        Route::patch('/approve', [CalamityFundCtrl::class, 'approveCFDRequest']);
    }
);

//applicant
Route::group(
    ['prefix' => 'tasks/applicant-monitoring'],
    function () {
        Route::get('/applicant/{id}', [ApplicantCtrl::class, 'show']);
        Route::get('/print/{id}', [ApplicantCtrl::class, 'print']);
        Route::post('/print', [ApplicantCtrl::class, 'printPost']);
        Route::get('/{mrfID}', [ApplicantCtrl::class, 'index']);
        Route::post('/tag-interview-result', [ApplicantCtrl::class, 'tagInterviewQualification']);
        Route::post('/pending-interviews', [ApplicantCtrl::class, 'getUpcomingInterviews']);
        Route::post('/save', [ApplicantCtrl::class, 'store']);
        Route::patch('/update/{id}', [ApplicantCtrl::class, 'update']);
        Route::delete('/deleteApplicant/{id}', [ApplicantCtrl::class, 'delete']);
    }
);

//APE
Route::group(
    ['prefix' => 'tasks/annual-physical-exam'],
    function () {
        Route::get('/{year}', [APECtrl::class, 'index']);
        Route::get('/employee/{empid}', [APECtrl::class, 'getEmployee']);
        Route::get('/branch/{division}', [APECtrl::class, 'getBranch']);
        Route::get('/print-notice/{EmpID}/{year}', [APECtrl::class, 'printAPEMemo']);
        Route::post('/print-notice', [APECtrl::class, 'printAPEMemoPost']);
        Route::get('/show/{id}', [APECtrl::class, 'show']);
        Route::post('/save', [APECtrl::class, 'store']);
        Route::post('/generateExcel', [APECtrl::class, 'generateToExcel']);
        Route::patch('/update/{id}', [APECtrl::class, 'update']);
        Route::patch('/tag/{id}', [APECtrl::class, 'done']);
    }
);

//Skip Level
Route::group(
    ['prefix' => 'tasks/skip-level'],
    function () {
        Route::get('/extract-excel/overall/{year}', [SkipLevelCtrl::class, 'extractExcelFile']);
        Route::get('/show/{headid}/{empid}', [SkipLevelCtrl::class, 'show']);
        Route::get('/print/individual/{id}', [SkipLevelCtrl::class, 'printIndividualResult']);
        Route::get('/evaluators/{headid}', [SkipLevelCtrl::class, 'showEvaluators']);
        Route::get('/print/overall/{id}', [SkipLevelCtrl::class, 'printOverAllResult']);
        Route::get('/{year}', [SkipLevelCtrl::class, 'index']);
        Route::post('/save', [SkipLevelCtrl::class, 'store']);
        Route::patch('/update/{headid}', [SkipLevelCtrl::class, 'update']);
        Route::patch('/post/{id}', [SkipLevelCtrl::class, 'postAssessment']);
    }
);

//Staff to Supervisor
Route::group(
    ['prefix' => 'tasks/staff-to-supervisor'],
    function () {
        Route::get('/{year}', [StaffToSupCtrl::class, 'index']);
        Route::get('/show/{headid}/{empid}', [StaffToSupCtrl::class, 'show']);
        Route::get('/print/individual/{id}', [StaffToSupCtrl::class, 'printIndividualResult']);
        Route::get('/print/overall/{id}', [StaffToSupCtrl::class, 'printOverAllResult']);
        Route::get('/evaluators/{headid}', [StaffToSupCtrl::class, 'showEvaluators']);
        Route::post('/save', [StaffToSupCtrl::class, 'store']);
        Route::patch('/post-single-assessment/{id}', [StaffToSupCtrl::class, 'postSingleAssessment']);
        Route::patch('/post/{id}', [StaffToSupCtrl::class, 'postAssessment']);
        Route::patch('/update/{headid}', [StaffToSupCtrl::class, 'update']);
    }
);

//9 box
Route::group(
    ['prefix' => 'tasks/9-box-tool'],
    function () {
        Route::get('/{year}', [BoxToolsCtrl::class, 'index']);
        Route::get('/show/{headid}/{empid}', [BoxToolsCtrl::class, 'show']);
        Route::get('/print/individual/{id}', [BoxToolsCtrl::class, 'printIndividualResult']);
        Route::post('/print/individual', [BoxToolsCtrl::class, 'printIndividualResultPost']);
        Route::get('/print/overall/{id}', [BoxToolsCtrl::class, 'printOverAllResult']);
        Route::post('/print/overall', [BoxToolsCtrl::class, 'printOverAllResultPost']);
        Route::get('/print/blank-form/{UserID}', [BoxToolsCtrl::class, 'printBlankForm']);
        Route::post('/print/blank-form', [BoxToolsCtrl::class, 'printBlankFormPost']);
        Route::get('/evaluators/{headid}', [BoxToolsCtrl::class, 'showToBeEvaluated']);
        Route::post('/save', [BoxToolsCtrl::class, 'store']);
        Route::patch('/post/{id}/{continueAction}', [BoxToolsCtrl::class, 'postAssessment']);
        Route::patch('/update/{headid}', [BoxToolsCtrl::class, 'update']);
    }
);

//training and Eval
Route::group(
    ['prefix' => 'tasks/organizational-chart'],
    function () {
        Route::get('/print-organizational-chart/{uid}', [OrganizationalChartCtrl::class, 'printOrganizationalChart1']);
        Route::get('/show-job-description/{employee_id}', [OrganizationalChartCtrl::class, 'getJobDescription']);
        Route::get('/show/{head_uid}', [OrganizationalChartCtrl::class, 'getOrganizationData']);
        Route::get('/employee-list', [OrganizationalChartCtrl::class, 'getEmployeesForSelection']);
        Route::get('/', [OrganizationalChartCtrl::class, 'index']);
        Route::post('/fetch-organization-structure', [OrganizationalChartCtrl::class, 'setOrganizationalData']);
        Route::post('/delete-org', [OrganizationalChartCtrl::class, 'removeOrgChart']);
        Route::post('/save', [OrganizationalChartCtrl::class, 'store']);
    }
);

//training and Eval
Route::group(
    ['prefix' => 'tasks/training-and-evaluation'],
    function () {
        Route::get('/{year}', [TrainingAndEvaluation::class, 'index']);
        Route::get('/show/{event_id}/{empid}', [TrainingAndEvaluation::class, 'show']);
        Route::get('/get-event-info/{event_id}', [TrainingAndEvaluation::class, 'getEvent']);
        Route::get('/print/individual/{id}', [TrainingAndEvaluation::class, 'printIndividualResult']);
        Route::get('/print/overall/{event_id}', [TrainingAndEvaluation::class, 'printAllResult']);
        Route::get('/get-branches-included/{event_id}', [TrainingAndEvaluation::class, 'getBranches']);
        Route::get('/evaluators/{event_id}/{br_code}', [TrainingAndEvaluation::class, 'showEvaluators']);
        Route::post('/add-attendees', [TrainingAndEvaluation::class, 'addAttendee']);
        Route::post('/save', [TrainingAndEvaluation::class, 'store']);
        Route::patch('/remove-attendee/{attendee_id}', [TrainingAndEvaluation::class, 'removeAttendee']);
        Route::patch('/delete-training/{event_id}', [TrainingAndEvaluation::class, 'deleteTraining']);
        Route::patch('/force-post/{event_id}', [TrainingAndEvaluation::class, 'overrideAssessmentPosting']);
        Route::patch('/post/{event_id}', [TrainingAndEvaluation::class, 'postAssessment']);
        Route::patch('/update/{event_id}', [TrainingAndEvaluation::class, 'update']);
    }
);

//event and Eval
Route::group(
    ['prefix' => 'tasks/event-and-evaluation'],
    function () {
        Route::get('/{year}', [EventEvaluationCtrl::class, 'index']);
        Route::get('/show/{event_id}/{empid}', [EventEvaluationCtrl::class, 'show']);
        Route::get('/get-event-info/{event_id}', [EventEvaluationCtrl::class, 'getEvent']);
        Route::get('/print/individual/{id}', [EventEvaluationCtrl::class, 'printIndividualResult']);
        Route::get('/print/overall/{event_id}', [EventEvaluationCtrl::class, 'printAllResult']);
        Route::get('/get-branches-included/{event_id}', [EventEvaluationCtrl::class, 'getBranches']);
        Route::get('/evaluators/{event_id}/{br_code}', [EventEvaluationCtrl::class, 'showEvaluators']);
        Route::post('/add-attendees', [EventEvaluationCtrl::class, 'addAttendee']);
        Route::post('/save', [EventEvaluationCtrl::class, 'store']);
        Route::patch('/remove-attendee/{attendee_id}', [EventEvaluationCtrl::class, 'removeAttendee']);
        Route::patch('/delete-event/{event_id}', [EventEvaluationCtrl::class, 'deleteTraining']);
        Route::patch('/force-post/{event_id}', [EventEvaluationCtrl::class, 'overrideAssessmentPosting']);
        Route::patch('/post/{event_id}', [EventEvaluationCtrl::class, 'postAssessment']);
        Route::patch('/update/{event_id}', [EventEvaluationCtrl::class, 'update']);
    }
);

//employee evaluation
Route::group(
    ['prefix' => 'tasks/employee-evaluation'],
    function () {
        Route::get('/print-job-description/{position_id}', [PositionCtrl::class, 'printJobDescription']);
        Route::post('/print-job-description', [PositionCtrl::class, 'printJobDescriptionPost']);
        Route::get('/get-all/{year}', [EvalMonitoringCtrl::class, 'index']);
    }
);

// evaluation monitoring
Route::group(
    ['prefix' => 'tasks/evaluation-monitoring'],
    function () {
        Route::get('/check-calculated-scores', [EvalMonitoringCtrl::class, 'computeEvaluationScores']);
        Route::get('/employee-history/{empid}', [EvalMonitoringCtrl::class, 'getEvaluationHistory']);
        Route::get('/form/{head_id}/{empid}', [EvalMonitoringCtrl::class, 'showEvaluationForm']);
        Route::get('/form/{head_id}', [EvalMonitoringCtrl::class, 'showEvaluationForm']);
        Route::post('/form/{head_id}/autosave', [EvalMonitoringCtrl::class, 'autosaveEvaluationForm']);
        Route::post('/form/{head_id}', [EvalMonitoringCtrl::class, 'saveEvaluationForm']);
        Route::post('/delete-evaluation', [EvalMonitoringCtrl::class, 'deleteEvaluation']);
        Route::post('/delete-request', [EvalMonitoringCtrl::class, 'requestDeleteEvaluation']);
        Route::get('/delete-request/for-approval/{empid}', [EvalMonitoringCtrl::class, 'getDeleteRequestsForApproval']);
        Route::post('/delete-request/approve', [EvalMonitoringCtrl::class, 'approveDeleteEvaluationRequests']);
        Route::post('/extract-excel', [EvalMonitoringCtrl::class, 'extractExcel']);
        Route::post('/extract-pdf', [EvalMonitoringCtrl::class, 'extractPdf']);
        Route::get('/print-evaluation-form/{head_id}', [EvalMonitoringCtrl::class, 'printEvaluationForm']);
        Route::get('/post-due-evaluations', [EvalMonitoringCtrl::class, 'postDueEvaluations']);
        Route::post('/post-evaluation', [EvalMonitoringCtrl::class, 'postEvaluation']);
        Route::post('/reassign-evaluators', [EvalMonitoringCtrl::class, 'reassignEvaluators']);
        Route::get('/print-job-description/{position_id}', [PositionCtrl::class, 'printJobDescription']);
        Route::get('/pending-assessments/{empid}', [EvalMonitoringCtrl::class, 'pendingAssessments']);
        Route::get('/{year}', [EvalMonitoringCtrl::class, 'index']);
    }
);

// evaluation recopy
Route::group(
    ['prefix' => 'evaluation'],
    function () {
        Route::get('/employees', [EvalMonitoringCtrl::class, 'getRecopyEmployees']);
        Route::get('/job-description/{empid}', [EvalMonitoringCtrl::class, 'getJobDescriptionHierarchy']);
        Route::get('/position-job-description', [EvalMonitoringCtrl::class, 'getPositionJobDescription']);
        Route::post('/create-single', [EvalMonitoringCtrl::class, 'createSingle']);
        Route::post('/recopy-single', [EvalMonitoringCtrl::class, 'recopySingle']);
    }
);

//training bond
Route::group(
    ['prefix' => 'tasks/training-bond'],
    function () {
        Route::get('/get-all/{year}', [TrainingBondCtrl::class, 'getAll']);
        Route::get('/get-details/{year}/{EmpID}', [TrainingBondCtrl::class, 'index']);
        Route::get('/get-bond-details/{uid}', [TrainingBondCtrl::class, 'show']);
        Route::get('/print-notice/{uid}', [TrainingBondCtrl::class, 'printNotice']);
        Route::get('/print-contract/{uid}', [TrainingBondCtrl::class, 'printContract']);
        Route::post('/print-notice', [TrainingBondCtrl::class, 'printNoticePost']);
        Route::post('/print-contract', [TrainingBondCtrl::class, 'printContractPost']);
        Route::post('/save-details', [TrainingBondCtrl::class, 'store']);
        Route::delete('/remove-details/{uid}/{UserID}', [TrainingBondCtrl::class, 'destroy']);
    }
);


//skeletal schedule
Route::group(
    ['prefix' => 'tasks/skeletal-schedule'],
    function () {
        Route::get('/get-form-details/{UserID}/{BrCode}', [SkeletalScheduleCtrl::class, 'formData']);
        Route::get('/get-details/{year}/{UserID}', [SkeletalScheduleCtrl::class, 'index']);
        Route::get('/print-schedule/{headuid}', [SkeletalScheduleCtrl::class, 'print']);
        Route::get('/branch-access/{UserID}', [SkeletalScheduleCtrl::class, 'getBranchAccess']);
        Route::post('/save-skeletal-details', [SkeletalScheduleCtrl::class, 'store']);
    }
);

//Payroll Adjustment
Route::group(
    ['prefix' => 'tasks/payroll-adjustment'],
    function () {
        Route::get('/{EmpID}', [PayrollAdjustmentCtrl::class, 'getAdjustments']);
        Route::get('/get-employee-details/{EmpID}/{UserID}', [PayrollAdjustmentCtrl::class, 'getEmployeeDetails']);
        Route::get('/get-adjustment-details/{adjid}', [PayrollAdjustmentCtrl::class, 'showAdjustmentRequest']);
        Route::post('/upload-adjustments', [PayrollAdjustmentCtrl::class, 'uploadAdjustments']);
        Route::post('/approve-request', [PayrollAdjustmentCtrl::class, "approveAdjustment"]);
        Route::post('/save-request', [PayrollAdjustmentCtrl::class, 'saveAdjustmentRequest']);
        Route::patch('/update-request/{adjid}', [PayrollAdjustmentCtrl::class, 'editAdjustmentRequest']);
        Route::delete('/delete-request/{adjid}/{UserID}', [PayrollAdjustmentCtrl::class, 'deleteAdjustment']);
    }
);

//Payroll Adjustment
Route::group(
    ['prefix' => 'tasks/work-suspension'],
    function () {
        Route::get('/{year}', [WorkSuspensionCtrl::class, 'index']);
        Route::get('/get-details/{id}', [WorkSuspensionCtrl::class, 'show']);
        Route::post('/save', [WorkSuspensionCtrl::class, 'store']);
        Route::delete('/delete/{id}/{UserID}', [WorkSuspensionCtrl::class, 'destroy']);
    }
);

Route::group(
    ['prefix' => 'tasks/early-dismissal'],
    function () {
        Route::get('/{year}', [EarlyDismissalController::class, 'index']);
        Route::get('/get-details/{id}', [EarlyDismissalController::class, 'show']);
        Route::post('/save', [EarlyDismissalController::class, 'store']);
        Route::delete('/delete/{id}/{UserID}', [EarlyDismissalController::class, 'destroy']);
    }
);

// //timelogs
Route::group(
    ['prefix' => 'tasks/time-logs-extraction'],
    function () {
        Route::post('/extract-and-migrate', [TimeLogsExtractorCtrl::class, 'store']);
        Route::post('/extract/{brcode}/{dateFrom}/{dateTo}', [TimeLogsExtractorCtrl::class, 'extract']);
    }
);

//approver enrollment
Route::group(
    ['prefix' => 'tasks/approver-enrollment'],
    function () {
        Route::get('/get/{EmpID}/{UserID}', [EmployeeEnrollmentCtrl::class, 'showApprovers']);
        Route::post('/save/{EmpID}', [EmployeeEnrollmentCtrl::class, 'updateEEApprovers']);
    }
);

//parental leave sharing
Route::group(
    ['prefix' => 'tasks/parental-leave-sharing'],
    function () {
        Route::get('/get-notifications/{empid}', [ParentalLeaveSharingCtrl::class, 'getForApproval']);
        Route::post('/approve-request', [ParentalLeaveSharingCtrl::class, 'approveRequest']);
        Route::post('/cancel', [ParentalLeaveSharingCtrl::class, 'cancelFiledParentalLeaveSharing']);
        Route::post('/show', [ParentalLeaveSharingCtrl::class, 'show']);
        Route::post('/save', [ParentalLeaveSharingCtrl::class, 'saveData']);
        Route::post('/all', [ParentalLeaveSharingCtrl::class, 'fetchParentalLeaveSharing']);
    }
);

//payroll processing
Route::group(
    ['prefix' => 'utility/dtr'],
    function () {
        Route::get('/get-refinalization-requests/{month}/{year}', [AttendanceSummaryCtrl::class, 'fetchAllRequests']);
        Route::post('/print-tmane-report/{month}/{year}/{UserID}', [AttendanceSummaryCtrl::class, 'getTMANEReport']);
        Route::get('/absences-report/{month}/{year}/{UserID}', [AttendanceSummaryCtrl::class, 'getAbsencesReport']);
        Route::get('/breakDown/{EmpID}/{year}', [ThirteenthMonthAttendance::class, 'showBreakdown']);
        Route::get('/yearlySummary/{year}', [ThirteenthMonthAttendance::class, 'getYearlySummary']);
        Route::get('/for-approval/{empid}', [AttendanceSummaryCtrl::class, 'forApproval']);
        Route::get('/overtime-cutoff', [AttendanceSummaryCtrl::class, 'getOvertimeCutoffs']);
        Route::get('/cutoff/{year}', [AttendanceSummaryCtrl::class, 'getCutOff']);
        Route::post('/finalizeYearlySummary', [ThirteenthMonthAttendance::class, 'extractionOfThirteenthMonth']);
        Route::post('/get-overtime-summary', [AttendanceSummaryCtrl::class, 'getOvertimeMinutes']);
        Route::post('/generateExcel', [ThirteenthMonthAttendance::class, 'extractToExcel']);
        Route::post('/re-finalize', [AttendanceSummaryCtrl::class, 'requestForRefinalization']);
        Route::post('/finalize', [AttendanceSummaryCtrl::class, 'finalizationOfDTR']);
        Route::patch('/approve', [AttendanceSummaryCtrl::class, 'approveRequest']);
    }
);

//holiday
Route::group(
    ['prefix' => 'libraries/holiday'],
    function () {
        Route::get('/get-holiday/{id}', [HolidayCtrl::class, 'show']);
        Route::post('/load-holidays', [HolidayCtrl::class, 'loadLegalHolidays']);
        Route::get('/{year}', [HolidayCtrl::class, 'index']);
        Route::post('', [HolidayCtrl::class, 'store']);
        Route::patch('/{id}', [HolidayCtrl::class, 'update']);
        Route::delete('/{UserID}/{id}', [HolidayCtrl::class, 'destroy']);
    }
);

//retroactive date
Route::group(
    ['prefix' => 'libraries/retroactive-dates'],
    function () {
        Route::get('/for-approval/{EmpID}', [RetroactiveDateCtrl::class, 'fetchNotification']);
        Route::get('/dates-open', [RetroactiveDateCtrl::class, 'getAll']);
        Route::get('/{id}', [RetroactiveDateCtrl::class, 'show']);
        Route::get('', [RetroactiveDateCtrl::class, 'index']);
        Route::post('/approval-of-requests', [RetroactiveDateCtrl::class, 'approveRetroactiveDates']);
        Route::post('/cancel', [RetroactiveDateCtrl::class, 'cancel']);
        Route::post('', [RetroactiveDateCtrl::class, 'store']);
    }
);

//logs-encoder
Route::group(
    ['prefix' => 'libraries/logs-encoder'],
    function () {
        Route::get('/fetch-managers/{encoder_id}/{is_hr}', [LogsEncoderCtrl::class, 'fetchManager']);
        Route::get('/{id}', [LogsEncoderCtrl::class, 'show']);
        Route::get('', [LogsEncoderCtrl::class, 'index']);
        Route::post('', [LogsEncoderCtrl::class, 'store']);
        Route::patch('/{id}', [LogsEncoderCtrl::class, 'update']);
        Route::delete('/{id}', [LogsEncoderCtrl::class, 'delete']);
    }
);

//sss
Route::group(
    ['prefix' => 'libraries/sss'],
    function () {
        Route::get('/{type}', [SSSCtrl::class, 'index']);
        Route::post('', [SSSCtrl::class, 'store']);
    }
);


//contractuals
Route::group(
    ['prefix' => 'libraries/contractuals'],
    function () {
        Route::get('/{id}', [ContractualsCtrl::class, 'show']);
        Route::get('', [ContractualsCtrl::class, 'index']);
        Route::post('/generate-certificates', [ContractualsCtrl::class, 'printCOC']);
        Route::post('/file-overtime', [ContractualsCtrl::class, 'fileOvertime']);
        Route::post('/extract-logs', [ContractualsCtrl::class, 'fetchLogs']);
        Route::post('', [ContractualsCtrl::class, 'store']);
        Route::patch('/change-status/{id}', [ContractualsCtrl::class, 'tagAsInactive']);
    }
);

//trainor
Route::resource('libraries/trainors', TrainingDirectoryCtrl::class);

//position
Route::resource('libraries/position', PositionCtrl::class);
Route::post('libraries/position/upload-positions', [PositionCtrl::class, 'uploadPositions']);
Route::post('libraries/position/load-jd', [PositionCtrl::class, 'loadAllExistingJD']);

//position
Route::resource('libraries/job-class', JobClassCtrl::class);

//division
Route::resource('libraries/division', DivisionCtrl::class);

//payco
Route::resource('libraries/paying-company', PayingCompanyCtrl::class);

//payco
Route::resource('libraries/accident-type', AccidentTypeCtrl::class);

//department
Route::resource('libraries/department', DepartmentCtrl::class);

//time schedule
Route::group(
    ['prefix' => 'libraries/time-schedule'],
    function () {
        Route::get('', [TimeSchedCtrl::class, 'index']);
        Route::post('', [TimeSchedCtrl::class, 'store']);
        Route::get('/{id}', [TimeSchedCtrl::class, 'show']);
        Route::patch('/format-time-sched-names', [TimeSchedCtrl::class, 'timeScheduleDescriptionFormatter']);
        Route::patch('/change-status/{id}', [TimeSchedCtrl::class, 'changeStatus']);
        Route::patch('/{id}', [TimeSchedCtrl::class, 'update']);
    }
);

//Questionnaire - profiling
Route::group(
    ['prefix' => 'libraries/questionnaire-profiling'],
    function () {
        Route::get('', [QuestionnaireLibraryCtrl::class, 'index']);
        Route::get('/{id}', [QuestionnaireLibraryCtrl::class, 'show']);
        Route::post('', [QuestionnaireLibraryCtrl::class, 'store']);
        Route::patch('/{id}', [QuestionnaireLibraryCtrl::class, 'update']);
        Route::patch('/change-status/{id}', [QuestionnaireLibraryCtrl::class, 'changeStatus']);
    }
);

//geocode
Route::group(
    ['prefix' => 'libraries/phil-geo-code'],
    function () {
        Route::get('/regions', [PhilGeoCodeCtrl::class, 'getRegions']);
        Route::get('/provinces/{regionCode}', [PhilGeoCodeCtrl::class, 'getProvinces']);
        Route::get('/cities/{provinceCode}', [PhilGeoCodeCtrl::class, 'getCities']);
        Route::get('/barangays/{cityCode}', [PhilGeoCodeCtrl::class, 'getBarangays']);
        Route::post('/load-data', [PhilGeoCodeCtrl::class, 'store']);
    }
);

//Libraries
Route::group(
    ['prefix' => 'utility/libraries'],
    function () {
        //extract coolumns
        Route::get('/extract-columns', [LibraryCtrl::class, 'getExtractColumns']);
        Route::post('/mark-notifications-as-read', [NotificationsCtrl::class, 'markNotificationAsRead']);
        //notif db
        Route::get('/notifications/dashboard/{empid}/{type}', [NotificationsCtrl::class, 'index']);
        //training and eval
        Route::post('/get-branch-employees', [LibraryCtrl::class, 'getEmployeesOfMultiBranch']);
        Route::post('/update-leave-credits', [HelpersCtrl::class, 'updateCredits']);
        Route::post('/message-blast', [HelpersCtrl::class, 'loadMessage']);
        //payrolladj
        Route::get('/adjustment-types', [PayrollAdjustmentCtrl::class, 'getAdjustmentTypes']);
        Route::get('/overtime-types', [PayrollAdjustmentCtrl::class, 'getOvertimeTypes']);
        //questionnaire-list
        Route::get('/questionnaire-list', [QuestionnaireLibraryCtrl::class, 'getActiveQuestionnaires']);
        //loans
        Route::get('/loan-types', [LoanLedgerCtrl::class, 'getLoanTypes']);
        Route::get('/loan-sub-types/{type}', [LoanLedgerCtrl::class, 'getLoanSubTypes']);

        //employee
        Route::get('/branch/list', [EmployeeDataTransferCtrl::class, 'branch']);
        Route::get('/employees/list', [EmployeeDataTransferCtrl::class, 'index']);
        Route::post('/branch/employees', [LibraryCtrl::class, 'getEmployeesOfBranch']);

        Route::get('/employees/{type}', [LibraryCtrl::class, 'getActiveEmployees']);
        //jd``
        Route::get('/jd/{id}', [LibraryCtrl::class, 'getJobDescription']);
        //branches
        Route::get('/branches/{EmpID}/{type}', [LibraryCtrl::class, 'getBranches']);
        //employees
        //Route::get('/active', [LibraryCtrl::class, 'getActiveEmployees']);
        //cutoff
        Route::get('/cutoffs', [LibraryCtrl::class, 'getCutoffs']);
        //department
        Route::get('/departments', [LibraryCtrl::class, 'getDepartments']);
        //posit
        Route::get('/positions', [LibraryCtrl::class, 'getPositions']);
        //report types
        Route::get('/distinct-report-types', [QuestionnaireLibraryCtrl::class, "getDistinctTypes"]);
        //payco
        Route::get('/paying-company', [LibraryCtrl::class, 'getPayCo']);
        //time id
        Route::get('/time-schedules', [LibraryCtrl::class, 'getTimeSched']);
        //executives
        Route::get('/executives', [LibraryCtrl::class, 'getExecutives']);
        Route::get('/evaluators', [LibraryCtrl::class, 'getEvaluators']);
        //managers and up
        Route::get('/managers', [LibraryCtrl::class, 'getManagersAndUp']);
        Route::get('/final-evaluators', [LibraryCtrl::class, 'getFinalEvaluators']);
        //supervisors
        Route::get('/supervisors', [LibraryCtrl::class, 'getSupervisoryEmployees']);
        Route::post('/staff', [LibraryCtrl::class, 'getStaff']);
        //trainors
        Route::get('/trainors', [TrainingDirectoryCtrl::class, 'index']);
        //notif
        Route::get('/notifications/{empid}', [NotificationsCtrl::class, 'index']);
        Route::post('/notifications/finalized-evaluations', [NotificationsCtrl::class, 'syncFinalizedEvaluations']);
        //mark notif as read
        Route::get('/notifications/read/{empid}', [NotificationsCtrl::class, 'seenNotif']);
        Route::post('/notifications/read-transaction', [NotificationsCtrl::class, 'seenTransaction']);
        //disciplinary action
        Route::get('/da-violations', [LibraryCtrl::class, 'getViolationTypes']);
        Route::get('/da-penalties', [LibraryCtrl::class, 'getDAPenalties']);

        // Route::post('/image-src/save', [HelpersCtrl::class, 'saveImages']);
    }
);

//qrcode
Route::group(
    ['prefix' => 'qr-code'],
    function () {
        Route::get('emp/{empid}', [QrCodeController::class, 'getEmpData']);
        Route::get('generate-v-card/{empid}', [QrCodeController::class, 'generateQRDetails']);
        Route::post('generate', [QrCodeController::class, 'generateQrCode']);
    }
);


// qrcode
Route::group(
    ['prefix' => 'tools'],
    function () {
        Route::post('/function', [HelpersCtrl::class, 'extractBestInAttendance']);
        Route::post('/2026-11-13', [HelpersCtrl::class, 'extractEE']);
        // Route::post('/discrep-report', [PayrollCustomCtrl::class, 'finalizationOfDTR']);
    }
);

Route::group(
    ['prefix' => 'excel'],
    function () {
        Route::post('/upload-bonus', [HelpersCtrl::class, 'uploadBonus']);
        Route::post('/extract', [HelpersCtrl::class, 'evaluateUploadedExcel']);
    }
);
