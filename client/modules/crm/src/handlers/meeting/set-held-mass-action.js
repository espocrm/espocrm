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

import ActionHandler from 'action-handler';
import Ui from 'ui';
import {inject} from 'di';
import AclManager from 'acl-manager';

// noinspection JSUnusedGlobalSymbols
export default class SetHeldMassActionHandler extends ActionHandler {

    /**
     * @private
     * @type {AclManager}
     */
    @inject(AclManager)
    acl

    // noinspection JSUnusedGlobalSymbols
    initSetHeld() {
        this.controlAvailability('setHeld');
    }

    // noinspection JSUnusedGlobalSymbols
    initSetNotHeld() {
        this.controlAvailability('setNotHeld');
    }

    // noinspection JSUnusedGlobalSymbols
    async actionSetHeld() {
        await this.process('setHeld');
    }

    // noinspection JSUnusedGlobalSymbols
    async actionSetNotHeld() {
        await this.process('setNotHeld');
    }

    /**
     * @private
     * @param {'setHeld'|'setNotHeld'} action
     */
    controlAvailability(action) {
        const view = this.getListView();

        if (!this.acl.checkField(view.entityType, 'status', 'edit')) {
            view.removeMassAction(action);
        }
    }

    /**
     * @private
     * @param {'setHeld'|'setNotHeld'} action
     */
    async process(action) {
        const view = this.getListView();

        const ids = view.getCheckedIds();

        Ui.notify(view.translate('saving', 'messages'));

        /** @type {{count: number}} */
        const result = await Espo.Ajax.postRequest('MassAction', {
            entityType: view.entityType,
            action: action,
            params: view.getMassActionSelectionPostData(),
        });

        const count = result.count;

        await view.collection.fetch();

        if (count) {
            const msgKey = count === 1 ? 'massUpdateResultSingle' : 'massUpdateResult';

            Ui.success(view.translate(msgKey, 'messages').replace('{count}', count.toString()));
        } else {
            Ui.warning(view.translate('noRecordsUpdated', 'messages'));
        }

        ids.forEach(id => {
            if (view.collection.get(id)) {
                view.checkRecord(id);
            }
        });
    }

    /**
     * @private
     * @return {import('views/record/list').default}
     */
    getListView() {
        return /** @type {import('views/record/list').default} */ this.view;
    }
}
