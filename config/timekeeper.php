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
];
