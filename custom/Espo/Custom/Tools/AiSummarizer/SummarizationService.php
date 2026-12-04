<?php

namespace Espo\Custom\Tools\AiSummarizer;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Log;
use Espo\Entities\User;
use Espo\ORM\EntityManager;
use JsonException;
use stdClass;

/**
 * Validates CRM user permissions and conversation input, invokes Groq AI,
 * and validates the structured 8-section summary output.
 */
class SummarizationService
{
    public const int MAX_TEXT_LENGTH = 20000;

    /**
     * Expected structured output keys from the LLM.
     *
     * @var string[]
     */
    public const array REQUIRED_LIST_KEYS = [
        'keyDiscussionPoints',
        'customerRequirements',
        'customerPainPoints',
        'decisionsMade',
        'pendingIssues',
        'actionItems',
    ];

    public function __construct(
        private Acl $acl,
        private EntityManager $entityManager,
        private User $user,
        private GroqClient $groqClient,
        private GroqConfig $groqConfig,
        private Log $log,
    ) {}

    /**
     * Summarize CRM conversation text using Groq AI.
     *
     * @throws Forbidden
     * @throws NotFound
     * @throws SummarizationException
     */
    public function summarize(
        string $conversationText,
        ?string $entityType = null,
        ?string $entityId = null,
    ): stdClass {
        $this->assertAuthorized($entityType, $entityId);

        $sanitizedText = $this->sanitizeAndValidateText($conversationText);
        $characterCount = mb_strlen($sanitizedText, 'UTF-8');

        $systemPrompt = $this->buildSystemPrompt();
        $userPrompt = $this->buildUserPrompt($sanitizedText, $entityType);

        $this->log->info('Requesting AI conversation summary.', [
            'userId' => $this->user->hasId() ? $this->user->getId() : null,
            'entityType' => $entityType,
            'characterCount' => $characterCount,
            'model' => $this->groqConfig->getModel(),
        ]);

        $rawContent = $this->groqClient->requestStructuredCompletion($systemPrompt, $userPrompt);
        $summary = $this->parseAndValidateSummary($rawContent);

        return (object) [
            'model' => $this->groqConfig->getModel(),
            'characterCount' => $characterCount,
            'summary' => $summary,
        ];
    }

    /**
     * @throws Forbidden
     * @throws NotFound
     * @throws SummarizationException
     */
    private function assertAuthorized(?string $entityType, ?string $entityId): void
    {
        if (!$this->user->hasId() || $this->user->isSystem()) {
            throw new Forbidden('Authentication is required to summarize conversations.');
        }

        $normalizedType = $entityType !== null ? trim($entityType) : null;
        $normalizedId = $entityId !== null ? trim($entityId) : null;

        if ($normalizedType === '') {
            $normalizedType = null;
        }

        if ($normalizedId === '') {
            $normalizedId = null;
        }

        if ($normalizedId !== null && $normalizedType === null) {
            throw SummarizationException::invalidInput('Parameter `entityType` is required when `entityId` is provided.');
        }

        if ($normalizedType === null) {
            return;
        }

        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $normalizedType)) {
            throw SummarizationException::invalidInput('Parameter `entityType` is invalid.');
        }

        if (!$this->entityManager->hasRepository($normalizedType)) {
            throw SummarizationException::invalidInput('Unknown `entityType` specified.');
        }

        if (!$this->acl->checkScope($normalizedType, Table::ACTION_READ)) {
            throw new Forbidden('Access denied for the specified entity scope.');
        }

        if ($normalizedId !== null) {
            $entity = $this->entityManager->getEntityById($normalizedType, $normalizedId);

            if ($entity === null) {
                throw new NotFound('Referenced CRM record was not found.');
            }

            if (!$this->acl->checkEntityRead($entity)) {
                throw new Forbidden('Access denied for the referenced CRM record.');
            }
        }
    }

    /**
     * @throws SummarizationException
     */
    private function sanitizeAndValidateText(string $conversationText): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $conversationText);

        if ($cleaned === null) {
            $cleaned = $conversationText;
        }

        $trimmed = trim($cleaned);

        if ($trimmed === '') {
            throw SummarizationException::invalidInput('Conversation text cannot be empty.');
        }

        if (mb_strlen($trimmed, 'UTF-8') > self::MAX_TEXT_LENGTH) {
            throw SummarizationException::invalidInput(
                sprintf('Conversation text must not exceed %d characters.', self::MAX_TEXT_LENGTH)
            );
        }

        return $trimmed;
    }

    private function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a senior CRM conversation analyst inside EspoCRM.
