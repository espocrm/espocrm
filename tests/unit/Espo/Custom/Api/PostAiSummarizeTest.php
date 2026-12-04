<?php

namespace tests\unit\Espo\Custom\Api;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Custom\Api\PostAiSummarize;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Custom\Tools\AiSummarizer\SummarizationService;
use PHPUnit\Framework\TestCase;

class PostAiSummarizeTest extends TestCase
{
    public function testProcessReturnsStructuredSummaryWithoutCredentials(): void
    {
        $service = $this->createMock(SummarizationService::class);
        $service
            ->expects($this->once())
            ->method('summarize')
            ->with('Customer asked for SSO.', 'Case', 'case-1')
            ->willReturn((object) [
                'model' => 'llama-3.3-70b-versatile',
                'characterCount' => 23,
                'summary' => (object) [
                    'conversationSummary' => 'Customer requested SAML SSO setup.',
                    'keyDiscussionPoints' => ['SSO timeline'],
                    'customerRequirements' => ['SAML 2.0 support'],
                    'customerPainPoints' => [],
                    'decisionsMade' => [],
                    'pendingIssues' => ['Waiting on IdP metadata'],
                    'actionItems' => ['Send setup checklist'],
                    'suggestedFollowUp' => 'Follow up in 2 business days.',
                ],
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn(json_encode([
            'conversationText' => 'Customer asked for SSO.',
            'entityType' => 'Case',
            'entityId' => 'case-1',
        ], JSON_THROW_ON_ERROR));

        $action = new PostAiSummarize($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());

        $rawJson = (string) $response->getBody();
        $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('llama-3.3-70b-versatile', $decoded['model']);
        $this->assertSame('Customer requested SAML SSO setup.', $decoded['summary']['conversationSummary']);
        $this->assertArrayNotHasKey('apiKey', $decoded);
        $this->assertArrayNotHasKey('groqApiKey', $decoded);
    }

    public function testProcessRejectsInvalidJsonBody(): void
    {
        $service = $this->createMock(SummarizationService::class);
        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{invalid-json');

        $action = new PostAiSummarize($service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }

    public function testProcessRejectsMissingConversationTextField(): void
    {
        $service = $this->createMock(SummarizationService::class);
        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"entityType":"Case"}');

        $action = new PostAiSummarize($service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }

    public function testProcessMapsRateLimitExceptionTo429JsonResponse(): void
    {
        $service = $this->createMock(SummarizationService::class);
        $service
            ->method('summarize')
            ->willThrowException(SummarizationException::rateLimited());

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"conversationText":"Test conversation."}');

        $action = new PostAiSummarize($service);
        $response = $action->process($request);

        $this->assertSame(429, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('AI_RATE_LIMITED', $decoded['error']['code']);
    }

    public function testProcessMapsTimeoutExceptionTo504JsonResponse(): void
    {
        $service = $this->createMock(SummarizationService::class);
        $service
            ->method('summarize')
            ->willThrowException(SummarizationException::timeout());

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"conversationText":"Test conversation."}');

        $action = new PostAiSummarize($service);
        $response = $action->process($request);

        $this->assertSame(504, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('AI_TIMEOUT', $decoded['error']['code']);
    }

    public function testProcessPropagatesForbiddenWhenUnauthorized(): void
    {
        $service = $this->createMock(SummarizationService::class);
        $service
            ->method('summarize')
            ->willThrowException(new Forbidden('Access denied.'));

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"conversationText":"Test conversation."}');

        $action = new PostAiSummarize($service);

        $this->expectException(Forbidden::class);
        $action->process($request);
    }
}
