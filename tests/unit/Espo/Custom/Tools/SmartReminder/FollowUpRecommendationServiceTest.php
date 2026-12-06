<?php

namespace tests\unit\Espo\Custom\Tools\SmartReminder;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Log;
use Espo\Custom\Tools\AiSummarizer\GroqClient;
use Espo\Custom\Tools\AiSummarizer\GroqConfig;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Custom\Tools\SmartReminder\FollowUpRecommendationService;
use Espo\Custom\Tools\SmartReminder\LeadHistoryReader;
use Espo\Custom\Tools\SmartReminder\SmartReminderConfig;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\TestCase;

class FollowUpRecommendationServiceTest extends TestCase
{
    private Acl $acl;
    private EntityManager $entityManager;
    private User $user;
    private GroqClient $groqClient;
    private GroqConfig $groqConfig;
    private LeadHistoryReader $historyReader;
    private Config $coreConfig;
    private SmartReminderConfig $reminderConfig;
    private Log $log;
    private FollowUpRecommendationService $service;

    protected function setUp(): void
    {
        $this->acl = $this->createMock(Acl::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->user = $this->createMock(User::class);
        $this->groqClient = $this->createMock(GroqClient::class);
        $this->groqConfig = $this->createMock(GroqConfig::class);
        $this->historyReader = $this->createMock(LeadHistoryReader::class);
        $this->coreConfig = $this->createMock(Config::class);
        $this->log = $this->createMock(Log::class);

        $this->groqConfig->method('getModel')->willReturn('openai/gpt-oss-20b');
        $this->groqConfig->method('getApiKey')->willReturn('gsk_test_secret_must_never_leak');

        $this->coreConfig->method('get')->willReturnCallback(static function (string $key): mixed {
            return match ($key) {
                'timeZone' => 'Asia/Kolkata',
                'siteUrl' => 'http://localhost',
                default => null,
            };
        });

        $this->reminderConfig = new SmartReminderConfig($this->coreConfig);

        $this->service = new FollowUpRecommendationService(
            $this->acl,
            $this->entityManager,
            $this->user,
            $this->groqClient,
            $this->groqConfig,
            $this->historyReader,
            $this->reminderConfig,
            $this->log,
        );
    }

    private function mockAuthenticatedUser(string $id = 'user-1', bool $isSystem = false): void
    {
        $this->user->method('hasId')->willReturn(true);
        $this->user->method('getId')->willReturn($id);
        $this->user->method('isSystem')->willReturn($isSystem);
    }

    private function createLeadMock(string $id = 'lead-1', bool $deleted = false): Lead
    {
        $lead = $this->createMock(Lead::class);
        $lead->method('getId')->willReturn($id);
        $lead->method('get')->willReturnCallback(static function (string $attr) use ($deleted): mixed {
            return match ($attr) {
                'deleted' => $deleted,
                'status' => Lead::STATUS_IN_PROCESS,
                'source' => 'Web Site',
                'industry' => 'Software',
                'doNotCall' => false,
                'emailAddress' => 'sensitive.lead@example.com',
                default => null,
            };
        });

        return $lead;
    }

    private function mockAuthorizedLead(Lead $lead, string $leadId = 'lead-1', bool $entityAllowed = true): void
    {
        $this->acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $this->entityManager->method('getEntityById')->with(Lead::ENTITY_TYPE, $leadId)->willReturn($lead);
        $this->acl->method('checkEntityRead')->with($lead)->willReturn($entityAllowed);
    }

    public function testReturnsValidatedAiRecommendationWithoutLeakingPiiOrSecrets(): void
    {
        $this->mockAuthenticatedUser();
        $lead = $this->createLeadMock('lead-1');
        $this->mockAuthorizedLead($lead, 'lead-1');

        $lastContact = new DateTimeImmutable('2026-12-03T05:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T10:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [
                [
                    'type' => 'Call',
                    'status' => 'Held',
                    'subject' => 'Discovery call completed',
                    'timestamp' => '2026-12-03T05:00:00+00:00',
                    'direction' => 'Outbound',
                ],
            ],
            'upcoming' => [],
        ]);

        $aiJson = json_encode([
            'suggested_follow_up' => '2026-12-07T10:30:00+05:30',
            'confidence' => 'medium',
            'reason' => 'The lead completed a morning discovery call on 2026-12-03 and has been uncontacted for 3 days.',
            'recommended_action' => 'Send a follow-up email',
        ], JSON_THROW_ON_ERROR);

        $this->groqClient
            ->expects($this->once())
            ->method('requestStructuredCompletion')
            ->with(
                $this->anything(),
                $this->logicalNot($this->stringContains('sensitive.lead@example.com')),
            )
            ->willReturn($aiJson);

        $result = $this->service->suggestTiming('lead-1', $now);

