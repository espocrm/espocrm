<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Custom\Tools\AiSummarizer\SummarizationService;
use JsonException;

/**
 * Authenticated API endpoint for summarizing CRM conversations via Groq AI.
 *
 * Route: POST /api/v1/AiSummarizer/summarize
 */
class PostAiSummarize implements Action
{
    public function __construct(
        private SummarizationService $summarizationService,
    ) {}

    public function process(Request $request): Response
    {
        $payload = $this->parseRequestBody($request);

        if (!array_key_exists('conversationText', $payload) || !is_string($payload['conversationText'])) {
            throw new BadRequest('Field `conversationText` is required and must be a string.');
        }

        $entityType = $payload['entityType'] ?? null;
        $entityId = $payload['entityId'] ?? null;

        if ($entityType !== null && !is_string($entityType)) {
            throw new BadRequest('Field `entityType` must be a string when provided.');
        }

        if ($entityId !== null && !is_string($entityId)) {
            throw new BadRequest('Field `entityId` must be a string when provided.');
        }

        try {
            $result = $this->summarizationService->summarize(
                $payload['conversationText'],
                $entityType,
                $entityId,
            );
        } catch (SummarizationException $e) {
            return ResponseComposer::json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                ],
            ])
                ->setStatus($e->getStatusCode())
                ->setHeader('X-Status-Reason', $this->sanitizeHeaderReason($e->getMessage()));
        }

        return ResponseComposer::json($result);
    }

    /**
     * @return array<string, mixed>
     * @throws BadRequest
     */
    private function parseRequestBody(Request $request): array
    {
        $rawBody = $request->getBodyContents();

        if ($rawBody === null || trim($rawBody) === '') {
            throw new BadRequest('Request body is required and must be valid JSON.');
        }

        try {
            $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new BadRequest('Request body must contain valid JSON.');
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new BadRequest('Request body must be a JSON object.');
        }

        return $decoded;
    }

    private function sanitizeHeaderReason(string $message): string
    {
        $sanitized = preg_replace('/[^ \t\x21-\x7E]/', ' ', $message);

        return trim($sanitized ?? $message);
    }
}
