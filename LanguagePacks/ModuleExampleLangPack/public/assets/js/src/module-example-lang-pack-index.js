/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2025 Alexey Portnov and Nikolay Beketov
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */

/* global globalRootUrl, globalTranslate, Form */

/**
 * ModuleExampleLangPack page script.
 *
 * Strings in JavaScript come from globalTranslate: the Core renders the merged
 * translation array of the current interface language into
 * js/cache/localization-<lang>-<hash>.min.js and wraps it in a Proxy. A key
 * that is not defined anywhere comes back as the key itself, not undefined.
 */
const ModuleExampleLangPackIndex = {
    $formObj: $('#module-example-lang-pack-form'),

    /**
     * The prompt is read from globalTranslate when the page loads, so it is
     * already in the interface language.
     */
    validateRules: {
        display_name: {
            identifier: 'display_name',
            rules: [
                {
                    type: 'empty',
                    prompt: globalTranslate.module_example_lang_pack_ValidateDisplayNameEmpty,
                },
            ],
        },
    },

    initialize() {
        // The same missing key as in the Volt panel, resolved on the JS side.
        $('#missing-key-js').text(globalTranslate.module_example_lang_pack_ThisKeyIsMissingOnPurpose);

        Form.$formObj = ModuleExampleLangPackIndex.$formObj;
        Form.url = `${globalRootUrl}module-example-lang-pack/module-example-lang-pack/save`;
        Form.validateRules = ModuleExampleLangPackIndex.validateRules;
        Form.cbBeforeSendForm = ModuleExampleLangPackIndex.cbBeforeSendForm;
        Form.cbAfterSendForm = ModuleExampleLangPackIndex.cbAfterSendForm;
        // Keep Save clickable on an untouched form, so the empty-field
        // message can be seen right after the page opens.
        Form.enableDirrity = false;
        Form.initialize();
    },

    cbBeforeSendForm(settings) {
        const result = settings;
        result.data = ModuleExampleLangPackIndex.$formObj.form('get values');
        return result;
    },

    cbAfterSendForm() {
    },
};

$(document).ready(() => {
    ModuleExampleLangPackIndex.initialize();
});
