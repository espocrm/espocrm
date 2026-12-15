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

namespace Espo\Tools\DataPrivacy;

use Espo\Core\Acl;
use Espo\Core\Acl\Permission;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\FieldProcessing\EmailAddress\AccessChecker as EmailAddressAccessChecker;
use Espo\Core\FieldProcessing\PhoneNumber\AccessChecker as PhoneNumberAccessChecker;
use Espo\Core\Name\Field;
use Espo\Core\Name\Link;
use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Record\ServiceContainer as RecordServiceContainer;
use Espo\Core\Utils\FieldUtil;
use Espo\Core\Utils\Metadata;
use Espo\Entities\Attachment;
use Espo\Entities\EmailAddress;
use Espo\Entities\Note;
use Espo\Entities\PhoneNumber;
use Espo\Entities\User;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Traversable;

class Eraser
{
    public function __construct(
        private RecordServiceContainer $recordServiceContainer,
        private EmailAddressAccessChecker $emailAddressAccessChecker,
        private PhoneNumberAccessChecker $phoneNumberAccessChecker,
        private Acl $acl,
        private EntityManager $entityManager,
        private FieldUtil $fieldUtil,
        private User $user,
        private Metadata $metadata,
    ) {}

    /**
     * @param string[] $fieldList
     * @throws Forbidden
     * @throws NotFound
     */
    public function erase(string $entityType, string $id, array $fieldList): void
    {
        $this->assertAccess();
        $this->assertPersonalData($entityType, $fieldList);

        $entity = $this->getEntity($entityType, $id);

        $this->assertNotForbiddenFields($entityType, $fieldList);

        $this->processInternal($entity, $fieldList);

        $this->entityManager->saveEntity($entity);

        $this->eraseInStream($entity, $fieldList);
    }

    private function erasePhoneNumber(Entity $entity, string $field): void
    {
        /** @var Traversable<int, PhoneNumber> $phoneNumbers */
        $phoneNumbers = $this->entityManager
            ->getRelation($entity, Link::PHONE_NUMBERS)
            ->find();

        foreach ($phoneNumbers as $phoneNumber) {
            if (
                $this->phoneNumberAccessChecker->checkEdit($this->user, $phoneNumber, $entity)
            ) {
                $phoneNumber->set(Field::NAME, 'ERASED:' . $phoneNumber->getId());
                $phoneNumber->setOptedOut(true);

                $this->entityManager->saveEntity($phoneNumber);
            }
        }

        $entity->clear($field);
        $entity->clear($field . 'Data');
    }

    private function eraseEmailAddress(Entity $entity, string $field): void
    {
        /** @var Traversable<int, EmailAddress> $emailAddresses */
        $emailAddresses = $this->entityManager
            ->getRelation($entity, Link::EMAIL_ADDRESSES)
            ->find();

        foreach ($emailAddresses as $emailAddress) {
            if (
                $this->emailAddressAccessChecker->checkEdit($this->user, $emailAddress, $entity)
            ) {
                $emailAddress->set(Field::NAME, 'ERASED:' . $emailAddress->getId());
                $emailAddress->setOptedOut(true);

                $this->entityManager->saveEntity($emailAddress);
            }
        }

        $entity->clear($field);
        $entity->clear($field . 'Data');
    }

    private function eraseFile(Entity $entity, string $field): void
    {
        $attachmentId = $entity->get($field . 'Id');

        if (!$attachmentId) {
            return;
        }

        $attachment = $this->entityManager->getEntityById(Attachment::ENTITY_TYPE, $attachmentId);

        if ($attachment) {
            $this->entityManager->removeEntity($attachment);
        }
    }

    private function eraseAttachmentMultiple(Entity $entity, string $field): void
    {
        $attachmentList = $entity->get($field);

        foreach ($attachmentList as $attachment) {
            $this->entityManager->removeEntity($attachment);
        }
    }

    /**
     * @param string[] $fieldList
     * @throws Forbidden
     */
    private function assertNotForbiddenFields(string $entityType, array $fieldList): void
    {
        $forbiddenFieldList = $this->acl->getScopeForbiddenFieldList($entityType, Table::ACTION_EDIT);

        foreach ($fieldList as $field) {
            if (in_array($field, $forbiddenFieldList)) {
                throw new Forbidden("Field '$field' is forbidden to edit.");
            }
        }
    }

