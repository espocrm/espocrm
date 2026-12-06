<?php

namespace Espo\Custom\Jobs;

use Espo\Core\Job\JobDataLess;
use Espo\Core\Utils\Log;
use Espo\Custom\Tools\SmartReminder\SmartReminderService;

/**
 * Scheduled job evaluating inactive Leads (default >= 3 days) and sending reminder emails.
 */
class ProcessSmartLeadReminders implements JobDataLess
{
    public function __construct(
        private SmartReminderService $smartReminderService,
        private Log $log,
    ) {}

    public function run(): void
    {
        $summary = $this->smartReminderService->processAllEligibleLeads();

        $this->log->info('Completed ProcessSmartLeadReminders scheduled job.', $summary);
    }
}
