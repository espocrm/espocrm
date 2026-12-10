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

namespace Espo\Tools\InstanceManager\Commands;

use Espo\Core\Console\Command;
use Espo\Core\Console\Command\Params;
use Espo\Core\Console\IO;
use Espo\Core\Utils\Util;
use Espo\Tools\InstanceManager\Console\CommandDefinition;
use Espo\Tools\InstanceManager\Console\CommandRegistry;

class Help implements Command
{
    private const string BIN = 'bin/instance';
    private const string INDENT = ' ';
    private const int GAP = 3;
    private const int DEFAULT_TERMINAL_WIDTH = 80;
    private const int MIN_DESCRIPTION_WIDTH = 30;
    private const string NEXT_LINE_INDENT = '    ';

    public function __construct(
        private CommandRegistry $registry,
    ) {}

    public function run(Params $params, IO $io): void
    {
        $commandName = $params->getArgument(0);

        if ($commandName === null) {
            $this->printCommandList($io);

            return;
        }

        $definition = $this->registry->get(Util::hyphenToCamelCase($commandName));

        if (!$definition) {
            $io->writeErrorLine("Command '$commandName' does not exist.");
            $io->writeErrorLine("Run '" . self::BIN . " help' to see the list of available commands.");
            $io->setExitStatus(1);

            return;
        }

        $this->printCommand($definition, $io);
    }

    private function printCommandList(IO $io): void
    {
        $rows = [];

        foreach ($this->registry->getAll() as $definition) {
            $rows[self::toCliName($definition->name)] = $definition->description;
        }

        $io->writeLine('');
        $io->writeLine('Available commands:');
        $io->writeLine('');
        $this->printRows($rows, $io);
        $io->writeLine('');
        $io->writeLine('Usage:');
        $io->writeLine('');
        $this->printUsage(self::BIN, ['<command>', '[<argument>...]', '[--<option>=<value>]', '[--<flag>]'], $io);
        $io->writeLine('');
        $io->writeLine(
            self::wrap(
                text: "Run '" . self::BIN . " help <command>' to see help for a specific command.",
                width: self::getTerminalWidth(),
                indent: '',
            )
        );
        $io->writeLine('');
    }

    private function printCommand(CommandDefinition $definition, IO $io): void
    {
        $flags = [];
        $options = [];

        foreach ($definition->flags as $name => $description) {
            $flags['--' . self::toCliName($name)] = $description;
        }

        foreach ($definition->options as $name => $description) {
            $options['--' . self::toCliName($name) . '=<value>'] = $description;
        }

        $usagePrefix = self::BIN . ' ' . self::toCliName($definition->name);
        $usageParts = [];

        foreach (array_keys($definition->arguments) as $argument) {
            $usageParts[] = $argument;
        }

        foreach (array_keys($options) as $option) {
            $usageParts[] = "[$option]";
        }

        foreach (array_keys($flags) as $flag) {
            $usageParts[] = "[$flag]";
        }

        $io->writeLine('');
        $io->writeLine('Command:');
        $io->writeLine('');
        $io->writeLine(self::INDENT . $definition->name);
        $io->writeLine('');

        $io->writeLine('');
        $io->writeLine('Description:');
        $io->writeLine('');
        $io->writeLine(
            self::INDENT .
            self::wrap(
                text: $definition->description,
                width: self::getTerminalWidth() - strlen(self::INDENT),
                indent: self::INDENT,
            )
        );

        $io->writeLine('');
        $io->writeLine('Usage:');
        $io->writeLine('');
        $this->printUsage($usagePrefix, $usageParts, $io);
        $io->writeLine('');

        $sections = [
            'Arguments' => $definition->arguments,
            'Options' => $options,
            'Flags' => $flags,
        ];

        $width = self::getWidth(array_merge(...array_values($sections)));

        foreach ($sections as $title => $rows) {
            if ($rows === []) {
                continue;
            }

            $io->writeLine("$title:");
            $io->writeLine('');
            $this->printRows($rows, $io, $width);
            $io->writeLine('');
        }
    }

    /**
     * @param array<string, string> $rows
     */
    private function printRows(array $rows, IO $io, ?int $width = null): void
    {
        $width ??= self::getWidth($rows);

        $terminalWidth = self::getTerminalWidth();
        $keyColumnWidth = strlen(self::INDENT) + $width + self::GAP;
        $descriptionWidth = $terminalWidth - $keyColumnWidth;

        foreach ($rows as $key => $description) {
            if ($descriptionWidth < self::MIN_DESCRIPTION_WIDTH) {
                $indent = self::INDENT . self::NEXT_LINE_INDENT;

                $io->writeLine(self::INDENT . $key);
                $io->writeLine(
                    $indent .
                    self::wrap(
                        text: $description,
                        width: $terminalWidth - strlen($indent),
                        indent: $indent,
                    )
                );

                continue;
            }

            $io->writeLine(
                self::INDENT .
                str_pad($key, $width + self::GAP) .
                self::wrap(
                    text: $description,
                    width: $descriptionWidth,
                    indent: str_repeat(' ', $keyColumnWidth),
                )
            );
        }
    }

    /**
     * @param string[] $parts
     */
    private function printUsage(string $prefix, array $parts, IO $io): void
    {
        if ($parts === []) {
            $io->writeLine(self::INDENT . $prefix);

            return;
        }

        $offset = strlen(self::INDENT . $prefix . ' ');
        $width = self::getTerminalWidth() - $offset;

        if ($width < self::MIN_DESCRIPTION_WIDTH) {
            $offset = strlen(self::INDENT . self::NEXT_LINE_INDENT);
            $width = self::getTerminalWidth() - $offset;

            $io->writeLine(self::INDENT . $prefix);
            $io->write(str_repeat(' ', $offset));
        } else {
            $io->write(self::INDENT . $prefix . ' ');
        }

        $io->writeLine(
            self::wrap(
                text: implode(' ', $parts),
                width: $width,
                indent: str_repeat(' ', $offset),
            )
        );
    }

    /**
     * Wraps a text, prefixing each continuation line with an indent.
     */
    private static function wrap(string $text, int $width, string $indent): string
    {
        return str_replace(
            search: "\n",
            replace: "\n" . $indent,
            subject: wordwrap($text, max($width, 1)),
        );
    }

    private static function getTerminalWidth(): int
    {
        $columns = getenv('COLUMNS');

        if ($columns !== false && ctype_digit($columns) && (int) $columns > 0) {
            return (int) $columns;
        }

        if (
            PHP_OS_FAMILY !== 'Windows' &&
            function_exists('shell_exec') &&
            stream_isatty(STDOUT)
        ) {
            // Output format: '<rows> <columns>'.
            $size = shell_exec('stty size 2>/dev/null');

            if (is_string($size) && preg_match('/^\d+ (\d+)$/', trim($size), $matches)) {
                $width = (int) $matches[1];

                if ($width > 0) {
                    return $width;
                }
            }
        }

        return self::DEFAULT_TERMINAL_WIDTH;
    }

    /**
     * @param array<string, string> $rows
     */
    private static function getWidth(array $rows): int
    {
        return max([
            0,
            ...array_map(fn ($it) => strlen((string) $it), array_keys($rows)),
        ]);
    }

    private static function toCliName(string $name): string
    {
        return Util::camelCaseToHyphen($name);
    }
}
