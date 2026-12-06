<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Mail\Exceptions\SendingError;
use Espo\Core\Utils\Log;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;
use Throwable;

/**
 * Evaluates Lead inactivity and sends idempotent reminder emails to assigned salespeople.
 */
class SmartReminderService
{
    /** @var string[] */
    private const array INELIGIBLE_STATUSES = [
        Lead::STATUS_CONVERTED,
        Lead::STATUS_RECYCLED,
        Lead::STATUS_DEAD,
    ];

    public function __construct(
        private EntityManager $entityManager,
        private LeadHistoryReader $historyReader,
        private SmartReminderConfig $config,
        private EspoReminderEmailDispatcher $emailDispatcher,
        private Log $log,
    ) {}

    /**
     * Evaluate reminder eligibility and inactivity metrics for a single Lead without sending email.
     *
     * @return array<string, mixed>
     */
    public function evaluateLead(Lead $lead, ?DateTimeImmutable $now = null): array
    {
        $utc = new DateTimeZone('UTC');
        $displayTz = $this->config->getTimeZone();
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);

        $history = $this->historyReader->read($lead, $nowUtc);
        /** @var ?DateTimeImmutable $lastContactedAt */
        $lastContactedAt = $history['lastContactedAt'];
        /** @var DateTimeImmutable $referenceAt */
        $referenceAt = $history['referenceAt'];
        $hasContactHistory = (bool) $history['hasContactHistory'];

        $elapsedSeconds = max(0, $nowUtc->getTimestamp() - $referenceAt->getTimestamp());
        $inactiveDays = intdiv($elapsedSeconds, 86400);
        $thresholdDays = $this->config->getInactivityDays();

        $referenceKey = $this->buildReferenceKey($referenceAt, $hasContactHistory);
        $storedReference = $this->nullableString($lead->get('smartReminderLastContactReference'));
        $alreadyRemindedForPeriod = $storedReference !== null && $storedReference === $referenceKey;

        $eligibility = $this->checkEligibility($lead, $inactiveDays, $thresholdDays, $alreadyRemindedForPeriod);

        $leadEmail = $this->extractValidEmailString($lead->get('emailAddress'));
        $storedStatus = $this->nullableString($lead->get('smartReminderStatus'));

        if (!$eligibility['eligible'] && $eligibility['reason'] === 'already_reminded') {
            $reminderStatus = 'Reminded';
        } elseif ($inactiveDays < $thresholdDays && $hasContactHistory) {
            $reminderStatus = 'Contacted';
        } elseif ($storedStatus !== null && $alreadyRemindedForPeriod) {
            $reminderStatus = $storedStatus;
        } elseif (!$eligibility['eligible'] && in_array($eligibility['reason'], ['converted_or_inactive_status', 'deleted', 'missing_assigned_user', 'missing_salesperson_email'], true)) {
            $reminderStatus = 'Skipped';
        } else {
            $reminderStatus = 'Pending';
        }

        $lastSentRaw = $this->nullableString($lead->get('smartReminderLastSentAt'));
        $lastSentFormatted = null;
        if ($lastSentRaw !== null) {
            try {
                $lastSentFormatted = (new DateTimeImmutable($lastSentRaw, $utc))
                    ->setTimezone($displayTz)
                    ->format(DateTimeImmutable::ATOM);
            } catch (Throwable) {
                $lastSentFormatted = $lastSentRaw;
            }
        }

