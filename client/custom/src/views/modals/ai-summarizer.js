define('custom:views/modals/ai-summarizer', ['views/modal'], function (Dep) {

    const MAX_TEXT_LENGTH = 20000;

    return Dep.extend({

        className: 'dialog dialog-record',

        backdrop: true,

        fitHeight: true,

        templateContent: `
            <div class="ai-summarizer-modal">
                <div class="alert alert-danger hidden" data-role="error-banner" role="alert"></div>

                <div class="form-group">
                    <div class="clearfix margin-bottom-sm">
                        <label class="control-label pull-left" for="ai-summarizer-input">
                            Conversation Text
                        </label>
                        <span class="pull-right text-muted small" data-role="char-counter">0 / 20,000</span>
                    </div>
                    <textarea
                        id="ai-summarizer-input"
                        class="form-control"
                        rows="7"
                        placeholder="Paste or review customer emails, call notes, meeting transcripts, or case updates..."
                        data-role="conversation-input"
                    >{{initialText}}</textarea>
                    <div class="margin-top-sm clearfix">
                        {{#if hasStream}}
                        <button
                            type="button"
                            class="btn btn-default btn-sm"
                            data-action="loadStream"
                        >
                            <span class="fas fa-comments"></span> Load Recent Stream Notes
                        </button>
                        {{/if}}
                        <button
                            type="button"
                            class="btn btn-default btn-sm"
                            data-action="clearInput"
                        >
                            Clear
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary btn-sm pull-right"
                            data-action="generateSummary"
                        >
                            <span class="fas fa-wand-magic-sparkles"></span> Generate Summary
                        </button>
                    </div>
                </div>

                <div class="well text-center hidden" data-role="loading-box">
                    <span class="fas fa-spinner fa-spin fa-lg"></span>
                    <span class="margin-left-sm">Analyzing conversation with Groq AI...</span>
                </div>

                <div class="hidden" data-role="summary-container">
                    <div class="clearfix margin-bottom-sm">
                        <span class="label label-info" data-role="model-badge"></span>
                        <button
                            type="button"
                            class="btn btn-default btn-sm pull-right"
                            data-action="copySummary"
                        >
                            <span class="far fa-copy"></span> Copy Summary
                        </button>
                    </div>
                    <div data-role="summary-sections"></div>
                </div>
            </div>
        `,

        events: {
            'click [data-action="generateSummary"]': function () {
                this.actionGenerateSummary();
            },
            'click [data-action="copySummary"]': function () {
                this.actionCopySummary();
            },
            'click [data-action="clearInput"]': function () {
                this.actionClearInput();
            },
            'click [data-action="loadStream"]': function () {
                this.actionLoadStream();
            },
            'input [data-role="conversation-input"]': function () {
                this.updateCharCounter();
            },
        },

        setup: function () {
            this.scope = this.options.scope || (this.model ? this.model.entityType : null);
            this.isLoading = false;
            this.lastResult = null;

            const recordName = this.model ? (this.model.get('name') || this.model.get('subject') || '') : '';
            this.headerText = recordName
                ? 'AI Conversation Summarizer — ' + recordName
                : 'AI Conversation Summarizer';

            this.buttonList = [
                {
                    name: 'generateSummary',
                    text: 'Generate Summary',
                    style: 'primary',
                    onClick: () => this.actionGenerateSummary(),
                },
                {
                    name: 'cancel',
                    label: 'Close',
                },
            ];
        },

        data: function () {
            const hasStream = Boolean(
                this.scope &&
                this.model &&
                this.model.id &&
                this.getMetadata().get(['scopes', this.scope, 'stream'])
            );

            return {
                initialText: this.buildInitialConversationText(),
                hasStream: hasStream,
            };
        },

        afterRender: function () {
            this.updateCharCounter();
        },

        buildInitialConversationText: function () {
            if (!this.model) {
                return '';
            }

            const lines = [];
            const title = this.model.get('name') || this.model.get('subject');
            const status = this.model.get('status');
            const fromString = this.model.get('fromString') || this.model.get('from');
            const to = this.model.get('to');
            const dateSent = this.model.get('dateSent') || this.model.get('dateStart');

            if (title) {
                lines.push('Subject: ' + title);
            }
            if (status) {
                lines.push('Status: ' + status);
            }
            if (fromString) {
                lines.push('From: ' + fromString);
            }
            if (Array.isArray(to) && to.length) {
                lines.push('To: ' + to.join(', '));
            }
            if (dateSent) {
                lines.push('Date: ' + dateSent);
            }

            let bodyText = this.model.get('bodyPlain') || this.model.get('description') || '';

            if (!bodyText && this.model.get('body')) {
                bodyText = this.stripHtml(this.model.get('body'));
            }

            if (bodyText && bodyText.trim() !== '') {
                if (lines.length) {
                    lines.push('');
                }
                lines.push(bodyText.trim());
            }

            return lines.join('\n');
        },

        stripHtml: function (html) {
            const container = document.createElement('div');
            container.innerHTML = String(html || '');

            return (container.textContent || container.innerText || '').trim();
        },

        updateCharCounter: function () {
            const $input = this.$el.find('[data-role="conversation-input"]');
            const $counter = this.$el.find('[data-role="char-counter"]');
            const length = ($input.val() || '').length;

            $counter.text(length.toLocaleString() + ' / ' + MAX_TEXT_LENGTH.toLocaleString());

            if (length > MAX_TEXT_LENGTH) {
                $counter.removeClass('text-muted').addClass('text-danger');
            } else {
                $counter.removeClass('text-danger').addClass('text-muted');
            }
        },

        setLoadingState: function (loading) {
            this.isLoading = loading;

            const $generateBtn = this.$el.find('[data-action="generateSummary"]');
            const $loadStreamBtn = this.$el.find('[data-action="loadStream"]');
            const $loadingBox = this.$el.find('[data-role="loading-box"]');

            $generateBtn.prop('disabled', loading);
            $loadStreamBtn.prop('disabled', loading);

            if (loading) {
                this.disableButton('generateSummary');
                $loadingBox.removeClass('hidden');
            } else {
                this.enableButton('generateSummary');
                $loadingBox.addClass('hidden');
            }
        },

        showError: function (message) {
            const $banner = this.$el.find('[data-role="error-banner"]');
            $banner.text(message || 'An unexpected error occurred.');
            $banner.removeClass('hidden');
        },

        clearError: function () {
            const $banner = this.$el.find('[data-role="error-banner"]');
            $banner.addClass('hidden').text('');
        },

        actionClearInput: function () {
            if (this.isLoading) {
                return;
            }

            this.clearError();
            this.$el.find('[data-role="conversation-input"]').val('');
            this.$el.find('[data-role="summary-container"]').addClass('hidden');
            this.$el.find('[data-role="summary-sections"]').empty();
            this.lastResult = null;
            this.updateCharCounter();
        },

        actionLoadStream: function () {
            if (this.isLoading || !this.scope || !this.model || !this.model.id) {
                return;
            }

            this.clearError();

            const $btn = this.$el.find('[data-action="loadStream"]');
            $btn.prop('disabled', true);

            Espo.Ajax.getRequest(this.scope + '/' + this.model.id + '/stream', {
                maxSize: 10,
            }, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(response => {
                    const notes = (response && Array.isArray(response.list)) ? response.list : [];
                    const postLines = [];

                    notes.forEach(item => {
                        if (item && item.post && String(item.post).trim() !== '') {
                            const author = item.createdByName || 'User';
                            const timestamp = item.createdAt || '';
                            postLines.push('[' + timestamp + '] ' + author + ': ' + String(item.post).trim());
                        }
                    });

                    if (!postLines.length) {
                        Espo.Ui.notify('No stream notes found on this record.', 'info', 3000);

                        return;
                    }

                    const $input = this.$el.find('[data-role="conversation-input"]');
                    const current = ($input.val() || '').trim();
                    const notesBlock = '--- Stream Notes ---\n' + postLines.reverse().join('\n');
                    $input.val(current ? current + '\n\n' + notesBlock : notesBlock);
                    this.updateCharCounter();
                    Espo.Ui.success('Loaded ' + postLines.length + ' stream note(s).');
                })
                .catch(xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                    this.showError('Unable to load stream notes for this record.');
                })
                .finally(() => {
                    $btn.prop('disabled', false);
                });
        },

        actionGenerateSummary: function () {
            if (this.isLoading) {
                return;
            }

            this.clearError();

            const rawText = this.$el.find('[data-role="conversation-input"]').val() || '';
            const trimmed = rawText.trim();

            if (!trimmed) {
                this.showError('Please enter or paste conversation text before generating a summary.');

                return;
            }

            if (trimmed.length > MAX_TEXT_LENGTH) {
                this.showError(
                    'Conversation text exceeds the ' + MAX_TEXT_LENGTH.toLocaleString() + ' character limit.'
                );

                return;
            }

            const payload = {
                conversationText: trimmed,
            };

            if (this.scope && this.model && this.model.id) {
                payload.entityType = this.scope;
                payload.entityId = this.model.id;
            }

            this.setLoadingState(true);

            Espo.Ajax.postRequest('AiSummarizer/summarize', payload, {
                error: xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }
                },
            })
                .then(response => {
                    this.lastResult = response;
                    this.renderSummaryResult(response);
                    Espo.Ui.success('AI summary generated.');
                })
                .catch(xhr => {
                    if (xhr && typeof xhr === 'object') {
                        xhr.errorIsHandled = true;
                    }

                    this.showError(this.extractErrorMessage(xhr));
                })
                .finally(() => {
                    this.setLoadingState(false);
                });
        },

        extractErrorMessage: function (xhr) {
            if (!xhr) {
                return 'Failed to reach the AI summarization service.';
            }

            if (xhr.responseText) {
                try {
                    const parsed = JSON.parse(xhr.responseText);

                    if (parsed && parsed.error && parsed.error.message) {
                        return parsed.error.message;
                    }
                } catch (e) {
                    // Fall through to X-Status-Reason or status mapping.
                }
            }

            if (typeof xhr.getResponseHeader === 'function') {
                const reason = xhr.getResponseHeader('X-Status-Reason');

                if (reason) {
                    return reason;
                }
            }

            if (xhr.status === 401) {
                return 'Your session has expired. Please log in again.';
            }
            if (xhr.status === 403) {
                return 'You do not have permission to summarize this record.';
            }
            if (xhr.status === 429) {
                return 'Groq AI rate limit exceeded. Please wait and try again.';
            }
            if (xhr.status === 504) {
                return 'AI summarization request timed out. Please try again.';
            }

            return 'Unable to generate summary (HTTP ' + (xhr.status || 'Error') + ').';
        },

        renderSummaryResult: function (response) {
            const summary = (response && response.summary) || {};
            const esc = value => this.getHelper().escapeString(String(value || ''));

            const renderList = (items, emptyMessage) => {
                if (!Array.isArray(items) || !items.length) {
                    return '<p class="text-muted small margin-bottom-none">' + esc(emptyMessage) + '</p>';
                }

                const listItems = items
                    .map(item => '<li class="list-group-item">' + esc(item) + '</li>')
                    .join('');

                return '<ul class="list-group margin-bottom-none">' + listItems + '</ul>';
            };

            const renderSection = (title, bodyHtml) => {
                return (
                    '<div class="panel panel-default margin-bottom-sm">' +
                        '<div class="panel-heading"><h4 class="panel-title">' + esc(title) + '</h4></div>' +
                        '<div class="panel-body">' + bodyHtml + '</div>' +
                    '</div>'
                );
            };

            const sectionsHtml = [
                renderSection(
                    'Conversation Summary',
                    '<p class="margin-bottom-none">' + esc(summary.conversationSummary || 'Not available.') + '</p>'
                ),
                renderSection(
                    'Key Discussion Points',
                    renderList(summary.keyDiscussionPoints, 'No key discussion points identified.')
                ),
                renderSection(
                    'Customer Requirements',
                    renderList(summary.customerRequirements, 'No explicit customer requirements mentioned.')
                ),
                renderSection(
                    'Customer Pain Points',
                    renderList(summary.customerPainPoints, 'No customer pain points mentioned.')
                ),
                renderSection(
                    'Decisions Made',
                    renderList(summary.decisionsMade, 'No decisions recorded.')
                ),
                renderSection(
                    'Pending Issues',
                    renderList(summary.pendingIssues, 'No pending issues identified.')
                ),
                renderSection(
                    'Action Items',
                    renderList(summary.actionItems, 'No action items identified.')
                ),
                renderSection(
                    'Suggested Follow-up',
                    '<p class="margin-bottom-none">' + esc(summary.suggestedFollowUp || 'No follow-up suggested.') + '</p>'
                ),
            ].join('');

            const modelLabel = response && response.model ? 'Model: ' + response.model : 'Groq AI';
            this.$el.find('[data-role="model-badge"]').text(modelLabel);
            this.$el.find('[data-role="summary-sections"]').html(sectionsHtml);
            this.$el.find('[data-role="summary-container"]').removeClass('hidden');
        },

        actionCopySummary: function () {
            if (!this.lastResult || !this.lastResult.summary) {
                return;
            }

            const s = this.lastResult.summary;
            const formatList = (title, items) => {
                const header = '## ' + title + '\n';

                if (!Array.isArray(items) || !items.length) {
                    return header + '- None mentioned\n';
                }

                return header + items.map(item => '- ' + item).join('\n') + '\n';
            };

            const formatted = [
                '## Conversation Summary\n' + (s.conversationSummary || '') + '\n',
                formatList('Key Discussion Points', s.keyDiscussionPoints),
                formatList('Customer Requirements', s.customerRequirements),
                formatList('Customer Pain Points', s.customerPainPoints),
                formatList('Decisions Made', s.decisionsMade),
                formatList('Pending Issues', s.pendingIssues),
                formatList('Action Items', s.actionItems),
                '## Suggested Follow-up\n' + (s.suggestedFollowUp || '') + '\n',
            ].join('\n');

            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                navigator.clipboard.writeText(formatted)
                    .then(() => {
                        Espo.Ui.success('Summary copied to clipboard.');
                    })
                    .catch(() => {
                        this.fallbackCopyText(formatted);
                    });

                return;
            }

            this.fallbackCopyText(formatted);
        },

        fallbackCopyText: function (text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                document.execCommand('copy');
                Espo.Ui.success('Summary copied to clipboard.');
            } catch (e) {
                Espo.Ui.error('Could not copy summary to clipboard.');
            } finally {
                document.body.removeChild(textarea);
            }
        },
    });
});
