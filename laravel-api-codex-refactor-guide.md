# Laravel API Refactor Guide for Codex

## Refactor Progress Tracker

### Tracking Rule

- Mark a task as done only after the code change is implemented, reviewed in the affected files, and passes a syntax check in this repo.
- Leave broader parent tasks open until the whole area is actually safe to skip on later passes.

### Verified Completed Slices

- [x] `2026-03-29` 9-box tool print payload extraction with POST route support.
      Notes: extracted the shared 9-box individual and overall print-data shaping into `BoxToolPrintService`, removed the per-row evaluator lookup from the overall print flow, converted `BoxToolsCtrl` print endpoints into thin GET/POST wrappers over the shared service, and added POST routes for the individual, overall, and blank-form print flows while keeping the legacy GET routes as compatibility wrappers.
      Verified scope: `BoxToolsCtrl`, `BoxToolPrintService`, and the affected route definitions in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this 9-box print slice is complete for the current print contracts and can be skipped on later passes unless the printable payloads or frontend routing contracts change.
- [x] `2026-03-29` Entry interview detail-query extraction with POST print-route support.
      Notes: extracted the shared entry-interview detail query used by both `show()` and `print()` into `EntryInterviewService`, kept the controller focused on response handling, and added a POST print endpoint while keeping the legacy GET route as a compatibility wrapper.
      Verified scope: `EntryInterviewCtrl`, `EntryInterviewService`, and the affected route definition in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this entry-interview detail/print slice is complete for the current controller paths and can be skipped on later passes unless the print payload or interview detail contract changes.
- [x] `2026-03-29` Position profile/job-description extraction with POST print-route support.
      Notes: extracted the shared position profile and nested job-description tree loading used by both `show()` and `printJobDescription()` into `PositionProfileService`, converted `PositionCtrl` into thin wrappers over that service, and added a POST print-job-description endpoint while keeping the legacy GET route as a compatibility wrapper.
      Verified scope: `PositionCtrl`, `PositionProfileService`, and the affected route definition in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this position-profile/job-description slice is complete for the current controller paths and can be skipped on later passes unless the printable payload or position detail contract changes.
- [x] `2026-03-29` Calamity fund extracted-report print payload extraction with POST route support.
      Notes: extracted the calamity-fund extracted-report status grouping and printable payload assembly into `CalamityFundPrintService`, converted `CalamityFundCtrl` into thin GET/POST print wrappers over that service, and added a POST print-extracted-data endpoint while keeping the legacy GET route as a compatibility wrapper.
      Verified scope: `CalamityFundCtrl`, `CalamityFundPrintService`, and the affected route definition in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this calamity-fund extracted report print slice is complete for the current print contract and can be skipped on later passes unless the printable payload or frontend routing contract changes.
- [x] `2026-03-29` Applicant detail enrichment extraction and print-route standardization.
      Notes: extracted the shared applicant detail, branch/company enrichment, and lead-time calculation used by both `show()` and `print()` into `ApplicantProfileService`, converted `ApplicantCtrl` into thin wrappers over that service, and added a POST print endpoint while keeping the legacy GET route as a compatibility wrapper.
      Verified scope: `ApplicantCtrl`, `ApplicantProfileService`, and the affected route definition in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this applicant-monitoring detail/print slice is complete for the current controller paths and can be skipped on later passes unless the printable payload or applicant detail contract changes.
- [x] `2026-03-29` Annual physical exam follow-up notice print extraction with POST route support.
      Notes: extracted the APE follow-up notice print query and recommendation shaping into `AnnualPhysicalExamPrintService`, converted `APECtrl` into thin GET/POST print wrappers over that service, and added a POST print-notice endpoint while keeping the legacy GET route as a compatibility wrapper.
      Verified scope: `APECtrl`, `AnnualPhysicalExamPrintService`, and the affected route definition in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this APE notice print slice is complete for the current print contract and can be skipped on later passes unless the printable payload or frontend routing contract changes.
- [x] `2026-03-29` Manpower request print payload extraction with POST route support.
      Notes: extracted the manpower-request print query and signatory assembly into `ManpowerRequestPrintService`, converted `ManpowerRequestCtrl` into thin GET/POST print wrappers over that service, and added a POST print endpoint while keeping the legacy GET route as a compatibility wrapper.
      Verified scope: `ManpowerRequestCtrl`, `ManpowerRequestPrintService`, and the affected route definition in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this manpower-request print slice is complete for the current print contract and can be skipped on later passes unless the printable payload or frontend routing contract changes.
- [x] `2026-03-23` First-pass refactor of `EmployeeInformationCtrl` core workflows.
      Notes: centralized duplicate identity lookup, extracted employee persistence/query logic into services, removed this controller's direct history/date helper usage for the audited methods, and fixed the missing transaction boundary in the multi-write update flow.
      Verified scope: `index`, `dataForNonHR`, `store`, `show`, `getLatestEmployeeID`, `update`, `getContriStatus`, `changeContriStatus`, `setEmail`, and the age/years refresh path used by `extractEmployeeInformation`.
