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
 * Secret page of ModuleExampleAcl: saves the ModuleUsersUI access group id.
 *
 * Nothing in this file is a security measure. If a limited role posts to
 * secret-page/save by hand, SecurityPlugin rejects the request before the
 * controller runs — the ACL protects the action, not this script.
 */
const ModuleExampleAclSecretPage = {

    /**
     * jQuery cached form element.
     */
    $formObj: $('#module-example-acl-form'),

    /**
     * Validation: empty (nobody gets the public page) or a positive integer.
     */
    validateRules: {
        limitedGroupId: {
            identifier: 'limited_group_id',
            optional: true,
            rules: [
                {
                    type: 'integer[1..9999999999]',
                    prompt: globalTranslate.module_example_acl_ValidateGroupId,
                },
            ],
        },
    },

    /**
     * Initializes form validation and AJAX submission.
     */
    initialize() {
        Form.$formObj = ModuleExampleAclSecretPage.$formObj;
        Form.url = `${globalRootUrl}module-example-acl/secret-page/save`;
        Form.validateRules = ModuleExampleAclSecretPage.validateRules;
        Form.cbBeforeSendForm = ModuleExampleAclSecretPage.cbBeforeSendForm;
        Form.cbAfterSendForm = ModuleExampleAclSecretPage.cbAfterSendForm;
        Form.initialize();
    },

    /**
     * Collects form values before the AJAX request.
     *
     * @param {object} settings Ajax request settings.
     * @returns {object} Settings with form data.
     */
    cbBeforeSendForm(settings) {
        const result = settings;
        result.data = ModuleExampleAclSecretPage.$formObj.form('get values');
        return result;
    },

    /**
     * Nothing to refresh: the server drops the ACL cache on its own.
     */
    cbAfterSendForm() {
    },
};

$(document).ready(() => {
    ModuleExampleAclSecretPage.initialize();
});