Analyze the provided customer conversation and return ONLY a single valid JSON object (no markdown, no code fences, no extra prose) with these exact keys:
- "conversationSummary": string (concise, accurate 2-4 sentence summary of the conversation)
- "keyDiscussionPoints": array of strings (main topics discussed)
- "customerRequirements": array of strings (explicitly stated customer needs, specs, timelines, or requests)
- "customerPainPoints": array of strings (customer concerns, frustrations, blockers, or risks)
- "decisionsMade": array of strings (agreements, approvals, or decisions reached)
- "pendingIssues": array of strings (unresolved questions, open blockers, or outstanding concerns)
- "actionItems": array of strings (concrete next tasks with owner/context if stated)
- "suggestedFollowUp": string (recommended next follow-up step and timing based strictly on the conversation)

Strict grounding rules:
1. Never fabricate names, dates, commitments, prices, or facts absent from the conversation.
2. If a list category has no evidence in the conversation, return an empty array [] for that key.
3. Keep each bullet concise, specific, and business-ready.
PROMPT;
    }

    private function buildUserPrompt(string $sanitizedText, ?string $entityType): string
    {
        $contextLine = $entityType !== null && trim($entityType) !== ''
            ? sprintf("CRM Context Entity: %s\n\n", trim($entityType))
            : '';

        return $contextLine . "Conversation Transcript:\n\"\"\"\n" . $sanitizedText . "\n\"\"\"";
    }

    /**
     * @throws SummarizationException
     */
    private function parseAndValidateSummary(string $rawContent): stdClass
    {
        $normalized = trim($rawContent);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $normalized, $matches) === 1) {
            $normalized = trim($matches[1]);
        }

        try {
            $decoded = json_decode($normalized, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->log->warning('Failed to decode structured JSON summary from Groq response.');

            throw SummarizationException::invalidResponse('AI response was not valid JSON.');
        }

        if (!is_array($decoded)) {
            throw SummarizationException::invalidResponse('AI response must be a JSON object.');
        }

        $summaryText = $this->normalizeStringField($decoded['conversationSummary'] ?? null);

        if ($summaryText === '') {
            throw SummarizationException::invalidResponse('AI response is missing a valid `conversationSummary`.');
        }

        $result = [
            'conversationSummary' => $summaryText,
        ];

        foreach (self::REQUIRED_LIST_KEYS as $key) {
            if (!array_key_exists($key, $decoded)) {
                throw SummarizationException::invalidResponse(
                    sprintf('AI response is missing required field `%s`.', $key)
                );
            }

            $result[$key] = $this->normalizeStringList($decoded[$key], $key);
        }

        if (!array_key_exists('suggestedFollowUp', $decoded)) {
            throw SummarizationException::invalidResponse('AI response is missing required field `suggestedFollowUp`.');
        }

        $result['suggestedFollowUp'] = $this->normalizeFollowUp($decoded['suggestedFollowUp']);

        return (object) $result;
    }

    private function normalizeStringField(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        return trim($value);
    }

    /**
     * @return string[]
     * @throws SummarizationException
     */
    private function normalizeStringList(mixed $value, string $fieldName): array
    {
        if (!is_array($value)) {
            throw SummarizationException::invalidResponse(
                sprintf('AI response field `%s` must be an array.', $fieldName)
            );
        }

        $items = [];

        foreach ($value as $entry) {
            if (is_string($entry)) {
                $trimmed = trim($entry);

                if ($trimmed !== '') {
                    $items[] = $trimmed;
                }
            } elseif (is_scalar($entry)) {
                $trimmed = trim((string) $entry);

                if ($trimmed !== '') {
                    $items[] = $trimmed;
                }
            }
        }

        return $items;
    }

    /**
     * @throws SummarizationException
     */
    private function normalizeFollowUp(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (is_array($value)) {
            $parts = $this->normalizeStringList($value, 'suggestedFollowUp');

            return implode(' ', $parts);
        }

        throw SummarizationException::invalidResponse('AI response field `suggestedFollowUp` must be a string.');
    }
}