- [x] `2026-03-23` Follow-up refactor of the remaining `EmployeeInformationCtrl` spreadsheet/report paths.
      Notes: extracted shared spreadsheet parsing into `ExcelImportService`, moved employee extraction/report query logic into `EmployeeInformationReportService`, and removed the controller's remaining direct dependency on `HelpersCtrl`.
      Verified scope: `updateJobClassification`, `extractEmployeeInformation`, and a full-file review of the smaller unchanged methods (`saveImage`, `resetPassword`, `getEmailRequests`) to confirm they are acceptable to skip for now.
      Skip note: `EmployeeInformationCtrl` is complete for the current refactor pass and can be skipped on later runs unless a new bug or requirement specifically targets this module.
- [x] `2026-03-23` Shared Excel parsing dependency sweep across audited controllers.
      Notes: replaced all audited `HelpersCtrl::extractExcel()` controller call sites with `ExcelImportService`, and converted `HelpersCtrl::extractExcel()` into a thin compatibility wrapper instead of the parsing implementation.
      Verified scope: `EmploymentRecordsCtrl`, `EmployeeAwardsAndRecogCtrl`, `EmployeeSalaryEntryCtrl`, `ProRateComputationCtrl`, `LeaveLedgerCtrl`, `PositionCtrl`, `PayrollAdjustmentCtrl`, `ManpowerRequestCtrl`, `UtilityCtrl`, and the internal `HelpersCtrl` methods that previously self-instantiated just to parse Excel uploads.
      Skip note: the `extractExcel()` controller-to-controller reuse pattern is complete for the currently audited codebase and can be skipped on later passes unless new usages are introduced.
- [x] `2026-03-23` Shared transaction-history logging dependency sweep across controllers.
      Notes: replaced controller call sites of `HelpersCtrl::saveTransactionHistory()` with `TransactionHistoryService`, and converted `HelpersCtrl::saveTransactionHistory()` into a thin compatibility wrapper.
      Verified scope: all active controller call sites returned by the audit grep, including HR, library, payroll, task, report, and timekeeper modules.
      Skip note: the `saveTransactionHistory()` controller-to-controller reuse pattern is complete for the current codebase and can be skipped on later passes unless new usages are introduced.
- [x] `2026-03-23` Shared date-difference dependency sweep across audited controllers.
      Notes: replaced audited controller call sites of `HelpersCtrl::getInfoBetweenDate()` with `DateDifferenceService`, and converted `HelpersCtrl::getInfoBetweenDate()` into a thin compatibility wrapper.
      Verified scope: `EmployeeInformationExtractorCtrl`, `PayslipCtrl`, `LeaveLedgerCtrl`, `DailyLogsRecordCtrl`, `ComputationCtrl`, `DataFetchCtrl`, and `ScheduledLeaveCtrl`.
      Skip note: the audited `getInfoBetweenDate()` controller-to-controller reuse pattern is complete for the current codebase and can be skipped on later passes unless new usages are introduced.
- [x] `2026-03-23` Shared date-range and employee-lookup helper dependency sweep across audited controllers.
      Notes: extracted `DateRangeService` and `EmployeeLookupService`, replaced audited controller call sites of `HelpersCtrl::dateRangeHandler()`, `quarterDateRangeHandler()`, `getEmployeeDetails()`, `getDays()`, and `getMonths()`, and converted the corresponding helper methods into compatibility wrappers.
      Verified scope: reporting, dashboard, employee, library, payroll, task, and timekeeper controllers returned by the audit grep for those helper methods.
      Skip note: the audited date-range and employee-lookup helper reuse pattern is complete for the current codebase and can be skipped on later passes unless new usages are introduced.
- [x] `2026-03-23` Controller-side `HelpersCtrl` dependency cleanup and service import normalization.
      Notes: removed the remaining controller-to-controller `HelpersCtrl` dependency scaffolding after the shared methods were extracted, moved the exit interview question bank to `ExitInterviewQuestionService`, and standardized controllers to reference imported service classes instead of inline fully qualified `app(\App\Services\...)` calls.
      Verified scope: all active controller references to `HelpersCtrl` outside `HelpersCtrl.php` were removed by audit grep, the imported-service grep is clean, and the touched PHP files pass syntax checks.
      Skip note: the audited controller-side `HelpersCtrl` reuse pattern is complete for the current codebase and can be skipped on later passes unless new controller usages are introduced.
- [x] `2026-03-23` Audited dead-code cleanup for the currently touched PHP files.
      Notes: removed unused imports from the audited diff set, deleted unreachable private helper methods from `ProRateComputationCtrl`, and cleared leftover empty/dead scaffolding that no longer participates in the current refactor.
      Verified scope: the unused-import scan on the current changed PHP files is clean, the audited private-method scan is clean, and `php -l` passes for the changed PHP files after cleanup.
      Skip note: this housekeeping pass is complete for the current audited diff set and does not need to be rechecked on later passes unless those files change again.
- [x] `2026-03-23` Leave utility and employee-metrics extraction from `HelpersCtrl`.
      Notes: extracted leave-credit workflows into `LeaveCreditService`, moved years-worked reporting to `EmployeeMetricsService`, converted the audited `HelpersCtrl` methods into thin wrappers, removed the now-dead `exitInterviewQuestions()` helper, and centralized repeated Excel upload validation/header parsing inside `HelpersCtrl` for the remaining spreadsheet-based utility endpoints.
      Verified scope: `loadLeaveLedger`, `utilRoute`, `extractLeaveDetails`, `getYearsWorked`, `generateVLSL`, and `updateCredits` in `HelpersCtrl`, plus the shared Excel-request handling used by `extractExcel`, `getAdjustments`, `loadMessage`, and `uploadLogs`.
      Skip note: this audited leave-utility and employee-metrics slice is complete for the current codebase and can be skipped on later passes unless those helper workflows change again.
