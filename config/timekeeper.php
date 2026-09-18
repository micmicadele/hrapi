<?php

return [
    /*
    |--------------------------------------------------------------------
    | Punch Merge Window
    |--------------------------------------------------------------------
    |
    | Two biometric punches for the same employee/day that fall within
    | this many seconds of each other are treated as one event (double
    | taps / retry scans on the time clock). The nearest legitimate
    | punch gap observed in production (a lunch-out to lunch-in break)
    | is ~22 minutes, so the default is kept well below that.
    |
    */
    'punch_merge_window_seconds' => env('TIMEKEEPER_PUNCH_MERGE_WINDOW_SECONDS', 180),

    /*
    |--------------------------------------------------------------------
    | Overtime / Night-Differential Engine
    |--------------------------------------------------------------------
    |
    | Selects which implementation computes daily overtime and night
    | differential:
    |
    |   'legacy'     - the original in-controller methods
    |                  ComputationCtrl::computeOverTime / computeNightDiff.
    |                  Frozen; kept as the rollback target.
    |
    |   'refactored' - App\Services\Common\TimekeepingOvertimeService
    |                  (overtime) and App\Services\Common\TimekeepingNightDiffService
    |                  (night differential). Both share TimekeepingSpanService
    |                  and TimekeepingDay.
    |
    | Defaults to 'legacy' so deploying the refactor is inert until the
    | switch is flipped deliberately. To roll back a bad payroll run set
    | TIMEKEEPER_OVERTIME_ENGINE=legacy and run `php artisan config:clear`
    | - no code deploy required.
    |
    */
    'overtime_engine' => env('TIMEKEEPER_OVERTIME_ENGINE', 'refactored'),
];
