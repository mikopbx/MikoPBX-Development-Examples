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

namespace Modules\ModuleExampleWorker\Setup;

use MikoPBX\Core\System\BeanstalkClient;
use MikoPBX\Core\System\SystemMessages;
use MikoPBX\Modules\Setup\PbxExtensionSetupBase;
use Modules\ModuleExampleWorker\Lib\ExampleWorkerQueue;
use Throwable;

/**
 * Class PbxExtensionSetup
 *
 * Installer entry point. The module has no database table and no web UI, so
 * the base class does all the work. The one addition: on uninstall, drop the
 * jobs still waiting in the work tube, so nothing is left behind for a later
 * reinstall to pick up. The logs directory (worker.log, poison.jsonl,
 * results/) is kept, like the core keeps the logs of every removed module.
 *
 * @package Modules\ModuleExampleWorker\Setup
 */
class PbxExtensionSetup extends PbxExtensionSetupBase
{
    /**
     * Removes the module files; drains the work tube first.
     *
     * @param bool $keepSettings Keep module settings (not used: no settings).
     *
     * @return bool
     */
    public function unInstallFiles(bool $keepSettings = false): bool
    {
        try {
            // getMessagesFromTube() peeks and deletes every READY job of the tube.
            // Delayed jobs (pending retries) are not reachable this way; the core
            // WorkerBeanstalkdTidyUp drops them once they become ready and stale.
            $client = new BeanstalkClient(ExampleWorkerQueue::JOBS_TUBE);
            $client->getMessagesFromTube(ExampleWorkerQueue::JOBS_TUBE);
            $client->close();
        } catch (Throwable $e) {
            // Uninstall must not fail because of the queue: log and go on.
            SystemMessages::sysLogMsg(__METHOD__, 'Work tube was not drained: ' . $e->getMessage(), LOG_WARNING);
        }

        return parent::unInstallFiles($keepSettings);
    }
}
