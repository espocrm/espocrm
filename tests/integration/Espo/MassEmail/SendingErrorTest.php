<?php
/************************************************************************
 * This file is part of EspoCRM.
 *
 * EspoCRM – Open Source CRM application.
 * Copyright (C) 2014-2026 EspoCRM, Inc.
 * Website: https://www.espocrm.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * The interactive user interfaces in modified source and object code versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License version 3,
 * these Appropriate Legal Notices must retain the display of the "EspoCRM" word.
 ************************************************************************/

namespace tests\integration\Espo\MassEmail;

use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\Mail\EmailSender;
use Espo\Core\Mail\Exceptions\SendingError;
use Espo\Core\Mail\Sender;
use Espo\Core\Mail\Sender\ErrorReason;
use Espo\Core\Name\Field;
use Espo\Entities\EmailAddress;
use Espo\Entities\EmailTemplate;
use Espo\Modules\Crm\Entities\Campaign;
use Espo\Modules\Crm\Entities\CampaignLogRecord;
use Espo\Modules\Crm\Entities\EmailQueueItem;
use Espo\Modules\Crm\Entities\Lead;
use Espo\Modules\Crm\Entities\MassEmail;
use Espo\Modules\Crm\Tools\MassEmail\SendingProcessor;
use Espo\Repositories\EmailAddress as EmailAddressRepository;
use tests\integration\Core\BaseTestCase;

class SendingErrorTest extends BaseTestCase
{
    public function testRecipientNotFound(): void
    {
        $em = $this->getEntityManager();

        $emailAddress = 'not-existing@test.com';

        $lead = $em->createEntity(Lead::ENTITY_TYPE, [
            'lastName' => 'Test',
            Field::EMAIL_ADDRESS => $emailAddress,
        ]);

        $campaign = $em->createEntity(Campaign::ENTITY_TYPE, [
            Field::NAME => 'Test',
            Campaign::FIELD_TYPE => Campaign::TYPE_EMAIL,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $template = $em->createEntity(EmailTemplate::ENTITY_TYPE, [
            Field::NAME => 'Test',
            'subject' => 'Test',
            'body' => 'Test',
        ]);

        $massEmail = $em->createEntity(MassEmail::ENTITY_TYPE, [
            Field::NAME => 'Test',
            MassEmail::FIELD_STATUS => MassEmail::STATUS_IN_PROCESS,
            MassEmail::ATTR_CAMPAIGN_ID => $campaign->getId(),
            'emailTemplateId' => $template->getId(),
        ]);

        $queueItem = $em->createEntity(EmailQueueItem::ENTITY_TYPE, [
            EmailQueueItem::ATTR_MASS_EMAIL_ID => $massEmail->getId(),
            EmailQueueItem::FIELD_STATUS => EmailQueueItem::STATUS_PENDING,
            'emailAddress' => $emailAddress,
            'targetType' => Lead::ENTITY_TYPE,
            'targetId' => $lead->getId(),
        ]);

        $sender = $this->createMock(Sender::class);

        $sender->method('withParams')->willReturnSelf();
        $sender->method('withSmtpParams')->willReturnSelf();
        $sender->method('withAttachments')->willReturnSelf();
        $sender->method('withAddedHeader')->willReturnSelf();

        $sender
            ->expects(self::once())
            ->method('send')
            ->willThrowException(SendingError::create(ErrorReason::recipientNotFound));

        $emailSender = $this->createMock(EmailSender::class);

        $emailSender->method('create')->willReturn($sender);

        $processor = $this->getInjectableFactory()->createWithBinding(
            SendingProcessor::class,
            BindingContainerBuilder::create()
                ->bindInstance(EmailSender::class, $emailSender)
                ->build()
        );

        $massEmail = $em->getRDBRepositoryByClass(MassEmail::class)->getById($massEmail->getId());

        $this->assertNotNull($massEmail);

        /** @noinspection PhpUnhandledExceptionInspection */
        $processor->process($massEmail);

        // Failed on the first attempt, not retried.
        $em->refreshEntity($queueItem);

        $this->assertEquals(EmailQueueItem::STATUS_FAILED, $queueItem->get(EmailQueueItem::FIELD_STATUS));
        $this->assertEquals(1, $queueItem->getAttemptCount());

        // Hard bounce. The address is marked invalid.
        /** @var EmailAddressRepository $emailAddressRepository */
        $emailAddressRepository = $em->getRepository(EmailAddress::ENTITY_TYPE);

        $this->assertTrue($emailAddressRepository->getByAddress($emailAddress)?->isInvalid());

        $logRecord = $em->getRDBRepositoryByClass(CampaignLogRecord::class)
            ->where([
                'queueItemId' => $queueItem->getId(),
                'action' => CampaignLogRecord::ACTION_BOUNCED,
            ])
            ->findOne();

        $this->assertNotNull($logRecord);
        $this->assertEquals(CampaignLogRecord::BOUNCED_TYPE_HARD, $logRecord->get('stringAdditionalData'));
    }
}
