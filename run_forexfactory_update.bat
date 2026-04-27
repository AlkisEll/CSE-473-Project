@echo off
REM ================================================================
REM  CryptoPredictX — ForexFactory Calendar Update
REM  Downloads the ForexFactory weekly XML feed, saves it to
REM  output\calendar_cache.xml, and upserts events into MySQL.
REM
REM  USAGE
REM  -----
REM    Double-click  OR  run from cmd / PowerShell:
REM      C:\xampp\htdocs\CryptoPredictX\run_forexfactory_update.bat
REM
REM  LOGS
REM  ----
REM    logs\forexfactory_update_log.txt
REM
REM  ================================================================
REM  SCHEDULE WITH WINDOWS TASK SCHEDULER
REM  ================================================================
REM
REM  Option A — GUI (Task Scheduler)
REM  --------------------------------
REM  1. Open Task Scheduler:  Win+R → taskschd.msc → Enter
REM  2. Action menu → "Create Basic Task..."
REM  3. Name:     CryptoPredictX ForexFactory Update
REM     Description: Downloads ForexFactory XML and refreshes MySQL.
REM  4. Trigger:  Daily  (or choose "When the computer starts"
REM               for an always-on machine).
REM  5. Action:   Start a Program
REM       Program/script:
REM         C:\xampp\htdocs\CryptoPredictX\run_forexfactory_update.bat
REM  6. Finish.
REM  7. To run every 6 hours instead of once daily:
REM       Open the task → Triggers → Edit → tick
REM       "Repeat task every: 6 hours  for a duration of: 1 day"
REM  8. To allow on-demand runs:
REM       Right-click the task → Run
REM
REM  Option B — PowerShell one-liner (run as Administrator)
REM  -------------------------------------------------------
REM    $bat = "C:\xampp\htdocs\CryptoPredictX\run_forexfactory_update.bat"
REM    $action  = New-ScheduledTaskAction -Execute $bat
REM    $trigger = New-ScheduledTaskTrigger -Daily -At "06:00AM" `
REM                 -RepetitionInterval (New-TimeSpan -Hours 6)
REM    Register-ScheduledTask -TaskName "CryptoPredictX FF Update" `
REM      -Action $action -Trigger $trigger -RunLevel Highest
REM
REM  ================================================================

cd /d "C:\xampp\htdocs\CryptoPredictX"

if not exist logs mkdir logs

echo [%date% %time%] Starting ForexFactory update... >> logs\forexfactory_update_log.txt

py -3 python\update_forexfactory_data.py >> logs\forexfactory_update_log.txt 2>&1
set EXIT_CODE=%ERRORLEVEL%

if %EXIT_CODE% == 0 (
    echo [%date% %time%] ForexFactory update finished successfully. >> logs\forexfactory_update_log.txt
) else (
    echo [%date% %time%] ForexFactory update FAILED (exit code %EXIT_CODE%). >> logs\forexfactory_update_log.txt
)

echo. >> logs\forexfactory_update_log.txt

exit /b %EXIT_CODE%
