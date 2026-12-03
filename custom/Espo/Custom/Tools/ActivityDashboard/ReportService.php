<?php

namespace Espo\Custom\Tools\ActivityDashboard;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Select\SelectBuilderFactory;
use Espo\Entities\Email;
use Espo\Modules\Crm\Entities\Account;
use Espo\Modules\Crm\Entities\Call;
use Espo\Modules\Crm\Entities\Meeting;
use Espo\ORM\EntityManager;
use Espo\ORM\Query\Part\Expression;
use stdClass;

/**
 * Aggregates Account-linked activities over a lookback window grouped by activity type.
 */
class ReportService
{
    public const int DEFAULT_DAYS = 30;
    public const int MAX_DAYS = 365;

    /**
     * Activity entity types mapped to their primary and optional fallback date fields.
     *
     * @var array<string, array{dateField: string, fallbackDateField: ?string}>
     */
    private const array ACTIVITY_TYPES = [
        Call::ENTITY_TYPE => [
            'dateField' => 'dateStart',
            'fallbackDateField' => null,
        ],
        Meeting::ENTITY_TYPE => [
            'dateField' => 'dateStart',
            'fallbackDateField' => null,
        ],
        Email::ENTITY_TYPE => [
            'dateField' => 'dateSent',
            'fallbackDateField' => 'createdAt',
        ],
    ];

    public function __construct(
        private Acl $acl,
        private EntityManager $entityManager,
        private SelectBuilderFactory $selectBuilderFactory,
    ) {}

    /**
     * Run the Account activity summary report.
     *
     * @throws BadRequest
     * @throws Forbidden
     */
    public function run(int $days = self::DEFAULT_DAYS): stdClass
    {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new BadRequest(
                sprintf('Parameter `days` must be between 1 and %d.', self::MAX_DAYS)
            );
        }

        if (!$this->acl->checkScope(Account::ENTITY_TYPE, Table::ACTION_READ)) {
            throw new Forbidden();
        }

        $cutoff = (new DateTimeImmutable(sprintf('-%d days', $days), new DateTimeZone('UTC')))
            ->format('Y-m-d H:i:s');

        $keyList = [];
        $dataMap = [];
        $total = 0;

        foreach (self::ACTIVITY_TYPES as $entityType => $dateConfig) {
            $keyList[] = $entityType;

            if (!$this->acl->checkScope($entityType, Table::ACTION_READ)) {
                $dataMap[$entityType] = 0;

                continue;
            }

            $count = $this->countAccountActivities(
                $entityType,
                $dateConfig['dateField'],
                $dateConfig['fallbackDateField'],
                $cutoff
            );

            $dataMap[$entityType] = $count;
            $total += $count;
        }

        return (object) [
            'keyList' => $keyList,
            'dataMap' => $dataMap,
            'total' => $total,
            'days' => $days,
        ];
    }

    /**
     * Count distinct ACL-accessible activity records linked to non-deleted Accounts since cutoff.
     */
    private function countAccountActivities(
        string $entityType,
        string $dateField,
        ?string $fallbackDateField,
        string $cutoff
    ): int {
        $dateCondition = $fallbackDateField !== null
            ? [
                'OR' => [
                    [$dateField . '>=' => $cutoff],
                    ['AND' => [$dateField => null, $fallbackDateField . '>=' => $cutoff]],
                ],
            ]
            : [$dateField . '>=' => $cutoff];

        $subQuery = $this->selectBuilderFactory
            ->create()
            ->from($entityType)
            ->withStrictAccessControl()
            ->buildQueryBuilder()
            ->select('id')
            ->distinct()
            ->join('account', 'account')
            ->where([
                'accountId!=' => null,
                'account.deleted' => false,
                $dateCondition,
            ])
            ->build();

        $countQuery = $this->entityManager
            ->getQueryBuilder()
            ->select()
            ->fromQuery($subQuery, 'activitySub')
            ->select([
                [Expression::count(Expression::column('activitySub.id')), 'activityCount'],
            ])
            ->build();

        $sth = $this->entityManager
            ->getQueryExecutor()
            ->execute($countQuery);

        $row = $sth->fetch();

        return $row ? intval($row['activityCount']) : 0;
    }
}