- [x] `2026-03-24` Shared print-signatory lookup extraction for duplicated controller queries.
      Notes: centralized the repeated `tEmployee` signatory lookup query into `EmployeeLookupService::getPrintSignatoryDetails()` and removed the duplicated private controller helpers that were shaping the same `EmpName`/`Position` fallback object inline.
      Verified scope: `PayrollAdjustmentsCtrl`, `ContractualsCtrl`, and `DisciplinaryActionCtrl` now use the shared lookup method for print/report signatories, and the touched PHP files pass syntax checks.
      Skip note: this audited print-signatory lookup pattern is complete for the current duplicated call sites and can be skipped on later passes unless new inline copies are introduced.
- [x] `2026-03-24` Incremental POST print-route standardization for scheduled leave and staff scheduling.
      Notes: extracted shared internal PDF builders for the existing GET print flows, added POST print endpoints that accept request payloads for the same one-call blob/PDF response behavior, and kept the legacy GET routes as compatibility wrappers to avoid a risky contract break mid-refactor.
      Verified scope: `ScheduledLeaveCtrl`, `StaffSchedulingCtrl`, and their route definitions in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this print-route slice is complete for these two modules and can be skipped on later passes unless their frontend contracts are intentionally tightened to remove the GET compatibility routes.
- [x] `2026-03-24` Non-reporting dashboard controller audit and exception-check extraction.
      Notes: completed the previously stubbed non-reporting workflow by moving the candidate query and attendance-exception evaluation into `NonReportingService`, keeping the controller thin and centralizing the leave, suspension, work-suspension, holiday, and rest-day checks needed to distinguish excused gaps from true non-reporting.
      Verified scope: `NonReportingCtrl` now delegates to the new service, the response remains a JSON array, the service restores the candidate recency fields used by the dashboard workflow, and the touched PHP files pass syntax checks.
      Skip note: this non-reporting controller slice is complete for the current dashboard workflow and can be skipped on later passes unless the endpoint needs explicit supervisor/HR scoping changes.
- [x] `2026-03-24` Employee approver-chain lookup extraction for enrollment-based approval workflows.
      Notes: expanded `EmployeeLookupService` with shared employee-approver detail, initial-approver, ordered-approver, and next-approver map helpers; refactored the enrollment-based approval flows to use those helpers instead of rebuilding the same `Supervisor/Manager/Executive*` chain inline in each controller.
      Verified scope: `ScheduledLeaveCtrl`, `SuspensionEntryCtrl`, `LVOBOTWFHCtrl`, and the `HelpersCtrl` compatibility path through `EmployeeLookupService`; touched PHP files pass syntax checks.
      Skip note: this audited employee-enrollment approver-chain pattern is complete for the current shared call sites and can be skipped on later passes unless new inline copies are introduced.
- [x] `2026-03-24` Attendance calendar rule extraction for holiday, rest-day, and work-suspension checks.
      Notes: extracted shared attendance-calendar logic into `AttendanceCalendarService`, moved the scheduled-leave holiday/rest-day computations onto that service, updated `NonReportingService` to consume the same rule source, and converted `DataFetchCtrl` holiday/work-suspension methods into compatibility wrappers.
      Verified scope: `ScheduledLeaveCtrl`, `NonReportingService`, `DataFetchCtrl`, and the new `AttendanceCalendarService`; touched PHP files pass syntax checks.
      Skip note: this audited attendance-calendar rule pattern is complete for the current shared call sites and can be skipped on later passes unless new inline holiday/rest-day/work-suspension copies are introduced.
- [x] `2026-03-24` Staff scheduling approver-routing extraction.
      Notes: extracted the repeated branch-manager approver lookup and manager-to-HR approval routing into `StaffScheduleApprovalService`, then refactored the staff scheduling create, update, and approval flows to use that shared service instead of rebuilding the rule inline.
      Verified scope: `StaffSchedulingCtrl` and the new `StaffScheduleApprovalService`; touched PHP files pass syntax checks.
      Skip note: this staff-scheduling approver-routing pattern is complete for the current module and can be skipped on later passes unless its approval chain rules change again.
- [x] `2026-03-24` Time-schedule lookup extraction and weekly accomplishment controller decoupling.
      Notes: extracted day-based time-schedule column and schedule lookup logic into `TimeScheduleService`, converted `DataFetchCtrl` and `FaceRecogCtrl` to compatibility wrappers, and removed `WeeklyAccompReportCtrl`'s direct dependency on `DataFetchCtrl` while switching its holiday/work-suspension checks onto `AttendanceCalendarService`.
      Verified scope: `TimeScheduleService`, `DataFetchCtrl`, `FaceRecogCtrl`, and `WeeklyAccompReportCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited time-schedule lookup and weekly accomplishment controller-to-controller dependency pattern is complete for the current shared call sites and can be skipped on later passes unless new inline copies are introduced.
- [x] `2026-03-24` Timekeeping employee-profile lookup extraction from `DataFetchCtrl`.
      Notes: moved the shared leave-balance and years-in-service employee profile query into `EmployeeLookupService::getTimekeepingEmployeeDetails()`, converted `DataFetchCtrl::getEmployeeInformation()` into a thin compatibility wrapper, and repointed the active timekeeping/task consumers that were only instantiating `DataFetchCtrl` for that lookup.
      Verified scope: `EmployeeLookupService`, `DataFetchCtrl`, `TimeLogsCtrl`, `DailyLogsRecordCtrl`, `ComputationCtrl`, `ManagersLogsEncodingCtrl`, `LVOBOTWFHCtrl`, and `UtilityCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping employee-profile lookup pattern is complete for the current shared call sites and can be skipped on later passes unless new controller usages or inline copies are introduced.
