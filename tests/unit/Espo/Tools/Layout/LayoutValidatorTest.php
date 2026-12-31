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

namespace tests\unit\Espo\Tools\Layout;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Json;
use Espo\Core\Utils\Metadata;
use Espo\Tools\Layout\Validation\LayoutValidator;
use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class LayoutValidatorTest extends TestCase
{
    private const string SCOPE = 'Test';

    private LayoutValidator $validator;

    protected function setUp(): void
    {
        $map = [
            'clientDefs.Test.additionalLayouts.listCustom.type' => 'list',
        ];

        $metadata = $this->createMock(Metadata::class);
        $metadata
            ->method('get')
            ->willReturnCallback(fn (string $key) => $map[$key] ?? null);

        $injectableFactory = $this->createMock(InjectableFactory::class);
        $injectableFactory
            ->method('create')
            ->willReturnCallback(fn (string $className) => new $className());

        $this->validator = new LayoutValidator($metadata, $injectableFactory);
    }

    /**
     * Layouts the application is shipped with must be accepted, except those with views.
     */
    public function testShipped(): void
    {
        $count = 0;

        foreach ($this->getShippedFiles() as $file) {
            $name = $file->getBasename('.json');
            $contents = (string) file_get_contents($file->getPathname());

            // Views are allowed only in layout files.
            if (str_contains($contents, '"view"')) {
                continue;
            }

            $data = Json::decode($contents);

            try {
                $this->validator->assertValid(self::SCOPE, $name, $data);
            } catch (BadRequest $e) {
                $this->fail($file->getPathname() . ': ' . $e->getMessage());
            }

            $count++;
        }

        $this->assertGreaterThan(0, $count);
    }

    #[DataProvider('validProvider')]
    public function testValid(string $name, string $json): void
    {
        $this->expectNotToPerformAssertions();

        $this->validator->assertValid(self::SCOPE, $name, Json::decode($json));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validProvider(): array
    {
        return [
            'detail, null note and empty cell' => [
                'detail',
                '[{"rows": [[{"name": "a", "fullWidth": true}, false]], "noteText": null}]',
            ],
            'detail, columns' => ['detail', '[{"columns": [[{"name": "a"}]]}]'],
            'panels, empty' => ['sidePanelsDetail', '{}'],
            'panels, editor params' => [
                'bottomPanelsDetail',
                '{"a": {"index": 0, "style": "danger", "sticked": true, "dynamicLogicVisible": null}, ' .
                '"b": {"disabled": true}, "_tabBreak_0": {"index": 1, "tabBreak": true, "tabLabel": "B"}}',
            ],
            'panels, logic' => [
                'bottomPanelsDetail',
                '{"a": {"dynamicLogicVisible": {"conditionGroup": [' .
                '{"type": "not", "value": {"type": "isTrue", "attribute": "b"}}, ' .
                '{"type": "or", "value": [{"type": "in", "attribute": "c", "value": ["1"]}]}' .
                ']}, "dynamicLogicStyled": null}}',
            ],
            'panels, not customized' => ['bottomPanelsDetail', 'false'],
            'unknown type' => ['unknown', '"a"'],
        ];
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(string $name, string $json, string $message): void
    {
        $this->expectException(BadRequest::class);
        $this->expectExceptionMessage($message);

        $this->validator->assertValid(self::SCOPE, $name, Json::decode($json));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidProvider(): array
    {
        return [
            'detail, null' => ['detail', 'null', 'must be a list'],
            'detail, null panel' => ['detail', '[null]', 'Panel 1: must be an object'],
            'detail, no rows' => ['detail', '[{"rows": []}, {}]', 'Panel 2: rows must be a list'],
            'detail, bad columns' => ['detail', '[{"columns": {}}]', 'Panel 1: columns must be a list'],
            'detail, rows and columns' => ['detail', '[{"rows": [], "columns": []}]', 'cannot be used together'],
            'detail, bad row' => ['detail', '[{"rows": [{}]}]', 'must contain only lists'],
            'detail, null cell' => ['detail', '[{"rows": [[null]]}]', 'a cell must be'],
            'detail, bad cell name' => ['detail', '[{"rows": [[{"name": {}}]]}]', 'a cell must be'],
            'detail, bad style' => ['detail', '[{"rows": [], "style": "x"}]', 'Panel 1: style must be one of'],
            'detail, bad bool' => [
                'detail',
                '[{"rows": [[{"name": "a", "noLabel": 1}]]}]',
                'Panel 1, cell: noLabel must be a boolean',
            ],
            'detail, bad note' => ['detail', '[{"rows": [], "noteText": 1}]', 'noteText'],
            'list, object' => ['list', '{}', 'must be a list'],
            'list, null column' => ['list', '[null]', 'Column 1: must be an object'],
            'list, no name' => ['list', '[{"name": "a"}, {}]', 'Column 2: name'],
            'list, custom layout' => ['listCustom', '[{}]', 'Column 1: name'],
            'filters, object item' => ['filters', '["a", {"name": "b"}]', 'Item 2: must be a string'],
            'relationships, no name' => ['relationships', '["a", {"name": "b"}, {}]', 'Item 3: must be'],
            'panels, list' => ['sidePanelsDetail', '[{}]', 'must be an object'],
            'detail, unknown panel param' => ['detail', '[{"rows": [], "custom": 1}]', 'Panel 1: custom'],
            'detail, view' => ['detail', '[{"rows": [[false, {"name": "a", "view": "x"}]]}]', 'Panel 1, cell: view'],
            'list, bad bool' => ['list', '[{"name": "a", "link": "true"}]', 'Column 1: link must be a boolean'],
            'list, bad width' => ['list', '[{"name": "a", "width": "10"}]', 'Column 1: width must be a number'],
            'list, bad align' => ['list', '[{"name": "a", "align": "x"}]', 'Column 1: align must be one of'],
            'list, view' => ['list', '[{"name": "a"}, {"name": "b", "view": {}}]', 'Column 2: view'],
            'side fields, view' => ['defaultSidePanel', '["a", {"name": "b", "view": "x"}]', 'Item 2: view'],
            'panels, view' => ['sidePanelsDetail', '{"a": {"view": "x"}}', 'Panel 1: view'],
            'panels, unknown param' => ['bottomPanelsDetail', '{"a": {"custom": null}}', 'Panel 1: custom'],
            'relationships, unknown param' => ['relationships', '["a", {"name": "b", "custom": 1}]', 'Item 2: custom'],
            'panels, logic without group' => [
                'sidePanelsDetail',
                '{"a": {"dynamicLogicVisible": {}}}',
                'Panel 1: dynamicLogicVisible',
            ],
            'panels, logic with null condition' => [
                'sidePanelsDetail',
                '{"a": {"dynamicLogicStyled": {"conditionGroup": [null]}}}',
                'Panel 1: dynamicLogicStyled',
            ],
            'panels, logic with unknown type' => [
                'sidePanelsDetail',
                '{"a": {"dynamicLogicVisible": {"conditionGroup": [{"type": "x", "attribute": "b"}]}}}',
                'Panel 1: dynamicLogicVisible',
            ],
            'detail, logic with bad nested group' => [
                'detail',
                '[{"rows": [], "dynamicLogicVisible": {"conditionGroup": [{"type": "or", "value": {}}]}}]',
                'Panel 1: dynamicLogicVisible',
            ],
            'panels, null panel' => ['sidePanelsDetail', '{"a": {}, "b": null}', 'Panel 2: must be an object'],
        ];
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private function getShippedFiles(): iterable
    {
        $flags = FilesystemIterator::SKIP_DOTS;
        $directory = new RecursiveDirectoryIterator('application/Espo', $flags);

        foreach (new RecursiveIteratorIterator($directory) as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (preg_match('#/layouts/.*\.json$#i', $path)) {
                yield $file;
            }
        }
    }
}
