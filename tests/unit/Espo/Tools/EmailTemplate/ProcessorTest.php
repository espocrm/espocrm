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

use Espo\Core\AclManager;
use Espo\Core\FileStorage\Manager as FileStorageManager;
use Espo\Core\Htmlizer\HtmlizerFactory;
use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Record\ServiceContainer;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\DateTime as DateTimeUtil;
use Espo\Core\Utils\Language;
use Espo\Core\Utils\Metadata;
use Espo\Core\Utils\NumberUtil;
use Espo\Entities\EmailTemplate;
use Espo\Entities\User;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Type\AttributeType;
use Espo\Tools\EmailTemplate\Data;
use Espo\Tools\EmailTemplate\EntityMapProvider;
use Espo\Tools\EmailTemplate\Formatter;
use Espo\Tools\EmailTemplate\Params;
use Espo\Tools\EmailTemplate\PlaceholdersProvider;
use Espo\Tools\EmailTemplate\Processor;
use PHPUnit\Framework\TestCase;

class ProcessorTest extends TestCase
{
    /**
     * @var array<string, array{string, string}>
     */
    private array $defs = [
        'firstName' => [FieldType::VARCHAR, AttributeType::VARCHAR],
        'description' => [FieldType::TEXT, AttributeType::TEXT],
        'website' => [FieldType::URL, AttributeType::VARCHAR],
        'note' => [FieldType::WYSIWYG, AttributeType::TEXT],
    ];

    private function createProcessor(): Processor
    {
        $metadata = $this->createMock(Metadata::class);

        $metadata
            ->method('get')
            ->willReturnCallback(function ($key) {
                if (
                    is_array($key) &&
                    count($key) === 5 &&
                    $key[0] === 'entityDefs' &&
                    $key[1] === 'Lead' &&
                    $key[4] === 'type'
                ) {
                    return $this->defs[$key[3]][0] ?? null;
                }

                return null;
            });

        $formatter = new Formatter(
            $metadata,
            $this->createMock(Config::class),
            $this->createMock(DateTimeUtil::class),
            $this->createMock(NumberUtil::class),
            $this->createMock(Language::class),
        );

        $aclManager = $this->createMock(AclManager::class);

        $aclManager
            ->method('getScopeRestrictedAttributeList')
            ->willReturn([]);

        $placeholdersProvider = $this->createMock(PlaceholdersProvider::class);

        $placeholdersProvider
            ->method('get')
            ->willReturn([]);

        return new Processor(
            $formatter,
            $this->createMock(EntityManager::class),
            $aclManager,
            $this->createMock(ServiceContainer::class),
            $this->createMock(Config::class),
            $this->createMock(FileStorageManager::class),
            $this->createMock(User::class),
            $this->createMock(HtmlizerFactory::class),
            $placeholdersProvider,
            $this->createMock(EntityMapProvider::class),
        );
    }

    /**
     * @param array<string, mixed> $values
     */
    private function createLead(array $values): Entity
    {
        $entity = $this->createMock(Entity::class);

        $entity
            ->method('getEntityType')
            ->willReturn('Lead');

        $entity
            ->method('hasId')
            ->willReturn(false);

        $entity
            ->method('getAttributeList')
            ->willReturn(array_keys($this->defs));

        $entity
            ->method('getAttributeType')
            ->willReturnCallback(fn ($attribute) => $this->defs[$attribute][1] ?? null);

        $entity
            ->method('get')
            ->willReturnCallback(fn ($attribute) => $values[$attribute] ?? null);

        return $entity;
    }

    private function createTemplate(string $subject, string $body, bool $isHtml): EmailTemplate
    {
        $template = $this->createMock(EmailTemplate::class);

        $template
            ->method('getSubject')
            ->willReturn($subject);

        $template
            ->method('getBody')
            ->willReturn($body);

        $template
            ->method('isHtml')
            ->willReturn($isHtml);

        return $template;
    }

    private function process(EmailTemplate $template, Entity $lead): array
    {
        $user = $this->createMock(Entity::class);

        $user
            ->method('getEntityType')
            ->willReturn(User::ENTITY_TYPE);

        $result = $this->createProcessor()->process(
            $template,
            Params::create(),
            Data::create()->withEntityHash([
                'Lead' => $lead,
                User::ENTITY_TYPE => $user,
            ]),
        );

        return [$result->getSubject(), $result->getBody()];
    }

    public function testHtmlTemplateEscapesBodyAndKeepsSubjectPlain(): void
    {
        $lead = $this->createLead([
            'firstName' => "O'Brien",
            'description' => "<h2>X</h2> & 'q'\nline2",
            'website' => 'https://a.com/?a=1&b="><b>x',
            'note' => '<p>A &amp; <b>B</b></p>',
        ]);

        /** @noinspection HtmlUnknownTarget */
        $template = $this->createTemplate(
            'Hi {Lead.firstName} {Lead.description}',
            '<a href="{Lead.website}">{Lead.firstName}</a> {Lead.description} {Lead.note}',
            true,
        );

        [$subject, $body] = $this->process($template, $lead);

        $this->assertSame("Hi O'Brien <h2>X</h2> & 'q' line2", $subject);

        $this->assertSame(
            '<a href="https://a.com/?a=1&b=%22%3E%3Cb%3Ex">O&#039;Brien</a> ' .
            "&lt;h2&gt;X&lt;/h2&gt; &amp; &#039;q&#039;<br />\nline2 " .
            '<p>A &amp; <b>B</b></p>',
            $body
        );
    }

    public function testPlainTextTemplateIsNotEscaped(): void
    {
        $lead = $this->createLead([
            'firstName' => "O'Brien",
            'description' => "<h2>X</h2> & 'q'\nline2",
            'website' => 'https://a.com/?a=1&b="x',
        ]);

        $template = $this->createTemplate(
            'Hi {Lead.firstName}',
            "{Lead.firstName} {Lead.description} {Lead.website}",
            false,
        );

        [$subject, $body] = $this->process($template, $lead);

        $this->assertSame("Hi O'Brien", $subject);
        $this->assertSame("O'Brien <h2>X</h2> & 'q'\nline2 https://a.com/?a=1&b=\"x", $body);
    }

    public function testEmptyValuesAreReplaced(): void
    {
        $lead = $this->createLead([
            'firstName' => 'Ann',
        ]);

        foreach ([true, false] as $isHtml) {
            $template = $this->createTemplate(
                'Hi {Lead.firstName} [{Lead.description}] [{Lead.website}]',
                '[{Lead.description}] [{Lead.website}] [{Lead.note}]',
                $isHtml,
            );

            [$subject, $body] = $this->process($template, $lead);

            $this->assertSame('Hi Ann [] []', $subject);
            $this->assertSame('[] [] []', $body);
        }
    }
}