        return [
            'leadId' => (string) $lead->getId(),
            'leadName' => $this->resolveLeadName($lead),
            'companyName' => $this->nullableString($lead->get('accountName')),
            'emailAddress' => $leadEmail,
            'status' => $this->nullableString($lead->get('status')) ?? Lead::STATUS_NEW,
            'assignedUserId' => $eligibility['assignedUserId'],
            'assignedUserName' => $eligibility['assignedUserName'],
            'assignedUserEmail' => $eligibility['assignedUserEmail'],
            'hasContactHistory' => $hasContactHistory,
            'lastContactedAt' => $lastContactedAt?->setTimezone($displayTz)->format(DateTimeImmutable::ATOM),
            'referenceAt' => $referenceAt->setTimezone($displayTz)->format(DateTimeImmutable::ATOM),
            'referenceKey' => $referenceKey,
            'inactiveDays' => $inactiveDays,
            'thresholdDays' => $thresholdDays,
            'alreadyReminded' => $alreadyRemindedForPeriod,
            'eligible' => $eligibility['eligible'],
            'ineligibilityReason' => $eligibility['reason'],
            'reminderStatus' => $reminderStatus,
            'lastReminderSentAt' => $lastSentFormatted,
            'timeZone' => $displayTz->getName(),
            'suggestedNextAction' => $this->determineNextAction($lead, $leadEmail !== null, $hasContactHistory, $inactiveDays),
            'recordUrl' => $this->buildRecordUrl((string) $lead->getId()),
        ];
    }

    /**
     * Evaluate and (when eligible) dispatch a reminder email for a single Lead.
     *
     * @return array<string, mixed>
     */
    public function processLead(Lead $lead, ?DateTimeImmutable $now = null, bool $dryRun = false): array
    {
        $utc = new DateTimeZone('UTC');
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);
        $evaluation = $this->evaluateLead($lead, $nowUtc);

        if (!$evaluation['eligible']) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => $evaluation['ineligibilityReason'],
                'evaluation' => $evaluation,
            ];
        }

        if (!$this->emailDispatcher->isConfigured()) {
            $this->log->warning('Smart lead reminder skipped: outbound CRM email is not configured.', [
                'leadId' => $evaluation['leadId'],
            ]);

            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'skipped',
                'reason' => 'email_not_configured',
                'evaluation' => $evaluation,
            ];
        }

        $subject = $this->buildEmailSubject($evaluation);
        $body = $this->buildEmailBody($evaluation);
        $recipient = (string) $evaluation['assignedUserEmail'];

        if ($dryRun) {
            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'dry_run',
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'evaluation' => $evaluation,
            ];
        }

        $maxRetries = $this->config->getMaxRetries();
        $lastException = null;
        $sent = false;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            try {
                $this->emailDispatcher->send(
                    $recipient,
                    $subject,
                    $body,
                    Lead::ENTITY_TYPE,
                    (string) $lead->getId()
                );
                $sent = true;
                break;
            } catch (SendingError $e) {
                $lastException = $e;
                $this->log->warning('Transient error sending smart lead reminder email.', [
                    'leadId' => $evaluation['leadId'],
                    'attempt' => $attempt + 1,
                    'maxAttempts' => $maxRetries + 1,
                    'error' => $this->truncateError($e->getMessage()),
                ]);
            } catch (Throwable $e) {
                $lastException = $e;
                $this->log->error('Unexpected failure sending smart lead reminder email.', [
                    'leadId' => $evaluation['leadId'],
                    'error' => $this->truncateError($e->getMessage()),
                ]);
                break;
            }
        }

        if (!$sent) {
            $errorMsg = $lastException !== null ? $this->truncateError($lastException->getMessage()) : 'Email delivery failed.';
            $lead->set('smartReminderLastError', $errorMsg);
            $this->entityManager->saveEntity($lead, ['silent' => true]);

            return [
                'leadId' => $evaluation['leadId'],
                'action' => 'failed',
                'reason' => 'email_delivery_failed',
                'error' => $errorMsg,
                'evaluation' => $evaluation,
            ];
        }

        $sentAtStr = $nowUtc->format('Y-m-d H:i:s');
        $lead->set('smartReminderStatus', 'Reminded');
        $lead->set('smartReminderLastSentAt', $sentAtStr);
        $lead->set('smartReminderLastContactReference', $evaluation['referenceKey']);
        $lead->set('smartReminderLastError', null);
        $this->entityManager->saveEntity($lead, ['silent' => true]);

        $this->log->info('Sent automated smart follow-up reminder for inactive Lead.', [
            'leadId' => $evaluation['leadId'],
            'assignedUserId' => $evaluation['assignedUserId'],
            'inactiveDays' => $evaluation['inactiveDays'],
        ]);

        return [
            'leadId' => $evaluation['leadId'],
            'action' => 'reminded',
            'recipient' => $recipient,
            'subject' => $subject,
            'body' => $body,
            'evaluation' => $evaluation,
        ];
    }

    /**
     * Scan active, assigned Leads and process smart reminders in bounded batches.
     *
     * @return array{scanned: int, reminded: int, skipped: int, failed: int}
     */
    public function processAllEligibleLeads(?DateTimeImmutable $now = null, bool $dryRun = false): array
    {
        $batchSize = $this->config->getBatchSize();
        $leads = $this->entityManager
            ->getRDBRepository(Lead::ENTITY_TYPE)
            ->where([
                'deleted' => false,
                'status!=' => self::INELIGIBLE_STATUSES,
                'assignedUserId!=' => null,
            ])
            ->order('modifiedAt', 'ASC')
            ->limit(0, $batchSize)
            ->find();

        $summary = [
            'scanned' => 0,
            'reminded' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        foreach ($leads as $lead) {
            if (!$lead instanceof Lead) {
                continue;
            }

            $summary['scanned']++;
            $result = $this->processLead($lead, $now, $dryRun);

            if ($result['action'] === 'reminded' || $result['action'] === 'dry_run') {
                $summary['reminded']++;
            } elseif ($result['action'] === 'failed') {
                $summary['failed']++;
            } else {
                $summary['skipped']++;
            }
        }

        return $summary;
    }

    /**
     * @return array{
     *   eligible: bool,
     *   reason: ?string,
     *   assignedUserId: ?string,
     *   assignedUserName: ?string,
     *   assignedUserEmail: ?string
     * }
     */
    private function checkEligibility(
        Lead $lead,
        int $inactiveDays,
        int $thresholdDays,
        bool $alreadyRemindedForPeriod,
    ): array {
        $assignedUserId = $this->nullableString($lead->get('assignedUserId'));
        $assignedUserName = $this->nullableString($lead->get('assignedUserName'));
        $assignedUserEmail = null;

        if ($assignedUserId !== null) {
            $user = $this->entityManager->getEntityById(User::ENTITY_TYPE, $assignedUserId);
            if ($user instanceof User) {
                if ($assignedUserName === null) {
                    $assignedUserName = $this->nullableString($user->get('name')) ?? $this->nullableString($user->get('userName'));
                }
                if ($user->get('isActive') !== false) {
                    $assignedUserEmail = $this->extractValidEmailString($user->get('emailAddress'));
                }
            } else {
                $assignedUserId = null;
            }
        }

        if ($lead->get('deleted')) {
            return $this->ineligible('deleted', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        $status = (string) ($lead->get('status') ?? '');
        $convertedAt = $this->nullableString($lead->get('convertedAt'));
        if (in_array($status, self::INELIGIBLE_STATUSES, true) || $convertedAt !== null) {
            return $this->ineligible('converted_or_inactive_status', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        if ($assignedUserId === null) {
            return $this->ineligible('missing_assigned_user', null, null, null);
        }

        if ($assignedUserEmail === null) {
            return $this->ineligible('missing_salesperson_email', $assignedUserId, $assignedUserName, null);
        }

        if ($inactiveDays < $thresholdDays) {
            return $this->ineligible('below_inactivity_threshold', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        if ($alreadyRemindedForPeriod) {
            return $this->ineligible('already_reminded', $assignedUserId, $assignedUserName, $assignedUserEmail);
        }

        return [
            'eligible' => true,
            'reason' => null,
            'assignedUserId' => $assignedUserId,
            'assignedUserName' => $assignedUserName,
            'assignedUserEmail' => $assignedUserEmail,
        ];
    }

    /**
     * @return array{
     *   eligible: false,
     *   reason: string,
     *   assignedUserId: ?string,
     *   assignedUserName: ?string,
     *   assignedUserEmail: ?string
     * }
     */
    private function ineligible(
        string $reason,
        ?string $assignedUserId,
        ?string $assignedUserName,
        ?string $assignedUserEmail,
    ): array {
        return [
            'eligible' => false,
            'reason' => $reason,
            'assignedUserId' => $assignedUserId,
            'assignedUserName' => $assignedUserName,
            'assignedUserEmail' => $assignedUserEmail,
        ];
    }

    private function buildEmailSubject(array $evaluation): string
    {
        return sprintf(
            '[EspoCRM Follow-Up Reminder] %s inactive for %d day(s)',
            $evaluation['leadName'],
            $evaluation['inactiveDays']
        );
    }

    private function buildEmailBody(array $evaluation): string
    {
        $leadName = $this->escapeHtml($evaluation['leadName']);
        $companyName = $this->escapeHtml($evaluation['companyName'] ?? 'Not specified');
        $emailAddress = $this->escapeHtml($evaluation['emailAddress'] ?? 'Not provided');
        $lastContactText = $evaluation['lastContactedAt'] !== null
            ? $this->escapeHtml($evaluation['lastContactedAt'])
            : $this->escapeHtml('No prior logged contact (created ' . $evaluation['referenceAt'] . ')');
        $inactiveDays = (int) $evaluation['inactiveDays'];
        $nextAction = $this->escapeHtml($evaluation['suggestedNextAction']);
        $recordUrl = $this->escapeHtml($evaluation['recordUrl']);

        return <<<HTML
<p>Hello,</p>
<p>This is an automated follow-up reminder for an active Lead that has had no logged contact for <strong>{$inactiveDays} day(s)</strong>.</p>
<table cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#dcdcdc;">
  <tr><th align="left">Lead Name</th><td>{$leadName}</td></tr>
  <tr><th align="left">Company Name</th><td>{$companyName}</td></tr>
  <tr><th align="left">Email Address</th><td>{$emailAddress}</td></tr>
  <tr><th align="left">Last Contacted</th><td>{$lastContactText}</td></tr>
  <tr><th align="left">Inactive Days</th><td>{$inactiveDays}</td></tr>
  <tr><th align="left">Suggested Next Action</th><td>{$nextAction}</td></tr>
</table>
<p><a href="{$recordUrl}">Open Lead Record in EspoCRM</a></p>
HTML;
    }

    private function determineNextAction(Lead $lead, bool $hasLeadEmail, bool $hasContactHistory, int $inactiveDays): string
    {
        if (!$hasLeadEmail) {
            return 'Lead has no valid email address; place a phone call or verify contact details in CRM.';
        }

        if ($lead->get('doNotCall')) {
            return 'Send a concise follow-up email (Do Not Call is enabled on this lead).';
        }

        if (!$hasContactHistory) {
            return sprintf('Send an introductory outreach email or call after %d days of waiting.', $inactiveDays);
        }

        return sprintf('Send a personalized follow-up email or schedule a check-in call (%d days since last contact).', $inactiveDays);
    }

    private function buildReferenceKey(DateTimeImmutable $referenceAt, bool $hasContactHistory): string
    {
        $prefix = $hasContactHistory ? 'contact:' : 'created:';

        return $prefix . $referenceAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function resolveLeadName(Lead $lead): string
    {
        $name = $this->nullableString($lead->get('name'));
        if ($name !== null) {
            return $name;
        }

        $first = $this->nullableString($lead->get('firstName')) ?? '';
        $last = $this->nullableString($lead->get('lastName')) ?? '';
        $combined = trim($first . ' ' . $last);

        if ($combined !== '') {
            return $combined;
        }

        return $this->nullableString($lead->get('accountName'))
            ?? $this->nullableString($lead->get('emailAddress'))
            ?? 'Lead #' . (string) $lead->getId();
    }

    private function buildRecordUrl(string $leadId): string
    {
        return $this->config->getSiteUrl() . '/#Lead/view/' . rawurlencode($leadId);
    }

    private function extractValidEmailString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $trimmed;
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function truncateError(string $message): string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($message)) ?? 'Email error';

        if (mb_strlen($clean, 'UTF-8') > 240) {
            return mb_substr($clean, 0, 237, 'UTF-8') . '...';
        }

        return $clean;
    }

    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
