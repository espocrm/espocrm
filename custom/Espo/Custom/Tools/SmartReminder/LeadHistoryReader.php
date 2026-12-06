<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Entities\Email;
use Espo\Entities\Note;
use Espo\Modules\Crm\Entities\Call;
use Espo\Modules\Crm\Entities\Lead;
use Espo\Modules\Crm\Entities\Meeting;
use Espo\Modules\Crm\Entities\Task;
use Espo\ORM\EntityManager;
use Throwable;

/**
 * Reads genuine interaction history for a Lead from EspoCRM repositories without fabricating records.
 */
class LeadHistoryReader
{
    private const int DEFAULT_HISTORY_LIMIT = 10;

    public function __construct(
        private EntityManager $entityManager,
    ) {}

    /**
     * Collect normalized interaction records and compute the authoritative last-contacted timestamp.
     *
     * @return array{
     *   lastContactedAt: ?DateTimeImmutable,
     *   referenceAt: DateTimeImmutable,
     *   hasContactHistory: bool,
     *   interactions: list<array{type: string, status: string, subject: string, timestamp: string, direction: ?string}>,
     *   upcoming: list<array{type: string, status: string, subject: string, timestamp: string}>
     * }
     */
    public function read(Lead $lead, ?DateTimeImmutable $fallbackNow = null): array
    {
        $leadId = $lead->hasId() ? trim($lead->getId()) : '';
        $utc = new DateTimeZone('UTC');
        $interactions = [];
        $upcoming = [];
        $lastContactedAt = null;

        if ($leadId !== '') {
            $calls = $this->fetchParentEntities(Call::ENTITY_TYPE, $leadId, 'dateStart');
            foreach ($calls as $call) {
                $status = (string) ($call->get('status') ?? '');
                $dt = $this->parseDateTime($call->get('dateEnd') ?? $call->get('dateStart') ?? $call->get('modifiedAt'), $utc);
                if ($dt === null) {
                    continue;
                }

                if ($status === Call::STATUS_HELD) {
                    $interactions[] = [
                        'type' => 'Call',
                        'status' => $status,
                        'subject' => $this->truncateSubject($call->get('name')),
                        'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                        'direction' => $this->nullableString($call->get('direction')),
                    ];
                    $lastContactedAt = $this->maxDateTime($lastContactedAt, $dt);
                } elseif ($status === Call::STATUS_PLANNED) {
                    $upcoming[] = [
                        'type' => 'Call',
                        'status' => $status,
                        'subject' => $this->truncateSubject($call->get('name')),
                        'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                    ];
                }
            }

            $meetings = $this->fetchParentEntities(Meeting::ENTITY_TYPE, $leadId, 'dateStart');
            foreach ($meetings as $meeting) {
                $status = (string) ($meeting->get('status') ?? '');
                $dt = $this->parseDateTime($meeting->get('dateEnd') ?? $meeting->get('dateStart') ?? $meeting->get('modifiedAt'), $utc);
                if ($dt === null) {
                    continue;
                }

                if ($status === Meeting::STATUS_HELD) {
                    $interactions[] = [
                        'type' => 'Meeting',
                        'status' => $status,
                        'subject' => $this->truncateSubject($meeting->get('name')),
                        'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                        'direction' => null,
                    ];
                    $lastContactedAt = $this->maxDateTime($lastContactedAt, $dt);
                } elseif ($status === Meeting::STATUS_PLANNED) {
                    $upcoming[] = [
                        'type' => 'Meeting',
                        'status' => $status,
                        'subject' => $this->truncateSubject($meeting->get('name')),
                        'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                    ];
                }
            }

            $emails = $this->fetchParentEntities(Email::ENTITY_TYPE, $leadId, 'dateSent');
            foreach ($emails as $email) {
                $status = (string) ($email->get('status') ?? '');
                if (!in_array($status, [Email::STATUS_SENT, Email::STATUS_ARCHIVED], true)) {
                    continue;
                }

                $dt = $this->parseDateTime($email->get('dateSent') ?? $email->get('createdAt'), $utc);
                if ($dt === null) {
                    continue;
                }

                $interactions[] = [
                    'type' => 'Email',
                    'status' => $status,
                    'subject' => $this->truncateSubject($email->get('name')),
                    'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                    'direction' => $status === Email::STATUS_SENT ? 'Outbound' : 'Archived',
                ];
                $lastContactedAt = $this->maxDateTime($lastContactedAt, $dt);
            }

            $tasks = $this->fetchParentEntities(Task::ENTITY_TYPE, $leadId, 'modifiedAt');
            foreach ($tasks as $task) {
                $status = (string) ($task->get('status') ?? '');
                $dt = $this->parseDateTime($task->get('dateEnd') ?? $task->get('modifiedAt') ?? $task->get('createdAt'), $utc);
                if ($dt === null) {
                    continue;
                }

                if ($status === Task::STATUS_COMPLETED) {
                    $interactions[] = [
                        'type' => 'Task',
                        'status' => $status,
                        'subject' => $this->truncateSubject($task->get('name')),
                        'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                        'direction' => null,
                    ];
                    $lastContactedAt = $this->maxDateTime($lastContactedAt, $dt);
                } elseif (in_array($status, [Task::STATUS_NOT_STARTED, Task::STATUS_STARTED, Task::STATUS_DEFERRED], true)) {
                    $upcoming[] = [
                        'type' => 'Task',
                        'status' => $status,
                        'subject' => $this->truncateSubject($task->get('name')),
                        'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                    ];
                }
            }

            $notes = $this->fetchStreamPosts($leadId);
            foreach ($notes as $note) {
                $dt = $this->parseDateTime($note->get('createdAt'), $utc);
                if ($dt === null) {
                    continue;
                }

                $interactions[] = [
                    'type' => 'Note',
                    'status' => 'Posted',
                    'subject' => $this->truncateSubject($note->get('post')),
                    'timestamp' => $dt->format(DateTimeImmutable::ATOM),
                    'direction' => null,
                ];
            }
        }

        usort(
            $interactions,
            static fn (array $a, array $b): int => strcmp($b['timestamp'], $a['timestamp'])
        );

        usort(
            $upcoming,
            static fn (array $a, array $b): int => strcmp($a['timestamp'], $b['timestamp'])
        );

        $createdAt = $this->parseDateTime($lead->get('createdAt'), $utc)
            ?? $fallbackNow?->setTimezone($utc)
            ?? new DateTimeImmutable('now', $utc);

        $referenceAt = $lastContactedAt ?? $createdAt;

        return [
            'lastContactedAt' => $lastContactedAt,
            'referenceAt' => $referenceAt,
            'hasContactHistory' => $lastContactedAt !== null,
            'interactions' => array_slice($interactions, 0, self::DEFAULT_HISTORY_LIMIT),
            'upcoming' => array_slice($upcoming, 0, 5),
        ];
    }

    /**
     * @return iterable<\Espo\ORM\Entity>
     */
    private function fetchParentEntities(string $entityType, string $leadId, string $orderField): iterable
    {
        if (!$this->entityManager->hasRepository($entityType)) {
            return [];
        }

        try {
            return $this->entityManager
                ->getRDBRepository($entityType)
                ->where([
                    'parentType' => Lead::ENTITY_TYPE,
                    'parentId' => $leadId,
                    'deleted' => false,
                ])
                ->order($orderField, 'DESC')
                ->limit(0, self::DEFAULT_HISTORY_LIMIT)
                ->find();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return iterable<\Espo\ORM\Entity>
     */
    private function fetchStreamPosts(string $leadId): iterable
    {
        if (!$this->entityManager->hasRepository(Note::ENTITY_TYPE)) {
            return [];
        }

        try {
            return $this->entityManager
                ->getRDBRepository(Note::ENTITY_TYPE)
                ->where([
                    'parentType' => Lead::ENTITY_TYPE,
                    'parentId' => $leadId,
                    'type' => 'Post',
                    'deleted' => false,
                ])
                ->order('createdAt', 'DESC')
                ->limit(0, 5)
                ->find();
        } catch (Throwable) {
            return [];
        }
    }

    private function parseDateTime(mixed $value, DateTimeZone $utc): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value->setTimezone($utc);
        }

        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable(trim($value), $utc);
        } catch (Throwable) {
            return null;
        }
    }

    private function maxDateTime(?DateTimeImmutable $current, DateTimeImmutable $candidate): DateTimeImmutable
    {
        if ($current === null || $candidate > $current) {
            return $candidate;
        }

        return $current;
    }

    private function truncateSubject(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $clean = preg_replace('/\s+/u', ' ', trim($value)) ?? '';

        if (mb_strlen($clean, 'UTF-8') > 120) {
            return mb_substr($clean, 0, 117, 'UTF-8') . '...';
        }

        return $clean;
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
