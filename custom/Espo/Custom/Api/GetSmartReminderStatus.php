<?php

namespace Espo\Custom\Api;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Custom\Tools\SmartReminder\SmartReminderService;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Lead;
use Espo\ORM\EntityManager;

/**
 * Authenticated API endpoint returning Smart Reminder status & inactivity metrics for a Lead.
 *
 * Route: GET /api/v1/SmartReminder/status?leadId=...
 */
class GetSmartReminderStatus implements Action
{
    public function __construct(
        private Acl $acl,
        private EntityManager $entityManager,
        private User $user,
        private SmartReminderService $smartReminderService,
    ) {}

    public function process(Request $request): Response
    {
        if (!$this->user->hasId() || $this->user->isSystem()) {
            throw new Forbidden('Authentication is required to inspect smart reminder status.');
        }

        if (!$this->acl->checkScope(Lead::ENTITY_TYPE, Table::ACTION_READ)) {
            throw new Forbidden('Access denied for Lead records.');
        }

        $leadId = $request->getQueryParam('leadId');

        if (!is_string($leadId) || trim($leadId) === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', trim($leadId))) {
            throw new BadRequest('Query parameter `leadId` is required and must be a valid CRM ID.');
        }

        $lead = $this->entityManager->getEntityById(Lead::ENTITY_TYPE, trim($leadId));

        if (!$lead instanceof Lead || $lead->get('deleted')) {
            throw new NotFound('Lead record was not found.');
        }

        if (!$this->acl->checkEntityRead($lead)) {
            throw new Forbidden('Access denied for the requested Lead record.');
        }

        $evaluation = $this->smartReminderService->evaluateLead($lead);

        return ResponseComposer::json([
            'success' => true,
            'leadId' => $evaluation['leadId'],
            'leadName' => $evaluation['leadName'],
            'lastContactedAt' => $evaluation['lastContactedAt'],
            'referenceAt' => $evaluation['referenceAt'],
            'hasContactHistory' => $evaluation['hasContactHistory'],
            'inactiveDays' => $evaluation['inactiveDays'],
            'thresholdDays' => $evaluation['thresholdDays'],
            'reminderStatus' => $evaluation['reminderStatus'],
            'lastReminderSentAt' => $evaluation['lastReminderSentAt'],
            'eligible' => $evaluation['eligible'],
            'ineligibilityReason' => $evaluation['ineligibilityReason'],
            'suggestedNextAction' => $evaluation['suggestedNextAction'],
            'timeZone' => $evaluation['timeZone'],
        ]);
    }
}
