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

// Generated.

import type {Ace} from 'ace-builds';

type AceLib = typeof import('ace-builds');

type ModeClass = new () => Ace.SyntaxMode;

type HighlightRule = {
    token?: string;
    regex?: RegExp;
    next?: string;
    defaultToken?: string;
};

/**
 * Ace internals not covered by the Ace typings.
 */
interface BaseHighlightRules {
    $rules: Record<string, HighlightRule[]>;
    normalizeRules(): void;
}

interface BaseFoldMode {
    foldingStartMarker: RegExp;
    foldingStopMarker: RegExp;

    getFoldWidgetRange(session: Ace.EditSession, foldStyle: string, row: number): Ace.Range | null | undefined;
    openingBracketBlock(session: Ace.EditSession, bracket: string, row: number, column: number): Ace.Range | undefined;
    closingBracketBlock(session: Ace.EditSession, bracket: string, row: number, column: number): Ace.Range | undefined;
}

interface BaseMode extends Ace.SyntaxMode {
    HighlightRules: new () => BaseHighlightRules;
    foldingRules: BaseFoldMode;
    $behaviour: unknown;
    $defaultBehaviour: unknown;
    $id: string;
    lineCommentStart: string;
    blockComment: {start: string, end: string};

    $getIndent(line: string): string;
}

interface EditSession extends Ace.EditSession {
    findMatchingBracket(position: Ace.Point): Ace.Point | null;
}

let modeClass: ModeClass | null = null;

/**
 * Get an Ace mode class for the formula script.
 *
 * @internal
 * @param ace An Ace lib.
 */
export function getFormulaAceMode(ace: AceLib): ModeClass {
    if (modeClass) {
        return modeClass;
    }

    const TextMode = ace.require('ace/mode/text').Mode as new () => BaseMode;

    const TextHighlightRules = ace.require('ace/mode/text_highlight_rules')
        .TextHighlightRules as new () => BaseHighlightRules;

    const FoldMode = ace.require('ace/mode/folding/fold_mode').FoldMode as new () => BaseFoldMode;

    const createStringState = (quote: string, escapeRegex: RegExp): HighlightRule[] => [
        {
            token: 'constant.language.escape',
            regex: escapeRegex,
        },
        {
            token: 'string.end',
            regex: new RegExp(quote),
            next: 'start',
        },
        {
            defaultToken: 'string',
        },
    ];

    class FormulaHighlightRules extends TextHighlightRules {

        constructor() {
            super();

            this.$rules = {
                start: [
                    {
                        token: 'comment',
                        regex: /\/\/.*$/,
                    },
                    {
                        token: 'comment.start',
                        regex: /\/\*/,
                        next: 'comment',
                    },
                    {
                        token: 'string.start',
                        regex: /"/,
                        next: 'qqstring',
                    },
                    {
                        token: 'string.start',
                        regex: /'/,
                        next: 'qstring',
                    },
                    {
                        token: 'constant.numeric',
                        regex: /(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?\b/,
                    },
                    {
                        token: 'constant.language',
                        regex: /\b(?:true|false|null)\b/,
                    },
                    {
                        token: 'keyword.control',
                        regex: /\b(?:if|else|while|break|continue)\b/,
                    },
                    {
                        token: 'variable',
                        regex: /\$[a-zA-Z0-9_$]+/,
                    },
                    {
                        token: 'support.function',
                        regex: /[a-zA-Z_][a-zA-Z0-9_]*(?:\\[a-zA-Z0-9_]+)*(?=\s*\()/,
                    },
                    {
                        token: 'identifier',
                        regex: /[a-zA-Z_][a-zA-Z0-9_]*(?:\.[a-zA-Z0-9_]+)*/,
                    },
                    {
                        token: 'keyword.operator',
                        regex: /\?\?|\|\||&&|==|!=|>=|<=|\+\+|--|[=<>!+\-*/%]/,
                    },
                    {
                        token: 'paren.lparen',
                        regex: /[(\[{]/,
                    },
                    {
                        token: 'paren.rparen',
                        regex: /[)\]}]/,
                    },
                    {
                        token: 'punctuation.operator',
                        regex: /[;,]/,
                    },
                    {
                        token: 'text',
                        regex: /\s+/,
                    },
                ],
                comment: [
                    {
                        token: 'comment.end',
                        regex: /\*\//,
                        next: 'start',
                    },
                    {
                        defaultToken: 'comment',
                    },
                ],
                qqstring: createStringState('"', /\\[\\"ntr]/),
                qstring: createStringState("'", /\\[\\"'ntr]/),
            };

            this.normalizeRules();
        }
    }

    class FormulaFoldMode extends FoldMode {

        foldingStartMarker = /([{[(])[^}\])]*$|^\s*(\/\*)/
        foldingStopMarker = /^[^[{(]*([}\])])|^[\s*]*(\*\/)/

        getFoldWidgetRange(session: Ace.EditSession, foldStyle: string, row: number): Ace.Range | null | undefined {
            const line = session.getLine(row);

            const startMatch = line.match(this.foldingStartMarker);

            if (startMatch) {
                const index = startMatch.index ?? 0;

                if (startMatch[1]) {
                    return this.openingBracketBlock(session, startMatch[1], row, index);
                }

                return session.getCommentFoldRange(row, index + startMatch[0].length, 1);
            }

            if (foldStyle !== 'markbeginend') {
                return null;
            }

            const stopMatch = line.match(this.foldingStopMarker);

            if (stopMatch) {
                const index = stopMatch.index ?? 0;

                if (stopMatch[1]) {
                    return this.closingBracketBlock(session, stopMatch[1], row, index);
                }

                return session.getCommentFoldRange(row, index + stopMatch[0].length, -1);
            }

            return null;
        }
    }

    class FormulaMode extends TextMode {

        HighlightRules = FormulaHighlightRules
        foldingRules = new FormulaFoldMode()
        $behaviour = this.$defaultBehaviour
        $id = 'ace/mode/espo_formula'
        lineCommentStart = '//'
        blockComment = {start: '/*', end: '*/'}

        getNextLineIndent(state: string, line: string, tab: string): string {
            const indent = this.$getIndent(line);

            if (state === 'start' && /[{[(]\s*$/.test(line)) {
                return indent + tab;
            }

            return indent;
        }

        checkOutdent(_state: string, line: string, input: string): boolean {
            return /^\s+$/.test(line) && /^\s*[}\])]/.test(input);
        }

        autoOutdent(_state: string, doc: Ace.Document, row: number) {
            // Ace actually passes a session.
            const session = doc as unknown as EditSession;

            const line = session.getLine(row);
            const match = line.match(/^(\s*[}\])])/);

            if (!match) {
                return;
            }

            const column = match[1].length;
            const openPosition = session.findMatchingBracket({row: row, column: column});

            if (!openPosition || openPosition.row === row) {
                return;
            }

            const indent = this.$getIndent(session.getLine(openPosition.row));

            session.replace(new ace.Range(row, 0, row, column - 1), indent);
        }
    }

    modeClass = FormulaMode;

    return modeClass;
}
