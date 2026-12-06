<?php

namespace tests\unit\Espo\Custom\Api;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Custom\Api\GetSmartReminderStatus;
use Espo\Custom\Tools\SmartReminder\SmartReminderService;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\TestCase;

class GetSmartReminderStatusTest extends TestCase
{
    public function testProcessReturnsEvaluatedStatusForAuthorizedUser(): void
    {
        $acl = $this->createMock(Acl::class);
        $entityManager = $this->createMock(EntityManager::class);
        $user = $this->createMock(User::class);
        $service = $this->createMock(SmartReminderService::class);

        $user->method('hasId')->willReturn(true);
        $user->method('isSystem')->willReturn(false);

        $lead = $this->createMock(Lead::class);
        $lead->method('get')->with('deleted')->willReturn(false);

        $acl->method('checkScope')->with(Lead::ENTITY_TYPE, Table::ACTION_READ)->willReturn(true);
        $entityManager->method('getEntityById')->with(Lead::ENTITY_TYPE, 'lead-55')->willReturn($lead);
        $acl->method('checkEntityRead')->with($lead)->willReturn(true);

        $service->method('evaluateLead')->with($lead)->willReturn([
            'leadId' => 'lead-55',
            'leadName' => 'Elena Rostova',
            'lastContactedAt' => '2026-12-02T10:00:00+05:30',
            'referenceAt' => '2026-12-02T10:00:00+05:30',
            'hasContactHistory' => true,
            'inactiveDays' => 4,
            'thresholdDays' => 3,
            'reminderStatus' => 'Reminded',
            'lastReminderSentAt' => '2026-12-05T11:00:00+05:30',
            'eligible' => false,
            'ineligibilityReason' => 'already_reminded',
            'suggestedNextAction' => 'Send a personalized follow-up email.',
            'timeZone' => 'Asia/Kolkata',
        ]);

        $request = $this->createMock(Request::class);
        $request->method('getQueryParam')->with('leadId')->willReturn('lead-55');

        $action = new GetSmartReminderStatus($acl, $entityManager, $user, $service);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($decoded['success']);
        $this->assertSame('Elena Rostova', $decoded['leadName']);
        $this->assertSame(4, $decoded['inactiveDays']);
        $this->assertSame('Reminded', $decoded['reminderStatus']);
    }

    public function testProcessRejectsInvalidLeadId(): void
    {
        $acl = $this->createMock(Acl::class);
        $entityManager = $this->createMock(EntityManager::class);
        $user = $this->createMock(User::class);
        $service = $this->createMock(SmartReminderService::class);

        $user->method('hasId')->willReturn(true);
        $user->method('isSystem')->willReturn(false);
        $acl->method('checkScope')->willReturn(true);

        $request = $this->createMock(Request::class);
        $request->method('getQueryParam')->with('leadId')->willReturn('');

        $action = new GetSmartReminderStatus($acl, $entityManager, $user, $service);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }

    public function testProcessRejectsUnauthenticatedUser(): void
    {
        $acl = $this->createMock(Acl::class);
        $entityManager = $this->createMock(EntityManager::class);
        $user = $this->createMock(User::class);
        $service = $this->createMock(SmartReminderService::class);

        $user->method('hasId')->willReturn(false);

        $request = $this->createMock(Request::class);
        $action = new GetSmartReminderStatus($acl, $entityManager, $user, $service);

        $this->expectException(Forbidden::class);
        $action->process($request);
    }
}