- [x] `2026-03-24` Branch/library reference lookup extraction from `LibraryCtrl`.
      Notes: extracted shared branch, skeletal-schedule holiday/signatory, and branch-employee lookups into `LibraryReferenceService`, converted the corresponding `LibraryCtrl` methods into thin compatibility wrappers, and removed direct `LibraryCtrl` instantiation from the audited report/task modules.
      Verified scope: `LibraryReferenceService`, `LibraryCtrl`, `OvertimeAuthorizationCtrl`, `AwardsCtrl`, and `SkeletalScheduleCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited branch/library controller-to-controller reuse pattern is complete for the current shared call sites and can be skipped on later passes unless new direct `LibraryCtrl` helper usages are introduced.
- [x] `2026-03-24` Shared timekeeping math helper extraction.
      Notes: extracted attendance value formatting and array-based rendered-hours calculation into `TimekeepingMathService`, converted `ComputationCtrl` and `ManagersAttendanceCtrl` to thin wrappers for the shared formatting logic, and removed `DataFetchCtrl`'s direct `ComputationCtrl` instantiation for leave/business-trip hour checks while repointing `DailyLogsRecordCtrl` to the shared math helper for formatting and rendered-hours totals.
      Verified scope: `TimekeepingMathService`, `ComputationCtrl`, `DataFetchCtrl`, `DailyLogsRecordCtrl`, and `ManagersAttendanceCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping math-helper pattern is complete for the current shared call sites and can be skipped on later passes unless new inline copies or controller-to-controller helper usages are introduced.
- [x] `2026-03-24` Timekeeping credit-rule helper extraction from `DataFetchCtrl`.
      Notes: extracted the shared WFH, leave-credit, business-trip credit, and overtime-code decision helpers into `TimekeepingCreditService`, converted the corresponding `DataFetchCtrl` methods into thin compatibility wrappers, and repointed the active DTR processing flows in `DailyLogsRecordCtrl` and `ComputationCtrl` to use the shared service directly for those rule calculations.
      Verified scope: `TimekeepingCreditService`, `DataFetchCtrl`, `DailyLogsRecordCtrl`, and `ComputationCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping credit-rule helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Timekeeping log-preparation extraction from `UtilityCtrl`.
      Notes: extracted the shared log sorting, next-day log arrangement, and filed-application check into `TimekeepingLogPreparationService`, converted the corresponding `UtilityCtrl` methods into thin compatibility wrappers, and removed `ComputationCtrl`'s direct `UtilityCtrl` instantiation for those preparatory steps.
      Verified scope: `TimekeepingLogPreparationService`, `UtilityCtrl`, and `ComputationCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping log-preparation helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Timekeeping attendance-context extraction from `DataFetchCtrl`.
      Notes: extracted the shared early-dismissal lookup, business-trip lookup, executive-arrival-date update, and required-log calculation into `TimekeepingAttendanceContextService`, converted the corresponding `DataFetchCtrl` methods into thin compatibility wrappers, and repointed the current attendance-processing consumers to use the shared service directly.
      Verified scope: `TimekeepingAttendanceContextService`, `DataFetchCtrl`, `TimeLogsCtrl`, `DailyLogsRecordCtrl`, `ComputationCtrl`, `ManagersAttendanceCtrl`, and `LVOBOTWFHCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping attendance-context helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Timekeeping record-lookup extraction from `DataFetchCtrl`.
      Notes: extracted the shared change-rest-day lookup/update, leave lookup, EL-total counting, remarks lookup, and approved-time-adjustment lookup into `TimekeepingRecordLookupService`, converted the corresponding `DataFetchCtrl` methods into thin compatibility wrappers, and repointed the active timekeeping consumers to use the shared record lookup service directly.
      Verified scope: `TimekeepingRecordLookupService`, `DataFetchCtrl`, `DailyLogsRecordCtrl`, `ComputationCtrl`, and `UtilityCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping record-lookup helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Min/max log helper extraction for timekeeping flows.
      Notes: moved the shared non-null min/max log picker into `TimekeepingMathService::getMinAndMaxLogs()`, converted `DataFetchCtrl::getMinAndMaxLogs()` into a thin compatibility wrapper, and removed `UtilityCtrl::arrangeLogs()`'s direct `DataFetchCtrl` instantiation for that helper-only use case.
      Verified scope: `TimekeepingMathService`, `DataFetchCtrl`, and `UtilityCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited min/max log helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller helper usages are introduced.
- [x] `2026-03-24` Timekeeping application-lookup extraction from `DataFetchCtrl`.
      Notes: extracted the shared business-lunch, overtime, night-differential overtime, WFH, pending-leave, and suspension-sync/lookups into `TimekeepingApplicationLookupService`, converted the corresponding `DataFetchCtrl` methods into thin compatibility wrappers, moved the current DTR processors onto the new service and the existing calendar/record services, and corrected `DataFetchCtrl`'s missing `TimekeepingMathService` import while touching the file.
      Verified scope: `TimekeepingApplicationLookupService`, `TimekeepingRecordLookupService`, `DataFetchCtrl`, `DailyLogsRecordCtrl`, and `ComputationCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited timekeeping application-lookup helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Rendered-log normalization extraction from `DataFetchCtrl`.
      Notes: extracted the shared DTR row normalization and rendered-log assembly into `TimekeepingRenderedLogService`, converted `DataFetchCtrl::getRenderedLogs()` into a thin compatibility wrapper, moved the active DTR processors onto the shared service directly, and removed one duplicate finalized-DTR rendered-log call while touching the flow.
      Verified scope: `TimekeepingRenderedLogService`, `DataFetchCtrl`, `DailyLogsRecordCtrl`, and `ComputationCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited rendered-log normalization pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Flexi-schedule and OT-rounding helper extraction from `DataFetchCtrl`.
      Notes: moved flexi schedule detection into `TimeScheduleService`, moved OT late/undertime minute rounding into `TimekeepingMathService`, converted the corresponding `DataFetchCtrl` methods into thin compatibility wrappers, and removed the remaining `DataFetchCtrl` helper instantiations from `ComputationCtrl`.
      Verified scope: `TimeScheduleService`, `TimekeepingMathService`, `DataFetchCtrl`, and `ComputationCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited flexi/OT-rounding helper pattern is complete for the current shared call sites and can be skipped on later passes unless new controller-to-controller usages or inline copies are introduced.