        $this->assertTrue($result['success']);
        $this->assertSame('groq_ai', $result['source']);
        $this->assertFalse($result['fallback']);
        $this->assertSame('2026-12-07T10:30:00+05:30', $result['suggested_follow_up']);
        $this->assertSame('medium', $result['confidence']);
        $this->assertSame('Send a follow-up email', $result['recommended_action']);
        $this->assertArrayNotHasKey('apiKey', $result);
    }

    public function testUsesDeterministicFallbackOnGroqApiFailure(): void
    {
        $this->mockAuthenticatedUser();
        $lead = $this->createLeadMock('lead-2');
        $this->mockAuthorizedLead($lead, 'lead-2');

        $now = new DateTimeImmutable('2026-12-06T10:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => null,
            'referenceAt' => new DateTimeImmutable('2026-12-01T10:00:00Z'),
            'hasContactHistory' => false,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->groqClient
            ->method('requestStructuredCompletion')
            ->willThrowException(SummarizationException::rateLimited());

        $result = $this->service->suggestTiming('lead-2', $now, true);

        $this->assertTrue($result['success']);
        $this->assertTrue($result['fallback']);
        $this->assertSame('deterministic_fallback', $result['source']);
        $this->assertSame('AI_RATE_LIMITED', $result['fallback_reason']);
        $this->assertSame('low', $result['confidence']);
        $this->assertStringContainsString('limited interaction history', $result['reason']);

        $suggestedDt = new DateTimeImmutable($result['suggested_follow_up']);
        $this->assertGreaterThan($now, $suggestedDt);
    }

    public function testRejectsMalformedOrPastAiJsonWhenStrictAndFallsBackByDefault(): void
    {
        $this->mockAuthenticatedUser();
        $lead = $this->createLeadMock('lead-3');
        $this->mockAuthorizedLead($lead, 'lead-3');

        $now = new DateTimeImmutable('2026-12-06T10:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => null,
            'referenceAt' => new DateTimeImmutable('2026-12-02T10:00:00Z'),
            'hasContactHistory' => false,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->groqClient
            ->method('requestStructuredCompletion')
            ->willReturn('{invalid-json-payload');

        $fallbackResult = $this->service->suggestTiming('lead-3', $now, true);
        $this->assertTrue($fallbackResult['fallback']);
        $this->assertSame('AI_INVALID_RESPONSE', $fallbackResult['fallback_reason']);

        $this->expectException(SummarizationException::class);
        $this->service->parseAndValidateAiResponse(
            json_encode([
                'suggested_follow_up' => '2026-12-01T10:00:00+05:30', // Past date must fail validation
                'confidence' => 'high',
                'reason' => 'Past date test',
                'recommended_action' => 'Call',
            ], JSON_THROW_ON_ERROR),
            $now,
            new DateTimeZone('Asia/Kolkata')
        );
    }

    public function testMissingLeadHistoryPassesEmptyHistoryWithoutFabrication(): void
    {
        $this->mockAuthenticatedUser();
        $lead = $this->createLeadMock('lead-4');
        $this->mockAuthorizedLead($lead, 'lead-4');

        $now = new DateTimeImmutable('2026-12-06T08:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => null,
            'referenceAt' => new DateTimeImmutable('2026-12-01T08:00:00Z'),
            'hasContactHistory' => false,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->groqClient
            ->expects($this->once())
            ->method('requestStructuredCompletion')
            ->with(
                $this->anything(),
                $this->stringContains('"hasInteractionHistory": false'),
            )
            ->willReturn(json_encode([
                'suggested_follow_up' => '2026-12-07T10:00:00+05:30',
                'confidence' => 'low',
                'reason' => 'Based on limited interaction history, defaulting to next business morning.',
                'recommended_action' => 'Send an introductory follow-up email',
            ], JSON_THROW_ON_ERROR));

        $result = $this->service->suggestTiming('lead-4', $now);

        $this->assertFalse($result['has_history']);
        $this->assertSame(0, $result['interaction_count']);
        $this->assertSame('low', $result['confidence']);
    }

    public function testRejectsInvalidOrMissingLeadId(): void
    {
        $this->mockAuthenticatedUser();

        $this->expectException(SummarizationException::class);
        $this->service->suggestTiming('invalid id with spaces!');
    }

    public function testThrowsNotFoundWhenLeadDoesNotExist(): void
    {
        $this->mockAuthenticatedUser();
        $this->acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $this->entityManager->method('getEntityById')->with(Lead::ENTITY_TYPE, 'missing-lead')->willReturn(null);

        $this->expectException(NotFound::class);
        $this->service->suggestTiming('missing-lead');
    }

    public function testEnforcesAuthenticationAndLeadAclPermissions(): void
    {
        $this->mockAuthenticatedUser('user-2', false);
        $lead = $this->createLeadMock('lead-acl');
        $this->mockAuthorizedLead($lead, 'lead-acl', false);

        $this->expectException(Forbidden::class);
        $this->service->suggestTiming('lead-acl');
    }
}
