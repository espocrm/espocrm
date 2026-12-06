<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Log;
use Espo\Custom\Tools\AiSummarizer\GroqClient;
use Espo\Custom\Tools\AiSummarizer\GroqConfig;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;
use JsonException;

/**
 * Generates AI-suggested optimal follow-up dates and actions for a Lead using W5D5 Groq infrastructure,
 * with strict validation and deterministic fallback when Groq is unavailable.
 */
class FollowUpRecommendationService
{
    /** @var string[] */
    private const array ALLOWED_CONFIDENCE = ['high', 'medium', 'low'];

    private const int MAX_HORIZON_DAYS = 90;

    public function __construct(
        private Acl $acl,
        private EntityManager $entityManager,
        private User $user,
        private GroqClient $groqClient,
        private GroqConfig $groqConfig,
        private LeadHistoryReader $historyReader,
        private SmartReminderConfig $reminderConfig,
        private Log $log,
    ) {}

    /**
     * Suggest an optimal follow-up timestamp and action for the given Lead ID.
     *
     * @return array<string, mixed>
     * @throws Forbidden
     * @throws NotFound
     * @throws SummarizationException
     */
    public function suggestTiming(
        string $leadId,
        ?DateTimeImmutable $now = null,
        bool $allowFallback = true,
    ): array {
        $normalizedLeadId = $this->validateLeadId($leadId);
        $lead = $this->loadAuthorizedLead($normalizedLeadId);

        $utc = new DateTimeZone('UTC');
        $displayTz = $this->reminderConfig->getTimeZone();
        $nowUtc = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);
        $nowDisplay = $nowUtc->setTimezone($displayTz);

        $history = $this->historyReader->read($lead, $nowUtc);
        $hasContactHistory = (bool) $history['hasContactHistory'];
        $interactions = $history['interactions'];
        $upcoming = $history['upcoming'];

        $contextPayload = $this->buildSanitizedPromptContext($lead, $history, $nowDisplay);
        $systemPrompt = $this->buildSystemPrompt();
        $userPrompt = $this->buildUserPrompt($contextPayload);

        $this->log->info('Requesting AI follow-up timing recommendation for Lead.', [
            'userId' => $this->user->hasId() ? $this->user->getId() : null,
            'leadId' => $normalizedLeadId,
            'interactionCount' => count($interactions),
            'model' => $this->groqConfig->getModel(),
        ]);

