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

const fs = require('fs');

function rmDir(path) {
    if (!fs.existsSync(path)) {
        return;
    }


    if (fs.rm) {
        fs.rmSync(path, {recursive: true});

        return;
    }


    fs.rmdirSync(path, {recursive: true});
}

function rmFile(path) {
    if (!fs.existsSync(path)) {
        return;
    }


    fs.unlinkSync(path);
}

function replaceInFile(path, search, replacement) {
    if (!fs.existsSync(path)) {
        return;
    }

    const contents = fs.readFileSync(path, 'utf-8');

    fs.writeFileSync(path, contents.replace(search, replacement));
}


// Can't be ignored by IntelliJ IDE, resort to removing.
rmDir('./node_modules/vis/examples');
rmDir('./node_modules/vis/lib');
rmDir('./node_modules/vis/docs');

rmFile('./node_modules/vis/gulpfile.js');
rmFile('./node_modules/vis/index.js');
rmFile('./node_modules/vis/index-graph3d.js');
rmFile('./node_modules/vis/index-network.js');
rmFile('./node_modules/vis/index-timeline-graph2d.js');

// The global `hbs` namespace prevents IntelliJ IDE from auto-importing `hbs` from `util/template`.
replaceInFile('./node_modules/handlebars/types/index.d.ts', /\bhbs\b/g, 'HandlebarsTypes');
