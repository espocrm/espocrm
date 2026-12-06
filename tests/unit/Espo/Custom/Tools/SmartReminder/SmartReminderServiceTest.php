<?php

namespace tests\unit\Espo\Custom\Tools\SmartReminder;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Mail\Exceptions\SendingError;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Log;
use Espo\Custom\Tools\SmartReminder\EspoReminderEmailDispatcher;
use Espo\Custom\Tools\SmartReminder\LeadHistoryReader;
use Espo\Custom\Tools\SmartReminder\SmartReminderConfig;
use Espo\Custom\Tools\SmartReminder\SmartReminderService;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\TestCase;

class SmartReminderServiceTest extends TestCase
{
    private EntityManager $entityManager;
    private LeadHistoryReader $historyReader;
    private Config $coreConfig;
    private SmartReminderConfig $reminderConfig;
    private EspoReminderEmailDispatcher $dispatcher;
    private Log $log;
    private SmartReminderService $service;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->historyReader = $this->createMock(LeadHistoryReader::class);
        $this->coreConfig = $this->createMock(Config::class);
        $this->dispatcher = $this->createMock(EspoReminderEmailDispatcher::class);
        $this->log = $this->createMock(Log::class);

        $this->coreConfig->method('get')->willReturnCallback(static function (string $key): mixed {
            return match ($key) {
                'smartReminderInactivityDays' => 3,
                'smartReminderMaxRetries' => 2,
                'smartReminderBatchSize' => 50,
                'siteUrl' => 'http://localhost',
                'timeZone' => 'UTC',
                default => null,
            };
        });

        $this->dispatcher->method('isConfigured')->willReturn(true);

        $this->reminderConfig = new SmartReminderConfig($this->coreConfig);

