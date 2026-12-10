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

namespace Espo\Tools\InstanceManager;

use Composer\Semver\Comparator;
use Generator;
use IteratorAggregate;
use RuntimeException;

/**
 * @implements IteratorAggregate<int, Release>
 */
class ReleaseList implements IteratorAggregate
{
    /** @var Release[] */
    private array $fetched = [];

    /** @var ?Generator<int, Release> */
    private ?Generator $source;

    private bool $toAdvance = false;

    /**
     * @param iterable<Release> $releases Releases. Newest first.
     */
    public function __construct(
        iterable $releases,
        private string $repositoryName,
    ) {
        $this->source = (fn () => yield from $releases)();
    }

    public function getIterator(): Generator
    {
        for ($i = 0; ; $i++) {
            if ($i >= count($this->fetched)) {
                $ended = !$this->fetchNext();

                if ($ended) {
                    return;
                }
            }

            yield $this->fetched[$i];
        }
    }

    private function fetchNext(): bool
    {
        // Advanced only when the next release is needed.
        if ($this->toAdvance) {
            $this->source?->next();

            $this->toAdvance = false;
        }

        if (!$this->source?->valid()) {
            $this->source = null;

            return false;
        }

        $release = $this->source->current()
            ->withRepositoryName($this->repositoryName);

        $previous = end($this->fetched) ?: null;

        if ($previous && Comparator::greaterThan($release->version, $previous->version)) {
            $message = "Repository '$this->repositoryName' returned releases of '$release->name' out of order.";

            throw new RuntimeException($message);
        }

        $this->fetched[] = $release;
        $this->toAdvance = true;

        return true;
    }
}
