define('custom:handlers/ai-summarizer', ['action-handler'], function (Dep) {

    const SUPPORTED_SCOPES = [
        'Case',
        'Account',
        'Contact',
        'Lead',
        'Opportunity',
        'Call',
        'Meeting',
        'Email',
        'Task',
    ];

    return Dep.extend({

        isAvailable: function () {
            if (!this.view || !this.view.model || this.view.model.isNew()) {
                return false;
            }

            if (this.view.getUser().isPortal()) {
                return false;
            }

            const scope = this.view.entityType || this.view.scope || this.view.model.entityType;

            if (!SUPPORTED_SCOPES.includes(scope)) {
                return false;
            }

            return this.view.getAcl().check(this.view.model, 'read');
        },

        summarize: function () {
            const scope = this.view.entityType || this.view.scope || this.view.model.entityType;

            this.view.createView('dialog', 'custom:views/modals/ai-summarizer', {
                model: this.view.model,
                scope: scope,
            }, function (view) {
                view.render();
            });
        },
    });
});
