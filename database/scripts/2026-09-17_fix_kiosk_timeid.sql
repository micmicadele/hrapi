/*
 * F1 repair: the face kiosk lookup (FaceRecogCtrl::getRenderedLogs, before
 * the fix in this same change) passed the employee's LevelID (1-4) as the
 * timeid argument instead of their real TimeID when it created today's
 * tDtrBranch row. That corrupted timeid was never auto-corrected (the
 * repair in TimekeepingRenderedLogService only fixes timeid == 0), so
 * every day-of computation for the affected row — late, undertime, absent,
 * overtime, night differential — ran against the wrong schedule (#LevelID
 * instead of the employee's real schedule).
 *
 * This only matters for rows where LevelID happens to be a *valid,
 * different* TimeID in lib_time_schedule; otherwise TimekeepingAttendance-
 * ContextService::getRequiredLogs already falls back to the real TimeID
 * when the LevelID schedule doesn't exist. Run PART 1 first and review the
 * row count and a sample of dates/employees before running PART 2. PART 2
 * only touches unposted (unfinalized) rows.
 *
 * After running PART 2, re-run ComputationCtrl::processDTR (GET
 * /api/utility/calculate/{employee_id}/{month}/{year}/{UserID}) for every
 * affected employee/period so late/UT/absent/OT/ND get recomputed against
 * the corrected schedule.
 */

-- =====================================================================
-- PART 1 — PREVIEW (read-only). Run this first and review the output.
-- =====================================================================
SELECT
    d.uniqueid,
    d.empid,
    d.trdate,
    d.timeid            AS current_timeid,   -- wrong: equals the employee's LevelID
    e.LevelID,
    e.TimeID             AS correct_timeid,
    d.posted,
    d.Remarks
FROM tDtrBranch d
JOIN tEmployee e
    ON e.EmpID = d.empid
WHERE d.timeid = e.LevelID
    AND d.timeid <> e.TimeID
    AND COALESCE(d.posted, 0) <> 1
    -- Exclude rows an approved Change Rest Day legitimately repointed to a
    -- different timeid (which could coincidentally equal a LevelID).
    AND NOT EXISTS (
        SELECT 1
        FROM tLBT_CdrHist c
        WHERE c.EmpId = d.empid
            AND c.FinalStatus = 1
            AND COALESCE(c.is_deleted, 0) = 0
            AND CAST(d.trdate AS DATE) IN (CAST(c.Date1 AS DATE), CAST(c.Date2 AS DATE))
    )
    -- Exclude rows Staff Scheduling deliberately set (it stamps this Remarks marker).
    AND (d.Remarks IS NULL OR d.Remarks NOT LIKE '%TIME ID was Auto set by PeopleHub Staff Scheduling%')
ORDER BY d.trdate, d.empid;


-- =====================================================================
-- PART 2 — REPAIR (writes). Only run after reviewing PART 1's output.
-- Touches unposted rows only, inside a transaction with a row-count check.
-- =====================================================================
BEGIN TRAN;

UPDATE d
SET d.timeid = e.TimeID
FROM tDtrBranch d
JOIN tEmployee e
    ON e.EmpID = d.empid
WHERE d.timeid = e.LevelID
    AND d.timeid <> e.TimeID
    AND COALESCE(d.posted, 0) <> 1
    AND NOT EXISTS (
        SELECT 1
        FROM tLBT_CdrHist c
        WHERE c.EmpId = d.empid
            AND c.FinalStatus = 1
            AND COALESCE(c.is_deleted, 0) = 0
            AND CAST(d.trdate AS DATE) IN (CAST(c.Date1 AS DATE), CAST(c.Date2 AS DATE))
    )
    AND (d.Remarks IS NULL OR d.Remarks NOT LIKE '%TIME ID was Auto set by PeopleHub Staff Scheduling%');

PRINT CONCAT('Rows updated: ', @@ROWCOUNT);

-- Review the PRINT output above, then either:
--   COMMIT TRAN;
-- or, if anything looks wrong:
--   ROLLBACK TRAN;
