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

namespace Modules\ModuleExampleIntegration\Setup;

use MikoPBX\Core\System\Directories;
use MikoPBX\Modules\Setup\PbxExtensionSetupBase;
use Modules\ModuleExampleIntegration\Models\ModuleExampleIntegration;

/**
 * Installer: the base class creates the table from model annotations and
 * registers the module; this class adds a usable default.
 */
class PbxExtensionSetup extends PbxExtensionSetupBase
{
    /**
     * Seeds the settings row so a fresh install works with no external server:
     * events go to <logsDir>/ModuleExampleIntegration/webhook-sink.jsonl.
     *
     * installDB() also runs on every UPGRADE of the module. The row is created
     * only when there is none — never overwrite what the administrator saved.
     */
    public function installDB(): bool
    {
        $result = parent::installDB();
        if (!$result) {
            return false;
        }

        if (ModuleExampleIntegration::findFirst() !== null) {
            return true;
        }

        $settings = new ModuleExampleIntegration();
        $settings->webhook_enabled = '0';
        $settings->webhook_url     = '';
        $settings->webhook_token   = '';
        $settings->sink_path       = Directories::getDir(Directories::CORE_LOGS_DIR)
            . '/ModuleExampleIntegration/webhook-sink.jsonl';
        if (!$settings->save()) {
            $this->messages[] = implode('; ', $settings->getMessages());
            return false;
        }
        return true;
    }
}