- [x] `2026-03-24` Dashboard analytics query extraction from `AnalyticsCtrl`.
      Notes: replaced the placeholder `DashboardService` with actual analytics query methods for HR totals, retention-rate details, and DTR-final branch tallies, then converted `AnalyticsCtrl` into a thin response wrapper over that service.
      Verified scope: `DashboardService` and `AnalyticsCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited dashboard analytics controller slice is complete for the current analytics endpoints and can be skipped on later passes unless those dashboard metrics change or `getScheduledLeave()` is implemented.
- [x] `2026-03-24` Scheduled leave query/service extraction from `ScheduledLeaveCtrl`.
      Notes: extracted the scheduled-leave read/query workflows, duplicate-check lookup, printable schedule data, yearly leave-calendar assembly, and leave-credit computation into `ScheduledLeaveService`, then converted the corresponding `ScheduledLeaveCtrl` methods into thin wrappers while leaving the approval/store write flows in the controller for now.
      Verified scope: `ScheduledLeaveService` and `ScheduledLeaveCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited scheduled-leave read/query slice is complete for the current controller methods and can be skipped on later passes unless the write/approval workflows are extracted too.
- [x] `2026-03-24` Time logs cutoff-summary query consolidation in `TimeLogsCtrl`.
      Notes: replaced the three inline copies of the DTR cutoff summary query with controller-local helper methods, keeping the logic inside `TimeLogsCtrl` because it is currently only used by this report controller while making the report endpoints easier to scan and maintain.
      Verified scope: `TimeLogsCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited cutoff-summary consolidation is complete for the current `TimeLogsCtrl` methods and can be skipped on later passes unless more report paths start rebuilding the same query.
- [x] `2026-03-24` Dashboard employee-detail service cleanup and syntax fix.
      Notes: repaired `DashboardService`'s invalid default-parameter signature in `getDTRDetails()`, corrected the active-member filter in the department-members helper, and made `getEmployeeDetails()` assemble a coherent employee dashboard payload with today's DTR info plus same-team members while keeping the service-only surface local for now.
      Verified scope: `DashboardService`; touched PHP files pass syntax checks.
      Skip note: this audited dashboard employee-detail service slice is complete for the current service internals and can be skipped on later passes unless a controller/route is added to expose that payload.
- [x] `2026-03-24` Daily `tDtrBranch` row initialization extraction for timekeeping flows.
      Notes: extracted the repeated “ensure daily DTR row exists” logic into `TimekeepingRenderedLogService`, reused it inside the rendered-log workflow itself, and repointed `ManagersLogsEncodingCtrl`, `ManagersAttendanceCtrl`, and `FaceRecogCtrl` to the shared helper instead of rebuilding the same create-if-missing block inline.
      Verified scope: `TimekeepingRenderedLogService`, `ManagersLogsEncodingCtrl`, `ManagersAttendanceCtrl`, and `FaceRecogCtrl`; touched PHP files pass syntax checks.
      Skip note: this audited daily `tDtrBranch` initialization pattern is complete for the current shared call sites, including the remaining `StaffSchedulingCtrl` create-if-missing branch, and can be skipped on later passes unless new inline copies are introduced.
- [x] `2026-03-24` Shared DTR computation extraction from `ComputationCtrl`.
      Notes: extracted the shared flexi-time, overtime, late, undertime, night-differential, absent, and related helper calculations into `TimekeepingComputationService`, repointed `DailyLogsRecordCtrl` to the shared service, and removed the last active controller-to-controller instantiation of `ComputationCtrl`.
      Verified scope: `TimekeepingComputationService` and `DailyLogsRecordCtrl`; touched PHP files pass syntax checks, `rg -F 'new ComputationCtrl(' app` is clean, and the controller/service import audit no longer finds `use App\\Http\\Controllers\\...` inside `app/Http/Controllers` or `app/Services`.
      Skip note: `ComputationCtrl` remains as the HTTP/controller entry point for the broader timekeeping module and can be thinned further in later passes without reintroducing controller coupling.
- [x] `2026-03-24` Backend documentation baseline in `documentation/`.
      Notes: added practical docs for project overview, backend architecture, controller conventions, service/helper usage, route rules, print standards, query guidelines, and the standard pattern for adding new endpoints.
      Verified scope: the `documentation` folder now contains the expected backend docs plus an index `README.md`, and the content reflects the current refactor direction and compatibility policy.
      Skip note: update these docs when route structure, shared services, or print contracts materially change.
- [x] `2026-03-25` Incremental POST print-route standardization for loan and advances ledger reports.
      Notes: extracted the shared ledger print-data assembly into `FinancialLedgerPrintService`, moved the repeated report-print queries out of `LoanLedgerCtrl` and `AdvancesLedgerCtrl`, added POST print endpoints for request-payload-driven blob responses, and kept the legacy GET routes as compatibility wrappers.
      Verified scope: `LoanLedgerCtrl`, `AdvancesLedgerCtrl`, `FinancialLedgerPrintService`, and their route definitions in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this ledger-print slice is complete for these two report modules and can be skipped on later passes unless their print payload contracts change or the remaining report print endpoints are standardized.
- [x] `2026-03-25` Incremental POST print-route standardization for employee document prints.
      Notes: extracted COE, training-certificate, and personnel-record print payload assembly into `EmployeeDocumentPrintService`, removed the bulky print-query setup from the corresponding employee controllers, added POST print endpoints for payload-driven blob responses, and kept the legacy GET routes as compatibility wrappers.
      Verified scope: `COECtrl`, `CertificatesCtrl`, `EmploymentRecordsCtrl`, `EmployeeDocumentPrintService`, and the affected route definitions in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this employee-document print slice is complete for the current COE, certificate, and personnel-record endpoints and can be skipped on later passes unless their print contracts or underlying document data requirements change.
- [x] `2026-03-25` Training-bond print extraction and shared company-approver lookup cleanup.
      Notes: extended `EmployeeDocumentPrintService` with the shared training-bond print payload builder, added POST print endpoints for the notice and contract flows, and moved the repeated executive/company approver lookup into `EmployeeLookupService` so `TrainingBondCtrl` and `DisciplinaryActionCtrl` no longer keep private copies of that query.
      Verified scope: `TrainingBondCtrl`, `DisciplinaryActionCtrl`, `EmployeeDocumentPrintService`, `EmployeeLookupService`, and the affected route definitions in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this training-bond/company-approver slice is complete for the current audited call sites and can be skipped on later passes unless more company-approver copies are introduced or the training-bond print payload changes.
- [x] `2026-03-25` WAIR and overtime-authorization print payload extraction with POST route support.
      Notes: extracted the shared WAIR and overtime-authorization print payload assembly into `ReportDocumentPrintService`, removed duplicated record/branch lookup logic from the report controllers, added POST print endpoints plus a POST extract endpoint for overtime authorization, and kept the legacy GET routes as compatibility wrappers.
      Verified scope: `WAIRCtrl`, `OvertimeAuthorizationCtrl`, `ReportDocumentPrintService`, and the affected route definitions in `denmark-routes.php`; touched PHP files pass syntax checks.
      Skip note: this WAIR/overtime print slice is complete for the current form/report endpoints and can be skipped on later passes unless their payload contracts change or the remaining report print families are standardized.

### Follow-up Notes

- The PHP 8.3 parameter-order deprecation warnings observed during verification were resolved in `DataFetchCtrl` and `AnalyticsCtrl` during the continued refactor pass.

### Pending Main Tasks

- [ ] A. Controller audit
- [ ] B. Duplicate query audit
- [ ] C. Route cleanup
- [ ] D. Print flow unification
- [ ] E. Shared helper/service extraction
- [x] F. Documentation generation

## Goal

Refactor the Laravel API into a cleaner, more maintainable, and more consistent backend structure. The current codebase appears to have duplicated queries, repeated logic across controllers, inconsistent route and print behavior, and controller methods that are too large or too coupled.

Use this guide as the working instruction set for the refactor.

---

## Primary Refactor Objectives

### 1. Clean up controllers and keep them focused

Controllers should become thin orchestration layers only.

Expected controller behavior:

- accept the request
- validate incoming data or call a Form Request
- delegate business logic to services, actions, or helpers
- return a consistent response format
- avoid embedding large query logic directly in controller methods
- avoid mixing validation, querying, formatting, and side effects in one long method

Refactor goals:

- break down large controller methods into smaller service-level responsibilities
- remove dead code and temporary logic
- use clearer naming for controller methods
- make controller methods easy to scan and reason about

### 2. Remove duplicate queries across controllers

Many controllers likely repeat the same or very similar queries.

Refactor goals:

- identify duplicated queries and repeated query patterns
- move reusable query logic to one shared place
- avoid rewriting the same `where`, `join`, `select`, and conditional query blocks in multiple controllers
- centralize shared retrieval logic so it can be maintained in one place

Recommended approaches:

- query scopes on models for common filters
- dedicated repository or query service classes for more complex shared queries
- service classes for business workflows that combine multiple queries
- helpers only for lightweight reusable logic, not for everything

Expected outcome:

- one source of truth for repeated query logic
- easier updates when schema or business rules change
- less risk of inconsistent behavior between endpoints

### 3. Prevent controller-to-controller function usage for non-shared logic

Functions that are not intended to be reused globally should not be called from other controllers.

Rules:

- controllers should not depend on methods from other controllers just to reuse logic
- do not call one controller from another controller
- logic shared across multiple modules should be extracted into a service, action, repository, or helper
- logic only needed inside one controller should stay private/protected inside that controller or move to a dedicated local service if it is large

Expected outcome:

- clear boundaries between controllers
- no hidden coupling between modules
- easier testing and maintenance

### 4. Standardize reusable backend logic into shared helpers/services

Some functions are reusable across the whole project and should live in one common shared place instead of being reimplemented per controller.

Refactor goals:

- extract globally reusable logic into one shared helper/service layer
- use a dedicated helper controller only if that is a project requirement, but prefer services/helpers for non-HTTP logic
- shared logic should not remain scattered across unrelated controllers

Recommended shared areas:

- printing preparation
- signatory retrieval
- branch-based filters
- common employee lookups
- period/date normalization
- common status/approval handling
- reusable report formatting logic
- shared reference lookups

Suggested structure:

- `app/Services/`
- `app/Actions/`
- `app/Repositories/`
- `app/Helpers/`
- if strictly required by project convention, one `CommonHelperController` or similarly named shared controller for controller-level delegation, but business logic should still live below that layer

Important rule:

- do not move everything into one giant helper
- only move truly reusable logic there
- keep domain-specific logic inside its proper service/domain layer

### 5. Improve route structure and consistency

Routes should be organized, readable, and predictable.

Refactor goals:

- group related routes by domain/module
- use consistent naming conventions
- clean up route definitions that are too noisy or inconsistent
- avoid ambiguous route names and mixed HTTP semantics
- keep route files manageable

Recommended route improvements:

- group by prefix and middleware
- use controller grouping consistently
- use route names where helpful
- align verbs with actions
- make printing routes explicit and standardized
- reduce scattered definitions across route files

Example route concerns to clean:

- mixed GET/POST behavior for similar actions
- inconsistent naming between modules
- print routes not following one pattern
- routes that expose technical internals instead of business intent

### 6. Standardize all print endpoints to POST

Printing should be standardized to POST endpoints so the frontend can request the file once and receive a blob response directly.

Reason:
The frontend is being updated to use blob responses, and double-calling a print endpoint just to `window.open` a second GET request should be avoided.

Refactor goals:

- convert print endpoints to POST where appropriate
- make print requests generate and return the file directly in the response
- avoid POST-to-prepare followed by GET-to-fetch patterns unless absolutely necessary
- make all print handlers consistent in route naming, controller structure, and response shape

Expected print behavior:

- one frontend action
- one API request
- one blob/file response
- no second fetch just to open the print document

Recommended standard:

- route pattern like `/module/print-something`
- HTTP method: `POST`
- response: PDF/file stream/blob-friendly response
- shared print generation logic extracted into common print services/helpers where possible

### 7. Improve query quality and readability

Queries should be easier to read, maintain, and optimize.

Refactor goals:

- simplify repeated condition blocks
- reduce deeply nested conditional query building when possible
- centralize recurring joins and filters
- use explicit naming for computed values
- replace duplicated raw SQL fragments with reusable scopes/services where practical
- improve transaction usage and keep transaction boundaries clear
- make validation and precondition checks obvious

Query cleanup priorities:

- repeated branch filters
- repeated date range filters
- repeated employee/activity lookup logic
- repeated approval state checks
- repeated signatory queries
- repeated report-print preparation queries
- repeated posting/printing state checks

When improving queries:

- preserve existing behavior unless clearly fixing a bug
- avoid premature over-abstraction
- prefer readability and consistency
- use eager loading where it reduces repeated queries
- use transactions only where a workflow must be atomic
- remove redundant calls and duplicate fetches

### 8. Clean conditional logic and method flow

A major goal is to make conditions and function flow easier to follow.

Refactor goals:

- reduce long nested `if/else` blocks where a clearer structure is possible
- extract meaningful boolean checks into named methods
- normalize repeated validation/precondition checks
- use early returns for invalid conditions
- keep one method responsible for one main task
- separate data gathering from mutation/update logic
- separate validation from action execution where practical

Expected outcome:

- easier debugging
- easier onboarding for future developers
- less fragile code when adding new rules

### 9. Add project documentation in a dedicated `documentation` folder

Create a separate folder named `documentation` for backend/project documentation.

The refactor should add useful documentation, not just code cleanup.

Minimum expected docs:

- project overview
- folder structure explanation
- route/module overview
- print flow standard
- service/helper usage guide
- query/repository conventions
- controller conventions
- naming conventions
- setup/run notes if missing
- known patterns for adding new endpoints
- known patterns for adding new print endpoints

Suggested folder structure:

```text
documentation/
  project-overview.md
  backend-architecture.md
  controller-guidelines.md
  service-and-helper-guidelines.md
  route-guidelines.md
  printing-standard.md
  query-guidelines.md
  adding-new-endpoints.md
