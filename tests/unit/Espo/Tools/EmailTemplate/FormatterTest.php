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

namespace tests\unit\Espo\Tools\EmailTemplate;

use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\DateTime as DateTimeUtil;
use Espo\Core\Utils\Language;
use Espo\Core\Utils\Metadata;
use Espo\Core\Utils\NumberUtil;
use Espo\ORM\Entity;
use Espo\ORM\Type\AttributeType;
use Espo\Tools\EmailTemplate\Formatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormatterTest extends TestCase
{
    private function createFormatter(?string $fieldType): Formatter
    {
        $metadata = $this->createMock(Metadata::class);

        $metadata
            ->method('get')
            ->willReturnCallback(function ($key) use ($fieldType) {
                if ($key === ['entityDefs', 'Lead', 'fields', 'test', 'type']) {
                    return $fieldType;
                }

                return null;
            });

        return new Formatter(
            metadata: $metadata,
            config: $this->createMock(Config::class),
            dateTime: $this->createMock(DateTimeUtil::class),
            number: $this->createMock(NumberUtil::class),
            language: $this->createMock(Language::class),
        );
    }

    private function createEntity(string $attributeType, mixed $value): Entity
    {
        $entity = $this->createMock(Entity::class);

        $entity
            ->method('getEntityType')
            ->willReturn('Lead');

        $entity
            ->method('getAttributeType')
            ->with('test')
            ->willReturn($attributeType);

        $entity
            ->method('get')
            ->with('test')
            ->willReturn($value);

        return $entity;
    }

    /**
     * @return array<string, array{?string, string, mixed, bool, string}>
     */
    public static function formatProvider(): array
    {
        $html = "<h2>X</h2> & 'q' \"w\"";

        return [
            'text html' => [
                FieldType::TEXT, AttributeType::TEXT, $html, false,
                '&lt;h2&gt;X&lt;/h2&gt; &amp; &#039;q&#039; &quot;w&quot;',
            ],
            'text html multiline' => [
                FieldType::TEXT, AttributeType::TEXT, "<b>a</b>\nb", false,
                "&lt;b&gt;a&lt;/b&gt;<br />\nb",
            ],
            'text plain' => [
                FieldType::TEXT, AttributeType::TEXT, "<b>a</b>\nb", true,
                "<b>a</b>\nb",
            ],
            'text empty html' => [
                FieldType::TEXT, AttributeType::TEXT, null, false,
                '',
            ],
            'text empty plain' => [
                FieldType::TEXT, AttributeType::TEXT, null, true,
                '',
            ],
            'varchar html' => [
                FieldType::VARCHAR, AttributeType::VARCHAR, $html, false,
                '&lt;h2&gt;X&lt;/h2&gt; &amp; &#039;q&#039; &quot;w&quot;',
            ],
            'varchar no nl2br' => [
                FieldType::VARCHAR, AttributeType::VARCHAR, "a\nb", false,
                "a\nb",
            ],
            'varchar plain' => [
                FieldType::VARCHAR, AttributeType::VARCHAR, $html, true,
                $html,
            ],
            'varchar empty html' => [
                FieldType::VARCHAR, AttributeType::VARCHAR, null, false,
                '',
            ],
            'varchar empty plain' => [
                FieldType::VARCHAR, AttributeType::VARCHAR, null, true,
                '',
            ],
            'varchar without field' => [
                null, AttributeType::VARCHAR, '<b>a</b>', false,
                '&lt;b&gt;a&lt;/b&gt;',
            ],
            'url html' => [
                FieldType::URL, AttributeType::VARCHAR, 'https://a.com/?a=1&b="><b>x\' y', false,
                'https://a.com/?a=1&b=%22%3E%3Cb%3Ex%27%20y',
            ],
            'url plain' => [
                FieldType::URL, AttributeType::VARCHAR, 'https://a.com/?a=1&b="x', true,
                'https://a.com/?a=1&b="x',
            ],
            'wysiwyg html' => [
                FieldType::WYSIWYG, AttributeType::TEXT, '<p>A &amp; <b>B</b></p>', false,
                '<p>A &amp; <b>B</b></p>',
            ],
            'wysiwyg empty' => [
                FieldType::WYSIWYG, AttributeType::TEXT, null, false,
                '',
            ],
        ];
    }

    #[DataProvider('formatProvider')]
    public function testFormat(
        ?string $fieldType,
        string $attributeType,
        mixed $value,
        bool $isPlainText,
        string $expected,
    ): void {

        $formatter = $this->createFormatter($fieldType);
        $entity = $this->createEntity($attributeType, $value);

        $this->assertSame($expected, $formatter->formatAttributeValue($entity, 'test', $isPlainText));
    }
}