        $this->service = new SmartReminderService(
            $this->entityManager,
            $this->historyReader,
            $this->reminderConfig,
            $this->dispatcher,
            $this->log,
        );
    }

    /**
     * @param array<string, mixed> $initialAttributes
     * @return array{lead: Lead, storage: \ArrayObject<string, mixed>}
     */
    private function createLeadDouble(string $id, array $initialAttributes): array
    {
        $storage = new \ArrayObject(array_merge([
            'id' => $id,
            'deleted' => false,
            'status' => Lead::STATUS_ASSIGNED,
            'convertedAt' => null,
            'assignedUserId' => 'sales-1',
            'assignedUserName' => 'Alice Rep',
            'name' => 'John Prospect',
            'accountName' => 'Acme Corp',
            'emailAddress' => 'john.prospect@example.com',
            'createdAt' => '2026-12-01 08:00:00',
            'doNotCall' => false,
            'smartReminderStatus' => 'Pending',
            'smartReminderLastSentAt' => null,
            'smartReminderLastContactReference' => null,
            'smartReminderLastError' => null,
        ], $initialAttributes));

        $lead = $this->createMock(Lead::class);
        $lead->method('getId')->willReturn($id);
        $lead->method('get')->willReturnCallback(
            static fn (string $attr): mixed => $storage[$attr] ?? null
        );
        $lead->method('has')->willReturnCallback(
            static fn (string $attr): bool => $storage->offsetExists($attr) && $storage[$attr] !== null
        );
        $lead->method('set')->willReturnCallback(
            static function (string $attr, mixed $value) use ($lead, $storage): Lead {
                $storage[$attr] = $value;

                return $lead;
            }
        );

        return ['lead' => $lead, 'storage' => $storage];
    }

    private function mockAssignedUser(string $id = 'sales-1', ?string $email = 'alice@company.example', bool $isActive = true): void
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn($id);
        $user->method('get')->willReturnCallback(static function (string $attr) use ($email, $isActive): mixed {
            return match ($attr) {
                'name' => 'Alice Rep',
                'userName' => 'alice',
                'emailAddress' => $email,
                'isActive' => $isActive,
                default => null,
            };
        });

        $this->entityManager
            ->method('getEntityById')
            ->with(User::ENTITY_TYPE, $id)
            ->willReturn($user);
    }

    public function testTriggersReminderEmailWhenLeadUncontactedForThreeDays(): void
    {
        ['lead' => $lead, 'storage' => $storage] = $this->createLeadDouble('lead-1', [
            'name' => 'Priya Sharma',
            'accountName' => 'Vertex Logistics',
            'emailAddress' => 'priya@vertex.example',
        ]);
        $this->mockAssignedUser('sales-1', 'rep@crm.example');

        $lastContact = new DateTimeImmutable('2026-12-03T10:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T11:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher
            ->expects($this->once())
            ->method('send')
            ->with(
                'rep@crm.example',
                $this->stringContains('Priya Sharma'),
                $this->logicalAnd(
                    $this->stringContains('Priya Sharma'),
                    $this->stringContains('Vertex Logistics'),
                    $this->stringContains('priya@vertex.example'),
                    $this->stringContains('2026-12-03T10:00:00+00:00'),
                    $this->stringContains('http://localhost/#Lead/view/lead-1'),
                ),
                Lead::ENTITY_TYPE,
                'lead-1',
            );

        $this->entityManager->expects($this->once())->method('saveEntity');

        $result = $this->service->processLead($lead, $now);

        $this->assertSame('reminded', $result['action']);
        $this->assertSame('Reminded', $storage['smartReminderStatus']);
        $this->assertSame('contact:2026-12-03 10:00:00', $storage['smartReminderLastContactReference']);
        $this->assertNotNull($storage['smartReminderLastSentAt']);
    }

    public function testSkipsLeadContactedLessThanThreeDaysAgo(): void
    {
        ['lead' => $lead] = $this->createLeadDouble('lead-2', []);
        $this->mockAssignedUser();

        $lastContact = new DateTimeImmutable('2026-12-04T12:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T11:59:59Z'); // 1d 23h 59m 59s

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher->expects($this->never())->method('send');

        $result = $this->service->processLead($lead, $now);

        $this->assertSame('skipped', $result['action']);
        $this->assertSame('below_inactivity_threshold', $result['reason']);
    }

    public function testSafelySkipsWhenAssignedSalespersonHasNoValidEmail(): void
    {
        ['lead' => $lead] = $this->createLeadDouble('lead-3a', []);
        $this->mockAssignedUser('sales-1', 'not-an-email');

        $lastContact = new DateTimeImmutable('2026-12-01T08:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T09:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher->expects($this->never())->method('send');

        $result = $this->service->processLead($lead, $now);

        $this->assertSame('skipped', $result['action']);
        $this->assertSame('missing_salesperson_email', $result['reason']);
    }

    public function testSafelyHandlesLeadWithoutValidEmailAddress(): void
    {
        ['lead' => $lead] = $this->createLeadDouble('lead-3b', [
            'emailAddress' => 'invalid@@email',
        ]);
        $this->mockAssignedUser('sales-1', 'rep@crm.example');

        $lastContact = new DateTimeImmutable('2026-12-01T08:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T09:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher
            ->expects($this->once())
            ->method('send')
            ->with(
                'rep@crm.example',
                $this->anything(),
                $this->logicalAnd(
                    $this->stringContains('Not provided'),
                    $this->stringContains('no valid email address'),
                ),
                Lead::ENTITY_TYPE,
                'lead-3b',
            );

        $result = $this->service->processLead($lead, $now);

        $this->assertSame('reminded', $result['action']);
        $this->assertNull($result['evaluation']['emailAddress']);
    }

    public function testSkipsAlreadyConvertedLead(): void
    {
        ['lead' => $lead] = $this->createLeadDouble('lead-4', [
            'status' => Lead::STATUS_CONVERTED,
            'convertedAt' => '2026-12-05 10:00:00',
        ]);
        $this->mockAssignedUser();

        $lastContact = new DateTimeImmutable('2026-12-01T08:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T09:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher->expects($this->never())->method('send');

        $result = $this->service->processLead($lead, $now);

        $this->assertSame('skipped', $result['action']);
        $this->assertSame('converted_or_inactive_status', $result['reason']);
    }

    public function testPreventsDuplicateRemindersForSameInactivityPeriod(): void
    {
        ['lead' => $lead] = $this->createLeadDouble('lead-5', []);
        $this->mockAssignedUser('sales-1', 'rep@crm.example');

        $lastContact = new DateTimeImmutable('2026-12-02T09:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T09:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher->expects($this->once())->method('send');

        $firstRun = $this->service->processLead($lead, $now);
        $secondRun = $this->service->processLead($lead, $now->modify('+2 hours'));

        $this->assertSame('reminded', $firstRun['action']);
        $this->assertSame('skipped', $secondRun['action']);
        $this->assertSame('already_reminded', $secondRun['reason']);
    }

    public function testRetriesTransientEmailDeliveryFailureAndRecovers(): void
    {
        ['lead' => $lead, 'storage' => $storage] = $this->createLeadDouble('lead-retry', []);
        $this->mockAssignedUser('sales-1', 'rep@crm.example');

        $lastContact = new DateTimeImmutable('2026-12-01T09:00:00Z');
        $now = new DateTimeImmutable('2026-12-06T09:00:00Z');

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContact,
            'referenceAt' => $lastContact,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $this->dispatcher
            ->expects($this->exactly(2))
            ->method('send')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new SendingError('Temporary SMTP timeout')),
                null
            );

        $result = $this->service->processLead($lead, $now);

        $this->assertSame('reminded', $result['action']);
        $this->assertNull($storage['smartReminderLastError']);
    }

    public function testTimezoneAndExactThreeDayBoundaryHandling(): void
    {
        $kolkataConfig = $this->createMock(Config::class);
        $kolkataConfig->method('get')->willReturnCallback(static function (string $key): mixed {
            return match ($key) {
                'smartReminderInactivityDays' => 3,
                'smartReminderMaxRetries' => 0,
                'siteUrl' => 'https://crm.example.com',
                'timeZone' => 'Asia/Kolkata',
                default => null,
            };
        });

        $service = new SmartReminderService(
            $this->entityManager,
            $this->historyReader,
            new SmartReminderConfig($kolkataConfig),
            $this->dispatcher,
            $this->log,
        );

        ['lead' => $lead] = $this->createLeadDouble('lead-tz', []);
        $this->mockAssignedUser('sales-1', 'rep@crm.example');

        $lastContactUtc = new DateTimeImmutable('2026-12-03T10:00:00Z');
        $beforeBoundary = new DateTimeImmutable('2026-12-06T09:59:59Z'); // 71h 59m 59s
        $atBoundary = new DateTimeImmutable('2026-12-06T10:00:00Z');     // Exact 72h

        $this->historyReader->method('read')->willReturn([
            'lastContactedAt' => $lastContactUtc,
            'referenceAt' => $lastContactUtc,
            'hasContactHistory' => true,
            'interactions' => [],
            'upcoming' => [],
        ]);

        $beforeResult = $service->evaluateLead($lead, $beforeBoundary);
        $this->assertFalse($beforeResult['eligible']);
        $this->assertSame(2, $beforeResult['inactiveDays']);
        $this->assertSame('below_inactivity_threshold', $beforeResult['ineligibilityReason']);

        $this->dispatcher
            ->expects($this->once())
            ->method('send')
            ->with(
                'rep@crm.example',
                $this->anything(),
                $this->stringContains('+05:30'),
                Lead::ENTITY_TYPE,
                'lead-tz',
            );

        $atResult = $service->processLead($lead, $atBoundary);
        $this->assertSame('reminded', $atResult['action']);
        $this->assertSame(3, $atResult['evaluation']['inactiveDays']);
        $this->assertSame('Asia/Kolkata', $atResult['evaluation']['timeZone']);
    }
}
