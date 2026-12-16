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

namespace tests\unit\Espo\Modules\Crm\Tools\Opportunity\Report;

use Espo\Core\Field\Date;
use Espo\Modules\Crm\Tools\Opportunity\Report\DateRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DateRangeTest extends TestCase
{
    /**
     * Reports select `closeDate >= from AND closeDate < to`.
     */
    #[DataProvider('betweenProvider')]
    public function testBetweenIncludesLastDay(string $from, string $to, string $expectedTo): void
    {
        $range = new DateRange(
            DateRange::TYPE_BETWEEN,
            Date::fromString($from),
            Date::fromString($to)
        );

        [$rangeFrom, $rangeTo] = $range->getRange();

        $this->assertSame($from, $rangeFrom?->toString());
        $this->assertSame($expectedTo, $rangeTo?->toString());

        // The entered dates are not changed.
        $this->assertSame($to, $range->getTo()?->toString());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function betweenProvider(): array
    {
        return [
            'full year' => ['2026-01-01', '2026-12-31', '2027-01-01'],
            'leap year February' => ['2028-02-01', '2028-02-29', '2028-03-01'],
            'mid-month' => ['2026-03-10', '2026-03-20', '2026-03-21'],
            'single day' => ['2026-06-30', '2026-06-30', '2026-07-01'],
        ];
    }

    public function testEver(): void
    {
        $range = new DateRange(DateRange::TYPE_EVER);

        $this->assertSame([null, null], $range->getRange());
    }
}
