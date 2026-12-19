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

/**
 * A sub-dropdown is a `.sub-dropdown` element containing a toggle and a `<template>` with
 * a `ul.dropdown-menu`. The menu is added to the DOM only when open.
 *
 * @internal
 */
export default class DropdownMenuHelper {

    constructor(
        private element: HTMLElement,
    ) {}

    /**
     * @param container A `.sub-dropdown` element.
     */
    toggleSubDropdown(container: HTMLElement) {
        const isOpen = container.classList.contains('open');

        this.closeSubDropdowns();

        if (isOpen) {
            return;
        }

        const template = container.querySelector<HTMLTemplateElement>(':scope > template');

        if (!template) {
            return;
        }

        container.append(template.content.cloneNode(true));
        container.classList.add('open');

        this.adjustSubDropdownPosition(container);
    }

    closeSubDropdowns() {
        this.element.querySelectorAll<HTMLElement>('.sub-dropdown.open').forEach(container => {
            container.classList.remove('open', 'sub-dropdown-below', 'sub-dropdown-up');
            container.querySelector(':scope > ul.dropdown-menu')?.remove();
        });
    }

    private adjustSubDropdownPosition(container: HTMLElement) {
        const menu = container.querySelector<HTMLElement>(':scope > ul.dropdown-menu');

        if (!menu) {
            return;
        }

        const isOutX = (rect: DOMRect) => rect.left < 0 || rect.right > window.innerWidth;
        const isOutY = (rect: DOMRect) => rect.bottom > window.innerHeight;

        if (isOutX(menu.getBoundingClientRect())) {
            container.classList.add('sub-dropdown-below');
        }

        if (isOutY(menu.getBoundingClientRect())) {
            container.classList.add('sub-dropdown-up');
        }
    }
}
