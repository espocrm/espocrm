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
import DetailView from 'views/detail';
import DetailRecordView from 'views/record/detail';
import Ui from 'ui';

// noinspection JSUnusedGlobalSymbols
export default class MassEmailMenuHandler extends ActionHandler {

    // noinspection JSUnusedGlobalSymbols
    async pause() {
        await this.setStatus('Paused');

        if (this.getView().model.attributes.status !== 'Paused') {
            Ui.notify();

            return;
        }

        this.showSuccess('Paused');
    }

    // noinspection JSUnusedGlobalSymbols
    async resume() {
        await this.setStatus('In Process');

        this.showSuccess('Resumed');
    }

    // noinspection JSUnusedGlobalSymbols
    pauseAvailable(): boolean {
        return this.isAvailable('In Process');
    }

    // noinspection JSUnusedGlobalSymbols
    resumeAvailable(): boolean {
        return this.isAvailable('Paused');
    }

    private async setStatus(status: string) {
        const model = this.getView().model;

        Ui.notifyWait();

        await model.save({status: status}, {patch: true});
    }

    private showSuccess(label: string) {
        Ui.success(this.view.translate(label, 'labels', 'MassEmail'));
    }

    private isAvailable(status: string): boolean {
        const recordView = this.view.getView('record');

        if (recordView instanceof DetailRecordView && recordView.isEditMode()) {
            return false;
        }

        return this.getView().model.attributes.status === status;
    }

    private getView(): DetailView {
        return this.view as DetailView;
    }
}