```

Documentation goals:

- help future developers understand the architecture
- document the new refactor standards
- reduce tribal knowledge
- make the project easier to extend consistently

---

## Refactor Rules

### Controller rules

- controllers must stay thin
- do not duplicate business logic across controllers
- do not call other controllers for non-shared behavior
- move reusable workflows into services/actions/helpers
- use Form Requests where helpful for validation
- return consistent responses

### Service/helper rules

- shared reusable logic goes into services/actions/helpers, not random controllers
- keep helpers small and focused
- avoid a giant god-helper class
- domain-specific logic should remain in domain services
- if a shared helper controller is required by project convention, it should delegate to service classes rather than hold all business logic itself

### Query rules

- avoid duplicate queries across modules
- extract common query patterns
- use query scopes/repositories/services where they improve maintainability
- clean up repeated `where` conditions and joins
- minimize duplicated raw SQL
- keep transactional workflows explicit

### Route rules

- standardize prefixes and module grouping
- standardize route naming
- make print routes POST
- keep route files readable
- avoid mixed patterns for similar actions

### Print rules

- all print endpoints should use POST unless there is a strong technical reason otherwise
- responses should support blob/file streaming directly
- avoid double-request print flows
- reuse common print generation patterns
- centralize print response handling where possible

### Documentation rules

- documentation must reflect actual architecture after refactor
- docs should be practical and concise
- include examples where helpful
- keep documentation in the `documentation` folder

---

## Suggested Target Structure

```text
app/
  Http/
    Controllers/
      Finance/
      HR/
      Treasury/
      Common/
    Requests/
  Services/
    Common/
    Finance/
    HR/
    Treasury/
    Print/
  Actions/
  Repositories/
  Helpers/
  Models/
