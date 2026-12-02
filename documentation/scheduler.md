# Scheduler

Laravel scheduled commands only run when the server invokes the scheduler every
minute. Add one system cron entry for the API project:

```cron
* * * * * cd /path/to/hr-api && php artisan schedule:run >> /dev/null 2>&1
```

For Windows Server Task Scheduler, create a task that runs every minute:

```powershell
php C:\path\to\hr-api\artisan schedule:run
```

Use the project folder as the task's start-in directory.

## Employee Evaluation Posting

Due employee evaluation forms are posted by the scheduled Artisan command:

```bash
php artisan evaluations:post-due
```

The command is registered in `app/Console/Kernel.php` and runs hourly through
Laravel's scheduler. It updates unposted, non-final, non-deleted evaluation
heads whose `PostDate` is due.

Useful checks:

```bash
php artisan schedule:list
php artisan evaluations:post-due --today=2026-08-24
```

Scheduler output for this job is appended to:

```text
storage/logs/evaluation-posting-schedule.log
```

## Calamity Fund Enrollment Approvals

Overdue calamity fund enrollment approvals are processed by the scheduled
Artisan command:

```bash
php artisan cfd:process-overdue-enrollment-approvals
```

The command is registered in `app/Console/Kernel.php` and runs hourly through
Laravel's scheduler. It forwards overdue verifier approvals and approves overdue
final approvals.

Scheduler output for this job is appended to:

```text
storage/logs/cfd-enrollment-approvals-schedule.log
```
