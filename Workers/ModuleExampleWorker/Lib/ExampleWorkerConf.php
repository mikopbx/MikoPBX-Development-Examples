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

namespace Modules\ModuleExampleWorker\Lib;

use MikoPBX\Core\System\Processes;
use MikoPBX\Core\Workers\Cron\WorkerSafeScriptsCore;
use MikoPBX\Modules\Config\ConfigClass;

/**
 * Class ExampleWorkerConf
 *
 * The module's ConfigClass. The core finds it by name:
 * PbxExtensionState builds "Modules\<ID>\Lib\<ID without 'Module'>Conf",
 * i.e. Modules\ModuleExampleWorker\Lib\ExampleWorkerConf. Rename the module and
 * this class must be renamed too.
 *
 * Only real ConfigClass / SystemConfigInterface hooks are overridden here —
 * the core never calls a method it does not know.
 *
 * @package Modules\ModuleExampleWorker\Lib
 */
class ExampleWorkerConf extends ConfigClass
{
    /**
     * Registers the queue worker with the core supervisor.
     *
     * CHECK_BY_BEANSTALK fits a worker that sits in BeanstalkClient::wait():
     * WorkerSafeScriptsCore (launched by cron every minute) pings
     * makePingTubeName(<worker class>) and restarts the worker when there is
     * no process or no answer within 5 seconds. The worker answers through
     * WorkerBase::pingCallBack(), subscribed in WorkerExampleWorkerMain::start().
     *
     * The same list is used on disable: PbxExtensionState::disableModule()
     * calls getModuleWorkers() and runs `killall <worker class>` (SIGTERM) on
     * every entry. Our worker turns that SIGTERM into a graceful stop.
     *
     * @return array<int, array{type: string, worker: class-string}>
     */
    public function getModuleWorkers(): array
    {
        return [
            [
                'type'   => WorkerSafeScriptsCore::CHECK_BY_BEANSTALK,
                'worker' => WorkerExampleWorkerMain::class,
            ],
        ];
    }

    /**
     * Starts the worker right after the module is enabled.
     *
     * Without this hook the worker appears only on the supervisor's next pass,
     * up to a minute later. Action 'start' launches the missing instance only,
     * so calling it when the worker already runs is a no-op.
     */
    public function onAfterModuleEnable(): void
    {
        Processes::processPHPWorker(WorkerExampleWorkerMain::class, 'start', 'start');
    }
}
