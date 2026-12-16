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

const ModuleExampleIntegration = {
    $formObj: $('#module-example-integration-form'),
    $testButton: $('#send-test-event'),
    $testResult: $('#test-event-result'),

    /**
     * Module REST action. The global token manager adds the Bearer header
     * to every AJAX request of the admin interface.
     */
    testUrl: '/pbxcore/api/modules/ModuleExampleIntegration/testWebhook',

    /**
     * Browser-side checks only save a round trip; the controller repeats them.
     */
    validateRules: {
        webhookUrl: {
            identifier: 'webhook_url',
            optional: true,
            rules: [
                {
                    type: 'regExp[/^https?:\\/\\/[^\\s]+$/i]',
                    prompt: globalTranslate.module_integration_ValidateUrl,
                },
            ],
        },
        sinkPath: {
            identifier: 'sink_path',
            optional: true,
            rules: [
                {
                    type: 'regExp[/^\\/.*\\.jsonl$/]',
                    prompt: globalTranslate.module_integration_ValidateSinkPath,
                },
            ],
        },
    },

    initialize() {
        ModuleExampleIntegration.$formObj.find('.ui.checkbox').checkbox();
        ModuleExampleIntegration.$formObj.find('i[data-content]').popup();
        ModuleExampleIntegration.$testButton.on('click', ModuleExampleIntegration.sendTestEvent);
        ModuleExampleIntegration.initializeForm();
    },

    /**
     * Sends a synthetic event through the SAVED settings.
     */
    sendTestEvent(e) {
        e.preventDefault();
        const $button = ModuleExampleIntegration.$testButton;
        $button.addClass('loading disabled');
        $.api({
            url: ModuleExampleIntegration.testUrl,
            method: 'POST',
            on: 'now',
            onComplete() {
                $button.removeClass('loading disabled');
            },
            onSuccess(response) {
                ModuleExampleIntegration.showResult(response, true);
            },
            onFailure(response) {
                ModuleExampleIntegration.showResult(response, false);
            },
            onError() {
                ModuleExampleIntegration.showResult({ messages: [globalTranslate.module_integration_TestRequestFailed] }, false);
            },
        });
    },

    /**
     * Shows the result of each delivery leg. text() — never html(): the
     * strings come from the server and may contain a user-entered path.
     */
    showResult(response, success) {
        const lines = [];
        if (response && response.data) {
            lines.push(`${globalTranslate.module_integration_SinkLeg}: ${response.data.sink}`);
            lines.push(`${globalTranslate.module_integration_HttpLeg}: ${response.data.http}`);
        }
        if (response && Array.isArray(response.messages)) {
            lines.push(...response.messages);
        }
        ModuleExampleIntegration.$testResult
            .removeClass('hidden positive negative')
            .addClass(success && response.result === true ? 'positive' : 'negative')
            .text(lines.join(' | '));
    },

    initializeForm() {
        Form.$formObj = ModuleExampleIntegration.$formObj;
        Form.url = `${globalRootUrl}module-example-integration/module-example-integration/save`;
        Form.validateRules = ModuleExampleIntegration.validateRules;
        Form.cbBeforeSendForm = (settings) => {
            const result = settings;
            result.data = ModuleExampleIntegration.$formObj.form('get values');
            return result;
        };
        Form.cbAfterSendForm = () => {};
        Form.initialize();
    },
};

$(document).ready(() => {
    ModuleExampleIntegration.initialize();
});
