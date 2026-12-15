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

namespace tests\integration\Espo\Tools\DataPrivacy;

use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Record\CreateParams;
use Espo\Core\Record\ServiceContainer;
use Espo\Core\Record\UpdateParams;
use Espo\Entities\EmailAddress;
use Espo\Entities\Note;
use Espo\Modules\Crm\Entities\Contact;
use Espo\Tools\DataPrivacy\Eraser;
use tests\integration\Core\BaseTestCase;

class EraserTest extends BaseTestCase
{
    public function testEraseFields(): void
    {
        $contact = $this->createContact();

        $eraser = $this->getInjectableFactory()->create(Eraser::class);

        /** @noinspection PhpUnhandledExceptionInspection */
        $eraser->erase(Contact::ENTITY_TYPE, $contact->getId(), [
            'name',
            'emailAddress',
            'address',
        ]);

        $em = $this->getEntityManager();

        $contact = $em->getRDBRepositoryByClass(Contact::class)->getById($contact->getId());

        $this->assertNotNull($contact);

        $this->assertNull($contact->get('firstName'));
        $this->assertNull($contact->get('lastName'));
        $this->assertNull($contact->get('addressCity'));
        $this->assertNull($contact->get('addressStreet'));
        $this->assertStringStartsWith('ERASED:', $contact->get('emailAddress'));

        $this->assertEquals('Test description', $contact->get('description'));

        $emailAddress = $em->getRDBRepositoryByClass(EmailAddress::class)
            ->where(['lower' => 'test@test.com'])
            ->findOne();

        $this->assertNull($emailAddress);

        $emailAddresses = $em->getRelation($contact, 'emailAddresses')->find();

        foreach ($emailAddresses as $emailAddress) {
            $this->assertInstanceOf(EmailAddress::class, $emailAddress);
            $this->assertStringStartsWith('ERASED:', $emailAddress->getAddress());
            $this->assertTrue($emailAddress->isOptedOut());
        }
    }

    public function testEraseNotPersonal(): void
    {
        $contact = $this->createContact();

        $eraser = $this->getInjectableFactory()->create(Eraser::class);

        $this->expectException(Forbidden::class);

        /** @noinspection PhpUnhandledExceptionInspection */
        $eraser->erase(Contact::ENTITY_TYPE, $contact->getId(), ['description']);
    }

    public function testEraseInStream(): void
    {
        $this->getMetadata()->set('entityDefs', Contact::ENTITY_TYPE, [
            'fields' => [
                'description' => [
                    'isPersonalData' => true,
                    'audited' => true,
                ],
                'address' => [
                    'audited' => true,
                ],
                'doNotCall' => [
                    'audited' => true,
                ],
            ],
        ]);
        $this->getMetadata()->save();

        $contact = $this->createContact();

        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(Contact::class);

        /** @noinspection PhpUnhandledExceptionInspection */
        $service->update($contact->getId(), (object) [
            'description' => 'Description 2',
            'addressCity' => 'City 2',
            'doNotCall' => true,
        ], UpdateParams::create());

        /** @noinspection PhpUnhandledExceptionInspection */
        $service->update($contact->getId(), (object) [
            'doNotCall' => false,
        ], UpdateParams::create());

        $notesBefore = $this->getUpdateNotes($contact);

        $this->assertCount(2, $notesBefore);

        $untouchedNote = $this->findNoteWithoutAttribute($notesBefore, 'description');

        $this->assertNotNull($untouchedNote);

        $eraser = $this->getInjectableFactory()->create(Eraser::class);

        /** @noinspection PhpUnhandledExceptionInspection */
        $eraser->erase(Contact::ENTITY_TYPE, $contact->getId(), ['description', 'address']);

        $notes = $this->getUpdateNotes($contact);

        // A note created by the erase itself must be also processed.
        $this->assertCount(3, $notes);

        $erasedAttributes = [
            'description',
            'addressCity',
            'addressStreet',
        ];

        $hasDoNotCall = false;

        foreach ($notes as $note) {
            $was = $note->getData()->{Note::DATA_ATTR_ATTRIBUTES}->{Note::DATA_ATTR_ATTRIBUTES_WAS};
            $became = $note->getData()->{Note::DATA_ATTR_ATTRIBUTES}->{Note::DATA_ATTR_ATTRIBUTES_BECAME};

            foreach ($erasedAttributes as $attribute) {
                $this->assertNull($was->$attribute ?? null);
                $this->assertNull($became->$attribute ?? null);
            }

            if (property_exists($was, 'doNotCall')) {
                $hasDoNotCall = true;
            }
        }

        // Not erased attributes are kept.
        $this->assertTrue($hasDoNotCall);

        $untouchedNoteAfter = $this->getEntityManager()
            ->getRDBRepositoryByClass(Note::class)
            ->getById($untouchedNote->getId());

        $this->assertNotNull($untouchedNoteAfter);

        $this->assertEquals($untouchedNote->getData(), $untouchedNoteAfter->getData());
    }

    private function createContact(): Contact
    {
        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(Contact::class);

        /** @noinspection PhpUnhandledExceptionInspection */
        return $service->create((object) [
            'firstName' => 'First',
            'lastName' => 'Last',
            'emailAddress' => 'test@test.com',
            'addressCity' => 'City 1',
            'addressStreet' => 'Street 1',
            'description' => 'Test description',
        ], CreateParams::create())->getEntity();
    }

    /**
     * @return Note[]
     */
    private function getUpdateNotes(Contact $contact): array
    {
        $collection = $this->getEntityManager()
            ->getRDBRepositoryByClass(Note::class)
            ->where([
                'type' => Note::TYPE_UPDATE,
                'parentId' => $contact->getId(),
                'parentType' => $contact->getEntityType(),
            ])
            ->find();

        return iterator_to_array($collection);
    }

    /**
     * @param Note[] $notes
     */
    private function findNoteWithoutAttribute(array $notes, string $attribute): ?Note
    {
        foreach ($notes as $note) {
            $was = $note->getData()->{Note::DATA_ATTR_ATTRIBUTES}->{Note::DATA_ATTR_ATTRIBUTES_WAS};

            if (!property_exists($was, $attribute)) {
                return $note;
            }
        }

        return null;
    }
}
