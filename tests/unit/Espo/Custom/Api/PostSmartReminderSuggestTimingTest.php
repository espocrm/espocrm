<?php

namespace tests\unit\Espo\Custom\Api;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Custom\Api\PostSmartReminderSuggestTiming;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Custom\Tools\SmartReminder\FollowUpRecommendationService;
use PHPUnit\Framework\TestCase;

class PostSmartReminderSuggestTimingTest extends TestCase
{
    public function testProcessReturnsRecommendationJsonWithoutSecrets(): void
    {
        $service = $this->createMock(FollowUpRecommendationService::class);
        $service
            ->expects($this->once())
            ->method('suggestTiming')
            ->with('lead-101')
            ->willReturn([
                'success' => true,
                'suggested_follow_up' => '2026-12-09T10:30:00+05:30',
                'confidence' => 'medium',
                'reason' => 'The lead previously responded to morning calls.',
                'recommended_action' => 'Send a follow-up email',
                'source' => 'groq_ai',
                'fallback' => false,
                'model' => 'openai/gpt-oss-20b',
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"leadId":"lead-101"}');

        $action = new PostSmartReminderSuggestTiming($service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());

        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($decoded['success']);
        $this->assertSame('2026-12-09T10:30:00+05:30', $decoded['suggested_follow_up']);
        $this->assertSame('medium', $decoded['confidence']);
        $this->assertArrayNotHasKey('apiKey', $decoded);
        $this->assertArrayNotHasKey('groqApiKey', $decoded);
    }

    public function testProcessRejectsMissingLeadId(): void
    {
        $service = $this->createMock(FollowUpRecommendationService::class);
        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{}');

        $action = new PostSmartReminderSuggestTiming($service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }

    public function testProcessPropagatesForbiddenPermissionErrors(): void
    {
        $service = $this->createMock(FollowUpRecommendationService::class);
        $service
            ->method('suggestTiming')
            ->willThrowException(new Forbidden('Access denied.'));

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"leadId":"lead-99"}');

        $action = new PostSmartReminderSuggestTiming($service);

        $this->expectException(Forbidden::class);
        $action->process($request);
    }

    public function testProcessMapsInvalidInputExceptionTo400JsonResponse(): void
    {
        $service = $this->createMock(FollowUpRecommendationService::class);
        $service
            ->method('suggestTiming')
            ->willThrowException(SummarizationException::invalidInput('Invalid leadId.'));

        $request = $this->createMock(Request::class);
        $request->method('getBodyContents')->willReturn('{"leadId":"bad id"}');

        $action = new PostSmartReminderSuggestTiming($service);
        $response = $action->process($request);

        $this->assertSame(400, $response->getStatusCode());
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertFalse($decoded['success']);
        $this->assertSame('INVALID_INPUT', $decoded['error']['code']);
    }
}
