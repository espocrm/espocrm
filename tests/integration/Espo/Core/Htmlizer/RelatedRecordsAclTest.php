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

namespace tests\integration\Espo\Core\Htmlizer;

use Espo\Core\Acl\Table;
use Espo\Core\Field\LinkMultiple;
use Espo\Core\Field\LinkMultipleItem;
use Espo\Core\Name\Field;
use Espo\Entities\EmailTemplate;
use Espo\Entities\User;
use Espo\Modules\Crm\Entities\Contact;
use Espo\Modules\Crm\Entities\Meeting;
use Espo\Tools\EmailTemplate\Data;
use Espo\Tools\EmailTemplate\Params;
use Espo\Tools\EmailTemplate\Processor;
use tests\integration\Core\BaseTestCase;

class RelatedRecordsAclTest extends BaseTestCase
{
    private const string BODY =
        '{{#each contacts}}[{{name}}|{{acceptanceStatus}}|{{description}}]{{/each}}' .
        '({{assignedUser.userName}})';

    /**
     * Not accessible records are listed but only with the data available through the field.
     */
    public function testLinkMultipleNoRecordAccess(): void
    {
        $user = $this->createUser('test', [
            'data' => $this->getRoleData(),
        ]);

        $meeting = $this->createMeeting($user);

        $this->authenticate('test');

        $body = $this->processTemplate($meeting);

        $this->assertStringContainsString('[Own|Accepted|own-note]', $body);
        $this->assertStringContainsString('[Other|Accepted|]', $body);
        $this->assertStringContainsString('(test)', $body);
    }

    /**
     * A forbidden link-multiple works the same way as a link without a field: only accessible records are listed.
     * A forbidden link is not available.
     */
    public function testForbiddenFields(): void
    {
        $forbidden = [
            Table::ACTION_READ => Table::LEVEL_NO,
            Table::ACTION_EDIT => Table::LEVEL_NO,
        ];

        $user = $this->createUser('test', [
            'data' => $this->getRoleData(),
            'fieldData' => [
                Meeting::ENTITY_TYPE => [
                    Meeting::LINK_CONTACTS => $forbidden,
                    Field::ASSIGNED_USER => $forbidden,
                ],
            ],
        ]);

        $meeting = $this->createMeeting($user);

        $this->authenticate('test');

        $body = $this->processTemplate($meeting);

        $this->assertStringContainsString('[Own|Accepted|own-note]', $body);
        $this->assertStringNotContainsString('Other', $body);
        $this->assertStringContainsString('()', $body);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getRoleData(): array
    {
        $scopeData = [
            Table::ACTION_CREATE => Table::LEVEL_NO,
            Table::ACTION_READ => Table::LEVEL_OWN,
            Table::ACTION_EDIT => Table::LEVEL_NO,
            Table::ACTION_DELETE => Table::LEVEL_NO,
        ];

        return [
            Meeting::ENTITY_TYPE => $scopeData,
            Contact::ENTITY_TYPE => $scopeData,
        ];
    }

    private function createMeeting(User $user): Meeting
    {
        $em = $this->getEntityManager();

        $ownContact = $em->getRDBRepositoryByClass(Contact::class)->getNew();
        $ownContact
            ->setLastName('Own')
            ->setDescription('own-note')
            ->setAssignedUser($user);
        $em->saveEntity($ownContact);

        $otherContact = $em->getRDBRepositoryByClass(Contact::class)->getNew();
        $otherContact
            ->setLastName('Other')
            ->setDescription('other-note');
        $em->saveEntity($otherContact);

        $contacts = LinkMultiple::create([
            $this->createAcceptedItem($ownContact),
            $this->createAcceptedItem($otherContact),
        ]);

        $meeting = $em->getRDBRepositoryByClass(Meeting::class)->getNew();
        $meeting
            ->setName('Test')
            ->setAssignedUser($user)
            ->setContacts($contacts);
        $em->saveEntity($meeting);

        return $meeting;
    }

    private function createAcceptedItem(Contact $contact): LinkMultipleItem
    {
        return LinkMultipleItem::create($contact->getId())
            ->withColumnValue('status', Meeting::ATTENDEE_STATUS_ACCEPTED);
    }

    private function processTemplate(Meeting $meeting): string
    {
        $template = $this->getEntityManager()
            ->getRDBRepositoryByClass(EmailTemplate::class)
            ->getNew();

        $template->setMultiple([
            'subject' => 'Test',
            'body' => self::BODY,
        ]);

        return $this->getInjectableFactory()
            ->create(Processor::class)
            ->process(
                $template,
                Params::create()->withApplyAcl(),
                Data::create()->withParent($meeting),
            )
            ->getBody();
    }
}