        try {
            $rawContent = $this->groqClient->requestStructuredCompletion($systemPrompt, $userPrompt);
            $validated = $this->parseAndValidateAiResponse($rawContent, $nowUtc, $displayTz);

            return [
                'success' => true,
                'suggested_follow_up' => $validated['suggested_follow_up'],
                'confidence' => $validated['confidence'],
                'reason' => $validated['reason'],
                'recommended_action' => $validated['recommended_action'],
                'source' => 'groq_ai',
                'fallback' => false,
                'has_history' => $hasContactHistory,
                'interaction_count' => count($interactions),
                'upcoming_count' => count($upcoming),
                'model' => $this->groqConfig->getModel(),
            ];
        } catch (SummarizationException $e) {
            if (!$allowFallback) {
                throw $e;
            }

            $this->log->warning('Falling back to deterministic follow-up recommendation after AI error.', [
                'leadId' => $normalizedLeadId,
                'errorCode' => $e->getErrorCode(),
            ]);

            return $this->buildDeterministicFallback($lead, $history, $nowDisplay, $e);
        }
    }

    /**
     * Validate and normalize structured JSON returned by Groq.
     *
     * @return array{suggested_follow_up: string, confidence: string, reason: string, recommended_action: string}
     * @throws SummarizationException
     */
    public function parseAndValidateAiResponse(
        string $rawContent,
        DateTimeImmutable $nowUtc,
        DateTimeZone $displayTz,
    ): array {
        $trimmed = trim($rawContent);

        if ($trimmed === '') {
            throw SummarizationException::invalidResponse('AI provider returned an empty recommendation.');
        }

        try {
            $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->log->warning('Groq follow-up recommendation returned malformed JSON.');

            throw SummarizationException::invalidResponse('AI response was not valid JSON.', );
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw SummarizationException::invalidResponse('AI response must be a JSON object.');
        }

        $rawDate = $decoded['suggested_follow_up'] ?? null;
        if (!is_string($rawDate) || trim($rawDate) === '') {
            throw SummarizationException::invalidResponse('AI response is missing `suggested_follow_up`.');
        }

        $parsedDate = $this->parseAndValidateSuggestedDate(trim($rawDate), $nowUtc);
        if ($parsedDate === null) {
            throw SummarizationException::invalidResponse('AI response contained an invalid or past `suggested_follow_up` timestamp.');
        }

        $confidence = $decoded['confidence'] ?? null;
        if (!is_string($confidence) || !in_array(strtolower(trim($confidence)), self::ALLOWED_CONFIDENCE, true)) {
            throw SummarizationException::invalidResponse('AI response contained an invalid `confidence` level.');
        }

        $reason = $decoded['reason'] ?? null;
        if (!is_string($reason) || trim($reason) === '') {
            throw SummarizationException::invalidResponse('AI response is missing `reason`.');
        }

        $recommendedAction = $decoded['recommended_action'] ?? null;
        if (!is_string($recommendedAction) || trim($recommendedAction) === '') {
            throw SummarizationException::invalidResponse('AI response is missing `recommended_action`.');
        }

        return [
            'suggested_follow_up' => $parsedDate->setTimezone($displayTz)->format(DateTimeImmutable::ATOM),
            'confidence' => strtolower(trim($confidence)),
            'reason' => $this->sanitizeSingleLineText($reason, 500),
            'recommended_action' => $this->sanitizeSingleLineText($recommendedAction, 240),
        ];
    }

    /**
     * @throws SummarizationException
     */
    private function validateLeadId(string $leadId): string
    {
        $trimmed = trim($leadId);

        if ($trimmed === '' || strlen($trimmed) > 64 || !preg_match('/^[A-Za-z0-9_-]+$/', $trimmed)) {
            throw SummarizationException::invalidInput('Parameter `leadId` is required and must be a valid CRM ID.');
        }

        return $trimmed;
    }

    /**
     * @throws Forbidden
     * @throws NotFound
     */
    private function loadAuthorizedLead(string $leadId): Lead
    {
        if (!$this->user->hasId() || $this->user->isSystem()) {
            throw new Forbidden('Authentication is required to request follow-up recommendations.');
        }

        if (!$this->acl->checkScope(Lead::ENTITY_TYPE, Table::ACTION_READ)) {
            throw new Forbidden('Access denied for Lead records.');
        }

        $entity = $this->entityManager->getEntityById(Lead::ENTITY_TYPE, $leadId);

        if (!$entity instanceof Lead || $entity->get('deleted')) {
            throw new NotFound('Lead record was not found.');
        }

        if (!$this->acl->checkEntityRead($entity)) {
            throw new Forbidden('Access denied for the requested Lead record.');
        }

        return $entity;
    }

    /**
     * Build minimized, PII-safe lead & activity metadata for Groq prompt consumption.
     *
     * @param array<string, mixed> $history
     * @return array<string, mixed>
     */
    private function buildSanitizedPromptContext(Lead $lead, array $history, DateTimeImmutable $nowDisplay): array
    {
        $displayTz = $nowDisplay->getTimezone();

        $formattedInteractions = array_map(function (array $item) use ($displayTz): array {
            $ts = $item['timestamp'];
            try {
                $ts = (new DateTimeImmutable($ts))->setTimezone($displayTz)->format(DateTimeImmutable::ATOM);
            } catch (\Throwable) {
                // Keep original ISO timestamp if parsing fails.
            }

            return [
                'type' => $item['type'],
                'status' => $item['status'],
                'direction' => $item['direction'],
                'timestamp' => $ts,
                'summary' => $item['subject'],
            ];
        }, $history['interactions']);

        $formattedUpcoming = array_map(function (array $item) use ($displayTz): array {
            $ts = $item['timestamp'];
            try {
                $ts = (new DateTimeImmutable($ts))->setTimezone($displayTz)->format(DateTimeImmutable::ATOM);
            } catch (\Throwable) {
                // Keep original ISO timestamp if parsing fails.
            }

            return [
                'type' => $item['type'],
                'status' => $item['status'],
                'scheduledAt' => $ts,
                'summary' => $item['subject'],
            ];
        }, $history['upcoming']);

        /** @var DateTimeImmutable $referenceAt */
        $referenceAt = $history['referenceAt'];
        /** @var ?DateTimeImmutable $lastContactedAt */
        $lastContactedAt = $history['lastContactedAt'];

        $elapsedDays = intdiv(max(0, $nowDisplay->getTimestamp() - $referenceAt->getTimestamp()), 86400);

        return [
            'currentDateTime' => $nowDisplay->format(DateTimeImmutable::ATOM),
            'timeZone' => $displayTz->getName(),
            'leadMetadata' => [
                'status' => $lead->get('status') ?? Lead::STATUS_NEW,
                'source' => $lead->get('source') ?? '',
                'industry' => $lead->get('industry') ?? '',
                'doNotCall' => (bool) $lead->get('doNotCall'),
                'hasEmail' => is_string($lead->get('emailAddress')) && trim((string) $lead->get('emailAddress')) !== '',
                'inactiveDays' => $elapsedDays,
                'lastContactedAt' => $lastContactedAt?->setTimezone($displayTz)->format(DateTimeImmutable::ATOM),
            ],
            'hasInteractionHistory' => (bool) $history['hasContactHistory'],
            'pastInteractions' => $formattedInteractions,
            'upcomingPlannedActivities' => $formattedUpcoming,
        ];
    }

    private function buildSystemPrompt(): string
    {
        return implode("\n", [
            'You are a CRM sales scheduling assistant inside EspoCRM.',
            'Analyze ONLY the provided Lead metadata and real activity history timestamps.',
            'Return strictly valid JSON (no markdown fences) with these exact four keys:',
            '- "suggested_follow_up": ISO-8601 datetime with timezone offset strictly AFTER "currentDateTime" (within the next 30 days).',
            '- "confidence": one of "high", "medium", or "low".',
            '- "reason": concise 1-2 sentence explanation strictly grounded in the supplied history.',
            '- "recommended_action": concise actionable step (e.g., "Send a follow-up email", "Schedule a check-in call").',
            'STRICT RULES:',
            '1. NEVER invent or fabricate previous interactions, replies, or dates not present in the input.',
            '2. NEVER claim the lead prefers morning or evening unless explicit past interaction timestamps in the input demonstrate it.',
            '3. If pastInteractions is empty or limited, set confidence to "low", suggest a reasonable business-hour follow-up slot after currentDateTime, and clearly state in "reason" that the recommendation is based on limited interaction history.',
            '4. If doNotCall is true, recommend email or digital outreach instead of calling.',
        ]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildUserPrompt(array $context): string
    {
        return "Lead and activity context (JSON):\n" . json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function parseAndValidateSuggestedDate(string $value, DateTimeImmutable $nowUtc): ?DateTimeImmutable
    {
        // Require explicit date and time with offset or Z to prevent ambiguous bare dates.
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $value)) {
            return null;
        }

        try {
            $parsed = new DateTimeImmutable($value);
        } catch (\Throwable) {
            return null;
        }

        $parsedUtc = $parsed->setTimezone(new DateTimeZone('UTC'));
        if ($parsedUtc <= $nowUtc) {
            return null;
        }

        $maxFuture = $nowUtc->add(new DateInterval('P' . self::MAX_HORIZON_DAYS . 'D'));
        if ($parsedUtc > $maxFuture) {
            return null;
        }

        return $parsed;
    }

    /**
     * @param array<string, mixed> $history
     * @return array<string, mixed>
     */
    private function buildDeterministicFallback(
        Lead $lead,
        array $history,
        DateTimeImmutable $nowDisplay,
        SummarizationException $exception,
    ): array {
        $suggested = $this->computeNextBusinessSlot($nowDisplay);
        $hasContactHistory = (bool) $history['hasContactHistory'];
        $interactions = $history['interactions'];
        $hasEmail = is_string($lead->get('emailAddress')) && trim((string) $lead->get('emailAddress')) !== '';
        $doNotCall = (bool) $lead->get('doNotCall');

        if ($doNotCall || $hasEmail) {
            $recommendedAction = 'Send a follow-up email';
        } else {
            $recommendedAction = 'Place an introductory follow-up call or verify lead email';
        }

        $historySummary = $hasContactHistory
            ? sprintf('based on %d logged CRM interaction(s)', count($interactions))
            : 'based on limited interaction history';

        $reason = sprintf(
            'Deterministic fallback scheduled for the next business window (%s) because Groq AI is currently unavailable (%s).',
            $historySummary,
            $exception->getErrorCode()
        );

        return [
            'success' => true,
            'suggested_follow_up' => $suggested->format(DateTimeImmutable::ATOM),
            'confidence' => 'low',
            'reason' => $reason,
            'recommended_action' => $recommendedAction,
            'source' => 'deterministic_fallback',
            'fallback' => true,
            'fallback_reason' => $exception->getErrorCode(),
            'has_history' => $hasContactHistory,
            'interaction_count' => count($interactions),
            'upcoming_count' => count($history['upcoming']),
            'model' => $this->groqConfig->getModel(),
        ];
    }

    private function computeNextBusinessSlot(DateTimeImmutable $nowDisplay): DateTimeImmutable
    {
        $hour = (int) $nowDisplay->format('G');
        $dayOfWeek = (int) $nowDisplay->format('N'); // 1=Mon..7=Sun

        // If it's a weekday morning before 09:30, suggest 10:30 today; otherwise next weekday at 10:30.
        if ($dayOfWeek <= 5 && $hour < 9) {
            return $nowDisplay->setTime(10, 30, 0);
        }

        $candidate = $nowDisplay->add(new DateInterval('P1D'))->setTime(10, 30, 0);
        while ((int) $candidate->format('N') >= 6) {
            $candidate = $candidate->add(new DateInterval('P1D'));
        }

        return $candidate;
    }

    private function sanitizeSingleLineText(string $value, int $maxLength): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim($value)) ?? trim($value);
        $collapsed = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

        if (mb_strlen($collapsed, 'UTF-8') > $maxLength) {
            return mb_substr($collapsed, 0, $maxLength - 3, 'UTF-8') . '...';
        }

        return $collapsed;
    }
}
