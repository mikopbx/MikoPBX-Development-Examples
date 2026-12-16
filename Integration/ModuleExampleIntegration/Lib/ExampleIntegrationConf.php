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

namespace Modules\ModuleExampleIntegration\Lib;

use MikoPBX\Core\System\Processes;
use MikoPBX\Core\System\SystemMessages;
use MikoPBX\Core\Workers\Cron\WorkerSafeScriptsCore;
use MikoPBX\Modules\Config\ConfigClass;
use MikoPBX\PBXCoreREST\Lib\PBXApiResult;
use Modules\ModuleExampleIntegration\Models\ModuleExampleIntegration;

/**
 * Hooks the module into the core: worker supervision, enable/disable, REST.
 */
class ExampleIntegrationConf extends ConfigClass
{
    /**
     * Registers the worker with WorkerSafeScriptsCore.
     *
     * Why CHECK_BY_AMI and not the other modes:
     *  - CHECK_BY_BEANSTALK pings through a Beanstalk tube — this worker never
     *    reads Beanstalk, it sits in the AMI read loop.
     *  - CHECK_BY_REDIS needs the worker to write a heartbeat key — same problem.
     *  - CHECK_BY_PID_NOT_ALERT only checks that the process exists. An AMI worker
     *    whose connection silently died is still a process, so it would never be
     *    restarted.
     *  - CHECK_BY_AMI sends a UserEvent ping over AMI and waits for the Pong, so
     *    it proves exactly what matters here: the AMI read loop is alive and
     *    receiving events. The price is traps 1 and 3 in the worker.
     */
    public function getModuleWorkers(): array
    {
        return [
            [
                'type'   => WorkerSafeScriptsCore::CHECK_BY_AMI,
                'worker' => WorkerExampleIntegrationAMI::class,
            ],
        ];
    }

    /**
     * Without this hook the worker starts on the supervisor's next pass, up to a
     * minute later. 'start' (not 'restart') starts it only if it is not running.
     */
    public function onAfterModuleEnable(): void
    {
        Processes::processPHPWorker(WorkerExampleIntegrationAMI::class, 'start', 'start');
    }

    /**
     * Nothing to stop: right after this hook the core kills every worker listed
     * in getModuleWorkers(). A module would use this hook to undo what it
     * changed outside its own folder (a manager.conf section, a crontab line).
     */
    public function onAfterModuleDisable(): void
    {
        SystemMessages::sysLogMsg('ModuleExampleIntegration', 'Module disabled, the core stops the AMI worker', LOG_INFO);
    }

    /**
     * Module REST actions: POST /pbxcore/api/modules/ModuleExampleIntegration/<action>.
     * Runs under root in the core API worker, not in the web server.
     *
     * testWebhook delivers a synthetic event through the same WebhookSender as
     * the AMI worker. It proves the sink path, the URL and the token — not the
     * AMI subscription.
     */
    public function moduleRestAPICallback(array $request): PBXApiResult
    {
        $res = new PBXApiResult();
        $res->processor = __METHOD__;

        $action = $request['action'] ?? '';
        if ($action !== 'testWebhook') {
            $res->success = false;
            $res->messages[] = "Unknown action '$action' in ModuleExampleIntegration";
            return $res;
        }

        $settings = ModuleExampleIntegration::findFirst();
        if ($settings === null) {
            $res->success = false;
            $res->messages[] = 'Module settings are not saved yet';
            return $res;
        }

        $event = [
            'event'     => 'test',
            'timestamp' => date('c'),
            'call_id'   => 'test-' . time(),
            'from'      => '',
            'to'        => '',
            'message'   => 'Test event from ModuleExampleIntegration',
        ];
        $delivery = (new WebhookSender())->deliver($event, $settings);

        $res->data = $delivery;
        $res->success = !str_starts_with($delivery['sink'], 'error')
            && !str_starts_with($delivery['http'], 'error');
        if (!$res->success) {
            $res->messages[] = implode('; ', $delivery);
        }
        return $res;
    }
}
