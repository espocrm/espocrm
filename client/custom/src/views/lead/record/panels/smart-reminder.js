define('custom:views/lead/record/panels/smart-reminder', ['views/record/panels/side'], function (Dep) {

    return Dep.extend({

        template: null,

        templateContent: `
            <div class="smart-reminder-panel">
                <div class="alert alert-danger hidden small" data-role="sr-error" role="alert"></div>

                <div class="margin-bottom-sm" data-role="sr-status-block">
                    <div class="text-muted small hidden" data-role="sr-status-loading">
                        <span class="fas fa-spinner fa-spin"></span>
                        <span>Loading reminder status...</span>
                    </div>

                    <div data-role="sr-status-content">
                        <div class="field-row margin-bottom-xs">
                            <span class="text-muted small">Lead: </span>
                            <strong data-role="sr-lead-name">{{leadName}}</strong>
                        </div>
                        <div class="field-row margin-bottom-xs">
                            <span class="text-muted small">Last Contacted: </span>
                            <span data-role="sr-last-contacted">Checking...</span>
                        </div>
                        <div class="field-row margin-bottom-xs">
                            <span class="text-muted small">Inactivity Duration: </span>
                            <span data-role="sr-inactivity">-</span>
                        </div>
                        <div class="field-row margin-bottom-sm">
                            <span class="text-muted small">Reminder Status: </span>
                            <span class="label label-default" data-role="sr-reminder-status">Pending</span>
                        </div>
                    </div>
                </div>

                <div class="margin-bottom-sm">
                    <button
                        type="button"
                        class="btn btn-primary btn-sm btn-block"
                        data-action="suggestFollowUpTiming"
                    >
                        <span class="fas fa-wand-magic-sparkles"></span>
                        <span>Suggest Follow-up Time</span>
                    </button>
                </div>

                <div class="well well-sm text-center hidden" data-role="sr-ai-loading">
                    <span class="fas fa-spinner fa-spin"></span>
                    <span class="small margin-left-xs">Analyzing lead history with Groq AI...</span>
                </div>

                <div class="panel panel-default margin-bottom-0 hidden" data-role="sr-ai-result">
                    <div class="panel-body">
                        <div class="margin-bottom-xs clearfix">
                            <span class="small text-muted">AI Confidence:</span>
                            <span class="label label-info pull-right" data-role="sr-ai-confidence"></span>
                        </div>
                        <div class="margin-bottom-xs">
                            <div class="small text-muted">Suggested Follow-up Time</div>
                            <strong data-role="sr-ai-time"></strong>
                        </div>
                        <div class="margin-bottom-xs">
                            <div class="small text-muted">Recommended Action</div>
                            <div data-role="sr-ai-action"></div>
                        </div>
                        <div class="margin-bottom-xs">
                            <div class="small text-muted">Explanation</div>
                            <div class="small" data-role="sr-ai-reason"></div>
                        </div>
                        <div class="small text-warning hidden" data-role="sr-ai-fallback-note">
                            <span class="fas fa-circle-info"></span>
                            <span>Fallback schedule used while Groq AI is unavailable.</span>
                        </div>
                    </div>
                </div>
            </div>
        `,

        buttonList: [],

        actionList: [],

        events: {
            'click [data-action="suggestFollowUpTiming"]': function () {
                this.actionSuggestFollowUpTiming();
            },
        },

        setupFields: function () {},

        setup: function () {
            Dep.prototype.setup.call(this);

            this.isSuggesting = false;
            this.statusData = null;
            this.aiResult = null;

            this.listenTo(this.model, 'sync', () => {
                this.loadReminderStatus();
            });
        },

        data: function () {
            const leadName = this.model
                ? (this.model.get('name') || this.model.get('accountName') || this.model.get('emailAddress') || 'Lead')
                : 'Lead';

            return {
                leadName: leadName,
            };
        },

        afterRender: function () {
            if (this.model && this.model.id) {
                this.loadReminderStatus();
            }
        },

        loadReminderStatus: function () {
            if (!this.model || !this.model.id) {
                return;
            }

            const $loading = this.$el.find('[data-role="sr-status-loading"]');
            $loading.removeClass('hidden');

            Espo.Ajax.getRequest('SmartReminder/status', {
                leadId: this.model.id,
            }, {
                error: xhr => {
                    xhr.errorIsHandled = true;
                    $loading.addClass('hidden');
                    const message = this.extractErrorMessage(xhr, 'Unable to load Smart Reminder status.');
                    this.showError(message);
                },
            }).then(response => {
                $loading.addClass('hidden');
                this.statusData = response;
                this.renderStatusData(response);
            });
        },

        renderStatusData: function (data) {
            if (!data) {
                return;
            }

            this.$el.find('[data-role="sr-lead-name"]').text(data.leadName || 'Lead');

            const lastContactedText = data.lastContactedAt
                ? this.formatDisplayDateTime(data.lastContactedAt)
                : 'Never contacted';
            this.$el.find('[data-role="sr-last-contacted"]').text(lastContactedText);

            const days = Number.isFinite(Number(data.inactiveDays)) ? Number(data.inactiveDays) : 0;
            const threshold = Number.isFinite(Number(data.thresholdDays)) ? Number(data.thresholdDays) : 3;
            this.$el.find('[data-role="sr-inactivity"]').text(
                days + ' day(s) (threshold: ' + threshold + 'd)'
            );

            const status = data.reminderStatus || 'Pending';
            const $badge = this.$el.find('[data-role="sr-reminder-status"]');
            $badge.text(status);
            $badge.removeClass('label-default label-warning label-success label-info label-danger');

            if (status === 'Reminded') {
                $badge.addClass('label-warning');
            } else if (status === 'Contacted') {
                $badge.addClass('label-success');
            } else if (status === 'Skipped') {
                $badge.addClass('label-info');
            } else {
                $badge.addClass('label-default');
            }
        },

        actionSuggestFollowUpTiming: function () {
            if (this.isSuggesting || !this.model || !this.model.id) {
                return;
            }

            this.clearError();
            this.setAiLoading(true);

            Espo.Ajax.postRequest('SmartReminder/suggestTiming', {
                leadId: this.model.id,
            }, {
                error: xhr => {
                    xhr.errorIsHandled = true;
                    this.setAiLoading(false);
                    const message = this.extractErrorMessage(
                        xhr,
                        'Failed to retrieve follow-up timing recommendation.'
                    );
                    this.showError(message);
                },
            }).then(response => {
                this.setAiLoading(false);
                this.aiResult = response;
                this.renderAiRecommendation(response);
            });
        },

        renderAiRecommendation: function (result) {
            if (!result) {
                return;
            }

            const $container = this.$el.find('[data-role="sr-ai-result"]');
            const $confidence = this.$el.find('[data-role="sr-ai-confidence"]');
            const confidence = String(result.confidence || 'low').toUpperCase();

            $confidence.text(confidence);
            $confidence.removeClass('label-info label-success label-warning label-default');

            if (confidence === 'HIGH') {
                $confidence.addClass('label-success');
            } else if (confidence === 'MEDIUM') {
                $confidence.addClass('label-info');
            } else {
                $confidence.addClass('label-warning');
            }

            const formattedTime = result.suggested_follow_up
                ? this.formatDisplayDateTime(result.suggested_follow_up) + ' (' + result.suggested_follow_up + ')'
                : 'N/A';

            this.$el.find('[data-role="sr-ai-time"]').text(formattedTime);
            this.$el.find('[data-role="sr-ai-action"]').text(result.recommended_action || '');
            this.$el.find('[data-role="sr-ai-reason"]').text(result.reason || '');

            const $fallbackNote = this.$el.find('[data-role="sr-ai-fallback-note"]');
            if (result.fallback) {
                $fallbackNote.removeClass('hidden');
            } else {
                $fallbackNote.addClass('hidden');
            }

            $container.removeClass('hidden');
        },

        setAiLoading: function (loading) {
            this.isSuggesting = loading;
            this.$el.find('[data-action="suggestFollowUpTiming"]').prop('disabled', loading);

            const $loadingBox = this.$el.find('[data-role="sr-ai-loading"]');
            if (loading) {
                $loadingBox.removeClass('hidden');
            } else {
                $loadingBox.addClass('hidden');
            }
        },

        showError: function (message) {
            const $banner = this.$el.find('[data-role="sr-error"]');
            $banner.text(message || 'An unexpected error occurred.');
            $banner.removeClass('hidden');
        },

        clearError: function () {
            this.$el.find('[data-role="sr-error"]').addClass('hidden').text('');
        },

        formatDisplayDateTime: function (isoString) {
            try {
                const parsed = new Date(isoString);
                if (Number.isNaN(parsed.getTime())) {
                    return String(isoString);
                }

                return parsed.toLocaleString();
            } catch (e) {
                return String(isoString);
            }
        },

        extractErrorMessage: function (xhr, fallback) {
            if (xhr && xhr.responseJSON) {
                if (xhr.responseJSON.error && xhr.responseJSON.error.message) {
                    return xhr.responseJSON.error.message;
                }
                if (xhr.responseJSON.message) {
                    return xhr.responseJSON.message;
                }
            }

            const statusReason = xhr && typeof xhr.getResponseHeader === 'function'
                ? xhr.getResponseHeader('X-Status-Reason')
                : null;

            return statusReason || fallback;
        },
    });
});
