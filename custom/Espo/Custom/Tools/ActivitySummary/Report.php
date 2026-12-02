<?php

namespace Espo\Custom\Tools\ActivitySummary;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\Forbidden;
use Espo\ORM\EntityManager;

class Report
{
    public function __construct(
        private Acl $acl,
        private EntityManager $entityManager
    ) {}

    public function run(): \stdClass
    {
        foreach (['Account', 'Call', 'Meeting', 'Email'] as $scope) {
            if (!$this->acl->checkScope($scope, Table::ACTION_READ)) {
                throw new Forbidden();
            }
        }

        $accounts = $this->entityManager
            ->getRDBRepository('Account')
            ->select(['id', 'name'])
            ->find();

        $result = [];

        foreach ($accounts as $account) {
            $id = $account->getId();

            $result[$id] = [
                'account' => $account->get('name'),
                'call' => 0,
                'meeting' => 0,
                'email' => 0,
                'total' => 0,
            ];
        }

        $dateFrom = (new \DateTimeImmutable('-30 days'))
            ->format('Y-m-d H:i:s');

        $activityTypes = [
            'Call' => 'call',
            'Meeting' => 'meeting',
            'Email' => 'email',
        ];

        foreach ($activityTypes as $entityType => $key) {
            $dateField = $entityType === 'Email'
                ? 'dateSent'
                : 'dateStart';

            $activities = $this->entityManager
                ->getRDBRepository($entityType)
                ->select(['id', 'accountId', 'parentId', 'parentType'])
                ->where([
    $dateField . '>=' => $dateFrom,
])
                ->find();

            foreach ($activities as $activity) {
                $accountIds = [];

                $accountId = $activity->get('accountId');
                $parentId = $activity->get('parentId');
                $parentType = $activity->get('parentType');

                if ($accountId) {
                    $accountIds[] = $accountId;
                }

                if ($parentType === 'Account' && $parentId) {
                    $accountIds[] = $parentId;
                }

                foreach (array_unique($accountIds) as $id) {
                    if (!isset($result[$id])) {
                        continue;
                    }

                    $result[$id][$key]++;
                    $result[$id]['total']++;
                }
            }
        }

        $response = new \stdClass();
        $response->data = array_values($result);
        $response->period = 'Last 30 days';

        return $response;
    }
}