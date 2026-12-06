<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Custom\Tools\SmartReminder\FollowUpRecommendationService;
use JsonException;

/**
 * Authenticated API endpoint returning AI-suggested follow-up timing for a Lead.
 *
 * Route: POST /api/v1/SmartReminder/suggestTiming
 */
class PostSmartReminderSuggestTiming implements Action
{
    public function __construct(
        private FollowUpRecommendationService $recommendationService,
    ) {}

    public function process(Request $request): Response
    {
        $payload = $this->parseRequestBody($request);

        if (!array_key_exists('leadId', $payload) || !is_string($payload['leadId'])) {
            throw new BadRequest('Field `leadId` is required and must be a string.');
        }

        try {
            $result = $this->recommendationService->suggestTiming($payload['leadId']);
        } catch (SummarizationException $e) {
            return ResponseComposer::json([
                'success' => false,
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