    /**
     * @throws NotFound
     * @throws Forbidden
     */
    private function getEntity(string $entityType, string $id): Entity
    {
        $entity = $this->entityManager->getEntityById($entityType, $id);

        if (!$entity) {
            throw new NotFound("Record not found.");
        }

        if (!$this->acl->check($entity, Table::ACTION_EDIT)) {
            throw new Forbidden("No edit access.");
        }

        $this->recordServiceContainer->get($entityType)
            ->loadAdditionalFields($entity);

        return $entity;
    }

    /**
     * @throws Forbidden
     */
    private function assertAccess(): void
    {
        if ($this->acl->getPermissionLevel(Permission::DATA_PRIVACY) === Table::LEVEL_NO) {
            throw new Forbidden("No 'dataPrivacy' permission.");
        }
    }

    /**
     * @param string[] $fieldList
     */
    private function processInternal(Entity $entity, array $fieldList): void
    {
        $entityType = $entity->getEntityType();

        foreach ($fieldList as $field) {
            $type = $this->metadata->get(['entityDefs', $entityType, 'fields', $field, 'type']);

            $attributeList = $this->fieldUtil->getActualAttributeList($entityType, $field);

            if ($type === FieldType::EMAIL) {
                $this->eraseEmailAddress($entity, $field);

                continue;
            }

            if ($type === FieldType::PHONE) {
                $this->erasePhoneNumber($entity, $field);

                continue;
            }

            if ($type === FieldType::FILE || $type === FieldType::IMAGE) {
                $this->eraseFile($entity, $field);
            } else if ($type === FieldType::ATTACHMENT_MULTIPLE) {
                $this->eraseAttachmentMultiple($entity, $field);
            }

            foreach ($attributeList as $attribute) {
                $entity->set($attribute, null);
            }
        }
    }

    /**
     * @param string[] $fieldList
     * @throws Forbidden
     */
    private function assertPersonalData(string $entityType, array $fieldList): void
    {
        if (!$this->metadata->get("scopes.$entityType.hasPersonalData")) {
            throw new Forbidden("Personal data is not enabled for '$entityType'.");
        }

        foreach ($fieldList as $field) {
            if (!$this->metadata->get("entityDefs.$entityType.fields.$field.isPersonalData")) {
                throw new Forbidden("Field '$field' is not personal data.");
            }
        }
    }

    /**
     * @param string[] $fieldList
     */
    private function eraseInStream(Entity $entity, array $fieldList): void
    {
        $entityType = $entity->getEntityType();

        $attributes = $this->getAttributeList($fieldList, $entityType);

        $notes = $this->getUpdateNotes($entity);

        foreach ($notes as $note) {
            $this->eraseInUpdateNote($note, $attributes);
        }
    }

    /**
     * @param string[] $fieldList
     * @return string[]
     */
    private function getAttributeList(array $fieldList, string $entityType): array
    {
        $attributes = [];

        foreach ($fieldList as $field) {
            array_push($attributes, ...$this->fieldUtil->getAttributeList($entityType, $field));
        }

        return $attributes;
    }

    /**
     * @return iterable<int, Note>
     */
    private function getUpdateNotes(Entity $entity): iterable
    {
        return $this->entityManager
            ->getRDBRepositoryByClass(Note::class)
            ->sth()
            ->where([
                Note::FIELD_TYPE => Note::TYPE_UPDATE,
                Field::PARENT . 'Id' => $entity->getId(),
                Field::PARENT . 'Type' => $entity->getEntityType(),
            ])
            ->find();
    }

    /**
     * @param string[] $attributes
     */
    private function eraseInUpdateNote(Note $note, array $attributes): void
    {
        $data = $note->getData();

        $was = $data->{Note::DATA_ATTR_ATTRIBUTES}->{Note::DATA_ATTR_ATTRIBUTES_WAS} ?? null;
        $became = $data->{Note::DATA_ATTR_ATTRIBUTES}->{Note::DATA_ATTR_ATTRIBUTES_BECAME} ?? null;

        foreach ($attributes as $attribute) {
            if ($was && ($was->$attribute ?? null) !== null) {
                unset($was->$attribute);
            }

            if ($became && ($became->$attribute ?? null) !== null) {
                unset($became->$attribute);
            }
        }

        $note->setData($data);

        if (!$note->isAttributeChanged(Note::FIELD_DATA)) {
            return;
        }

        $this->entityManager->saveEntity($note);
    }
}
