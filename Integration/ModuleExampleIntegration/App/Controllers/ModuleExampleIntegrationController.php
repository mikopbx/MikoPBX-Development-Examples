<?php

declare(strict_types=1);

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

namespace Modules\ModuleExampleIntegration\App\Controllers;

use MikoPBX\AdminCabinet\Controllers\BaseController;
use MikoPBX\AdminCabinet\Providers\AssetProvider;
use Modules\ModuleExampleIntegration\App\Forms\ModuleExampleIntegrationForm;
use Modules\ModuleExampleIntegration\Lib\WebhookSender;
use Modules\ModuleExampleIntegration\Models\ModuleExampleIntegration;

class ModuleExampleIntegrationController extends BaseController
{
    private string $moduleUniqueID = 'ModuleExampleIntegration';

    public function initialize(): void
    {
        $this->view->logoImagePath = $this->url->get() . 'assets/img/cache/' . $this->moduleUniqueID . '/logo.svg';
        $this->view->submitMode = null;
        parent::initialize();
    }

    /**
     * Settings page with the "Send a test event" button.
     */
    public function indexAction(): void
    {
        $footerCollectionJS = $this->assets->collection(AssetProvider::FOOTER_JS);
        $footerCollectionJS
            ->addJs('js/pbx/main/form.js', true)
            ->addJs('js/cache/' . $this->moduleUniqueID . '/module-example-integration-index.js', true);

        $settings = ModuleExampleIntegration::findFirst() ?? new ModuleExampleIntegration();
        $this->view->form = new ModuleExampleIntegrationForm($settings);
        $this->view->pick('Modules/' . $this->moduleUniqueID . '/ModuleExampleIntegration/index');
    }

    /**
     * Saves the form. The URL and sink path are validated on the server with
     * the same rules WebhookSender applies at delivery time — the browser-side
     * check is only a convenience.
     */
    public function saveAction(): void
    {
        if (!$this->request->isPost()) {
            return;
        }
        $data = $this->request->getPost();

        $record = ModuleExampleIntegration::findFirst() ?? new ModuleExampleIntegration();
        // Depending on how the form is serialized a checked box arrives as 'on',
        // 'true' or '1'; an unchecked one is absent or 'false'.
        $enabled = (string)($data['webhook_enabled'] ?? '');
        $record->webhook_enabled = in_array($enabled, ['on', 'true', '1'], true) ? '1' : '0';
        $record->webhook_url     = trim((string)($data['webhook_url'] ?? ''));
        $record->webhook_token   = trim((string)($data['webhook_token'] ?? ''));
        $record->sink_path       = trim((string)($data['sink_path'] ?? ''));

        $errors = [];
        if ($record->webhook_url !== '') {
            $errors[] = WebhookSender::validateUrl($record->webhook_url);
        }
        if ($record->sink_path !== '') {
            $errors[] = WebhookSender::validateSinkPath($record->sink_path);
        }
        $errors = array_filter($errors);
        if ($errors !== []) {
            $this->flash->error(implode('<br>', array_map('htmlspecialchars', $errors)));
            $this->view->success = false;
            return;
        }

        $this->saveEntity($record);
    }
}