documentation/
  project-overview.md
  backend-architecture.md
  controller-guidelines.md
  service-and-helper-guidelines.md
  route-guidelines.md
  printing-standard.md
  query-guidelines.md
  adding-new-endpoints.md
routes/
  api.php
  modules/
```

---

## Specific Cleanup Tasks for Codex

### A. Controller audit

Inspect all controllers and identify:

- oversized methods
- repeated validation logic
- repeated query logic
- controller-to-controller dependencies
- mixed responsibilities inside single methods
- print methods not following the desired standard

Refactor output should:

- reduce controller size
- improve readability
- move logic to services/actions/helpers

### B. Duplicate query audit

Search across controllers and services for:

- repeated joins
- repeated branch filters
- repeated employee lookups
- repeated period/date filters
- repeated posting/printing checks
- repeated signatory lookups
- repeated approval checks

Refactor output should:

- consolidate duplicate query logic
- create shared query helpers/scopes/repositories where appropriate

### C. Route cleanup

Audit routes for:

- inconsistent verbs
- duplicate patterns
- noisy definitions
- print endpoints using GET or mixed behavior
- non-standard route naming

Refactor output should:

- standardize modules and prefixes
- convert print routes to POST
- align route patterns across modules

### D. Print flow unification

Find all print endpoints and classify the current behavior:

- direct print response
- prepare then fetch
- GET-based print
- mixed endpoint contracts

Refactor output should:

- convert all practical print flows to a one-call POST response
- reuse shared print generation logic
- make frontend blob consumption straightforward

### E. Shared helper/service extraction

Identify logic currently repeated in multiple controllers and extract it into:

- services
- actions
- repositories
- helpers
- if needed by project convention, a shared helper controller entry point

Refactor output should:

- reduce duplication
- improve reuse
- preserve clear module ownership

### F. Documentation generation

Create the `documentation` folder and add documentation for:

- architecture
- routing
- printing
- services/helpers
- controller conventions
- queries and maintainability rules

---

## Expected Refactor Outcomes

After refactor, the backend should have:

- thinner controllers
- fewer duplicate queries
- no unnecessary controller-to-controller calls
- reusable shared logic in proper common layers
- cleaner route organization
- POST-based standardized print endpoints
- one-call blob-friendly print behavior for the UI
- cleaner conditions and method flow
- better maintainability and readability
- a dedicated `documentation` folder describing the project structure and conventions

---

## Constraints

- preserve existing behavior unless clearly fixing a bug
- do not break API contracts unless needed for route/print standardization
- prefer incremental refactor over risky rewrites
- avoid over-engineering
- improve readability, reuse, and consistency first
- keep module ownership clear even when extracting shared logic
- do not move every function into a helper; only move what is truly reusable

---

## Priority Order

1. remove duplicate queries and repeated business logic
2. stop controller-to-controller coupling
3. standardize print routes to POST and one-call print responses
4. clean and reorganize routes
5. extract reusable shared logic into services/helpers/actions
6. simplify conditions and large controller methods
7. add the `documentation` folder and write the project docs

---

## Deliverables Expected from Codex

- summary of controllers cleaned up
- list of duplicate queries consolidated
- list of reusable services/helpers/actions created
- list of controller-to-controller dependencies removed
- summary of route cleanup
- list of print endpoints converted to POST
- summary of query/readability improvements
- created `documentation` folder with backend docs
- notes on areas that could not be fully unified due to project constraints

---

## Final Instruction to Codex

Refactor the Laravel API with emphasis on maintainability, cleaner controllers, reusable shared logic, cleaner queries, and route consistency. Remove duplicate queries, prevent unnecessary controller-to-controller reuse, standardize all print endpoints to POST so the frontend can consume a direct blob/file response in one request, and create a `documentation` folder that explains the project architecture and conventions. Keep behavior intact while making the backend easier to extend, debug, and maintain.
