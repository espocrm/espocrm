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

namespace Espo\Tools\InstanceManager\Util;

class IntegrityUtil
{
    /** @var array<string, int> */
    private const array STRENGTH = [
        'sha256' => 1,
        'sha384' => 2,
        'sha512' => 3,
    ];

    public function compute(string $path, string $algorithm = 'sha512'): string
    {
        return $algorithm . '-' . base64_encode(hash_file($algorithm, $path, true));
    }

    public function verify(string $path, string $integrity): bool
    {
        $digests = [];

        $parts = preg_split('/\s+/', trim($integrity), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($parts as $entry) {
            [$algorithm, $digest] = array_pad(explode('-', $entry, 2), 2, '');
            $digest = explode('?', $digest, 2)[0];

            if (isset(self::STRENGTH[$algorithm])) {
                $digests[$algorithm][] = $digest;
            }
        }

        if ($digests === []) {
            return false;
        }

        uksort($digests, fn ($a, $b) => self::STRENGTH[$b] <=> self::STRENGTH[$a]);

        $algorithm = array_key_first($digests);

        $hash = hash_file($algorithm, $path, true);

        if ($hash === false) {
            return false;
        }

        $actual = base64_encode($hash);

        foreach ($digests[$algorithm] as $expected) {
            if (hash_equals($expected, $actual)) {
                return true;
            }
        }

        return false;
    }
}
