<?php

namespace tests\unit\Espo\Custom\Tools\AiSummarizer;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Log;
use Espo\Custom\Tools\AiSummarizer\GroqClient;
use Espo\Custom\Tools\AiSummarizer\GroqConfig;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use Espo\Custom\Tools\AiSummarizer\SummarizationService;
use Espo\Entities\User;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\TestCase;

class SummarizationServiceTest extends TestCase
{
    private Acl $acl;
    private EntityManager $entityManager;
    private User $user;
    private GroqClient $groqClient;
    private GroqConfig $groqConfig;
    private Log $log;
    private SummarizationService $service;

    protected function setUp(): void
    {
        $this->acl = $this->createMock(Acl::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->user = $this->createMock(User::class);
        $this->groqClient = $this->createMock(GroqClient::class);
        $this->groqConfig = $this->createMock(GroqConfig::class);
        $this->log = $this->createMock(Log::class);

        $this->groqConfig->method('getModel')->willReturn('llama-3.3-70b-versatile');
        $this->groqConfig->method('getApiKey')->willReturn('gsk_secret_should_never_leak');

        $this->service = new SummarizationService(
            $this->acl,
            $this->entityManager,
            $this->user,
            $this->groqClient,
            $this->groqConfig,
            $this->log,
        );
    }

    private function mockAuthenticatedUser(string $id = 'user-1', bool $isSystem = false): void
    {
        $this->user->method('hasId')->willReturn(true);
        $this->user->method('getId')->willReturn($id);
        $this->user->method('isSystem')->willReturn($isSystem);
    }

    public function testValidConversationProducesStructuredSummaryWithoutCredentials(): void
    {
        $this->mockAuthenticatedUser();

        $entity = $this->createMock(Entity::class);
        $this->entityManager->method('hasRepository')->with('Case')->willReturn(true);
        $this->acl->method('checkScope')->with('Case', Table::ACTION_READ)->willReturn(true);
        $this->entityManager->method('getEntityById')->with('Case', 'case-123')->willReturn($entity);
        $this->acl->method('checkEntityRead')->with($entity)->willReturn(true);

        $validAiJson = json_encode([
            'conversationSummary' => 'Customer requested PostgreSQL backup automation before Friday.',
            'keyDiscussionPoints' => ['Reviewed backup schedule', 'Confirmed Neon PostgreSQL target'],
            'customerRequirements' => ['Daily automated backups at 02:00 UTC'],
            'customerPainPoints' => ['Manual exports take too long'],
            'decisionsMade' => ['Proceed with staging test first'],
            'pendingIssues' => ['Awaiting S3 bucket credentials'],
            'actionItems' => ['DevOps to provision IAM role by Wednesday'],
            'suggestedFollowUp' => 'Schedule a 15-minute verification call on Thursday.',
        ], JSON_THROW_ON_ERROR);

        $this->groqClient
            ->expects($this->once())
            ->method('requestStructuredCompletion')
            ->willReturn($validAiJson);

        // Ensure raw conversation text and API key are never passed to logs.
        $this->log
            ->expects($this->once())
            ->method('info')
            ->with(
                'Requesting AI conversation summary.',
                $this->callback(function (array $context): bool {
                    $encoded = json_encode($context) ?: '';

                    return !str_contains($encoded, 'gsk_secret_should_never_leak')
                        && !str_contains($encoded, 'Customer asked for automated')
                        && ($context['entityType'] ?? null) === 'Case';
                })
            );

        $result = $this->service->summarize(
            'Customer asked for automated daily backups on Neon PostgreSQL before Friday.',
            'Case',
            'case-123'
        );

        $this->assertSame('llama-3.3-70b-versatile', $result->model);
        $this->assertSame(76, $result->characterCount);
        $this->assertSame(
            'Customer requested PostgreSQL backup automation before Friday.',
            $result->summary->conversationSummary
        );
        $this->assertSame(['Reviewed backup schedule', 'Confirmed Neon PostgreSQL target'], $result->summary->keyDiscussionPoints);
        $this->assertSame(['Daily automated backups at 02:00 UTC'], $result->summary->customerRequirements);
        $this->assertSame(['Manual exports take too long'], $result->summary->customerPainPoints);
        $this->assertSame(['Proceed with staging test first'], $result->summary->decisionsMade);
        $this->assertSame(['Awaiting S3 bucket credentials'], $result->summary->pendingIssues);
        $this->assertSame(['DevOps to provision IAM role by Wednesday'], $result->summary->actionItems);
        $this->assertSame(
            'Schedule a 15-minute verification call on Thursday.',
            $result->summary->suggestedFollowUp
        );

        $serialized = json_encode($result, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('gsk_secret_should_never_leak', $serialized);
        $this->assertStringNotContainsString('apiKey', $serialized);
    }

    public function testRejectsEmptyConversation(): void
    {
        $this->mockAuthenticatedUser();
        $this->groqClient->expects($this->never())->method('requestStructuredCompletion');

        $this->expectException(SummarizationException::class);
        $this->expectExceptionCode(400);

        $this->service->summarize("   \n\t  ");
    }

    public function testRejectsConversationExceedingMaxLength(): void
    {
        $this->mockAuthenticatedUser();
        $this->groqClient->expects($this->never())->method('requestStructuredCompletion');

        $oversized = str_repeat('a', SummarizationService::MAX_TEXT_LENGTH + 1);

        $this->expectException(SummarizationException::class);
        $this->expectExceptionCode(400);

        $this->service->summarize($oversized);
    }

    public function testRejectsMalformedAiJsonResponse(): void
    {
        $this->mockAuthenticatedUser();

        $this->groqClient
            ->method('requestStructuredCompletion')
            ->willReturn('Here is the summary without valid json');

        $this->expectException(SummarizationException::class);
        $this->expectExceptionCode(502);

        $this->service->summarize('Customer reported login timeout on mobile Safari.');
    }

    public function testRejectsAiJsonMissingRequiredSections(): void
    {
        $this->mockAuthenticatedUser();

        $this->groqClient
            ->method('requestStructuredCompletion')
            ->willReturn('{"conversationSummary":"Incomplete response"}');

        $this->expectException(SummarizationException::class);
        $this->expectExceptionCode(502);

        $this->service->summarize('Customer asked about invoice #1042.');
    }

    public function testRejectsUnauthenticatedOrSystemUser(): void
    {
        $this->user->method('hasId')->willReturn(false);
        $this->groqClient->expects($this->never())->method('requestStructuredCompletion');

        $this->expectException(Forbidden::class);

        $this->service->summarize('Customer conversation text.');
    }

    public function testRejectsSystemUser(): void
    {
        $this->mockAuthenticatedUser('system', true);
        $this->groqClient->expects($this->never())->method('requestStructuredCompletion');

        $this->expectException(Forbidden::class);

        $this->service->summarize('Customer conversation text.');
    }

    public function testRejectsUnauthorizedEntityScopeAccess(): void
    {
        $this->mockAuthenticatedUser();

        $this->entityManager->method('hasRepository')->with('Case')->willReturn(true);
        $this->acl->method('checkScope')->with('Case', Table::ACTION_READ)->willReturn(false);

        $this->expectException(Forbidden::class);

        $this->service->summarize('Customer conversation text.', 'Case', 'case-1');
    }

    public function testRejectsUnauthorizedRecordAccess(): void
    {
        $this->mockAuthenticatedUser();

        $entity = $this->createMock(Entity::class);
        $this->entityManager->method('hasRepository')->with('Account')->willReturn(true);
        $this->acl->method('checkScope')->with('Account', Table::ACTION_READ)->willReturn(true);
        $this->entityManager->method('getEntityById')->with('Account', 'acc-9')->willReturn($entity);
        $this->acl->method('checkEntityRead')->with($entity)->willReturn(false);

        $this->expectException(Forbidden::class);

        $this->service->summarize('Customer conversation text.', 'Account', 'acc-9');
    }

    public function testThrowsNotFoundWhenReferencedRecordMissing(): void
    {
        $this->mockAuthenticatedUser();

        $this->entityManager->method('hasRepository')->with('Case')->willReturn(true);
        $this->acl->method('checkScope')->with('Case', Table::ACTION_READ)->willReturn(true);
        $this->entityManager->method('getEntityById')->with('Case', 'missing-id')->willReturn(null);

        $this->expectException(NotFound::class);

        $this->service->summarize('Customer conversation text.', 'Case', 'missing-id');
    }
}
