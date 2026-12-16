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

use MikoPBX\Common\Handlers\CriticalErrorsHandler;
use MikoPBX\Common\Models\PbxSettings;
use MikoPBX\Core\System\SystemMessages;
use MikoPBX\Core\System\Util;
use MikoPBX\Core\Workers\WorkerBase;
use Modules\ModuleExampleIntegration\Models\ModuleExampleIntegration;

require_once 'Globals.php';

/**
 * Resident AMI worker: turns raw Asterisk call events into two business facts,
 * `call.started` and `call.ended`, and hands them to WebhookSender.
 *
 * Supervised by WorkerSafeScriptsCore in CHECK_BY_AMI mode (see
 * ExampleIntegrationConf::getModuleWorkers()). Once a minute the supervisor sends
 * `Action: UserEvent, UserEvent: <pingTube>` and waits up to 5 s for
 * `<pingTube>Pong`. No Pong — the worker is killed and started again.
 *
 * READ IN THIS ORDER
 *   subscribe()   — the Filter whitelist and the handler registration (traps 1, 2)
 *   onAmiEvent()  — the ping path first, then the call events
 *   on*()         — correlation of channel legs into one call (one Linkedid)
 *   emit()        — the synchronous delivery and why its budget matters (trap 3)
 */
class WorkerExampleIntegrationAMI extends WorkerBase
{
    /**
     * Upper bound of the in-memory call map. A Hangup can be lost (worker
     * restarted mid-call, AMI reconnect), and a long-lived process must not grow
     * forever because of that: when the map is full the oldest call is dropped.
     */
    public const MAX_TRACKED_CALLS = 500;

    /** How often settings are re-read from the module table, seconds. */
    private const SETTINGS_TTL = 5;

    /**
     * AMI events this worker reacts to. Each one is both whitelisted by Filter
     * and registered with addEventHandler() — the two must stay in sync.
     */
    private const CALL_EVENTS = ['Newchannel', 'DialBegin', 'DialEnd', 'Hangup'];

    /**
     * Calls in progress, keyed by Linkedid (the Uniqueid of the first channel of
     * the call, shared by every leg). Insertion order = age, used for eviction.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $calls = [];

    private WebhookSender $sender;
    private ?ModuleExampleIntegration $settings = null;
    private int $settingsLoadedAt = 0;
    private string $pbxName = '';

    /**
     * Entry point, called by the bootstrap at the bottom of this file.
     *
     * @param array $argv Command line arguments
     */
    public function start(array $argv): void
    {
        $this->sender = new WebhookSender();
        $this->pbxName = PbxSettings::getValueByKey(PbxSettings::PBX_NAME);

        $this->am = Util::getAstManager();
        $this->subscribe();

        while (true) {
            // Blocks and dispatches events to the registered handlers. Returns
            // only when the AMI connection is lost.
            $result = $this->am->waitUserEvent(true);
            if ($result === []) {
                usleep(100000);
                // getAstManager() returns a NEW AsteriskManager instance after a
                // disconnect. Filters and handlers belong to the old instance,
                // so both are applied again — forgetting the handlers here is
                // exactly the silent "restart once a minute" of trap 1.
                $this->am = Util::getAstManager();
                $this->subscribe();
            }
        }
    }

    /**
     * Narrows the AMI connection to the events we need and registers handlers.
     *
     * TRAP 1. The first `Filter: Operation=Add` turns the connection into a
     * whitelist: from then on only matching events are delivered. The ping
     * UserEvent must be on that list, otherwise the supervisor's ping never
     * reaches us and the worker is restarted roughly once a minute, forever.
     *
     * TRAP 2. addEventHandler() accepts array|string, never a Closure (TypeError).
     * An array callable is invoked with ONE argument (the event), a string
     * function name with FOUR ($event, $parameters, $server, $port). That is why
     * onAmiEvent() takes a single array — it is registered as [$this, '...'].
     *
     * The filter is a regular expression matched against the whole event text,
     * so `Event: Hangup` also lets HangupRequest through. Those events find no
     * registered handler and are dropped by AsteriskManager::processEvent().
     */
    private function subscribe(): void
    {
        $pingTube = $this->makePingTubeName(self::class);
        $this->am->sendRequestTimeout('Filter', ['Operation' => 'Add', 'Filter' => "UserEvent: $pingTube"]);
        $this->am->addEventHandler('userevent', [$this, 'onAmiEvent']);

        foreach (self::CALL_EVENTS as $event) {
            $this->am->sendRequestTimeout('Filter', ['Operation' => 'Add', 'Filter' => "Event: $event"]);
            // Returns false if this instance already has a handler — harmless.
            $this->am->addEventHandler($event, [$this, 'onAmiEvent']);
        }
    }

    /**
     * Single dispatcher for all subscribed events.
     *
     * @param array $parameters AMI event headers, e.g. ['Event' => 'Hangup', ...]
     */
    public function onAmiEvent(array $parameters): void
    {
        $event = $parameters['Event'] ?? '';

        // Answer the supervisor first and return: nothing else may run on a ping.
        // Only UserEvents can be pings. WorkerBase::replyOnPingRequest() reads
        // $parameters['UserEvent'] unguarded: called for a Hangup it logs
        // "Ping reply failed: Undefined array key" on every call event.
        if ($event === 'UserEvent') {
            $this->replyOnPingRequest($parameters);
            return;
        }

        switch ($event) {
            case 'Newchannel':
                $this->onNewchannel($parameters);
                break;
            case 'DialBegin':
                $this->onDialBegin($parameters);
                break;
            case 'DialEnd':
                $this->onDialEnd($parameters);
                break;
            case 'Hangup':
                $this->onHangup($parameters);
                break;
            default:
                // HangupRequest and other filter side-catches.
        }
    }

    /**
     * Every leg of a call (caller, callee, both halves of a Local channel) is a
     * channel with its own Uniqueid but the same Linkedid. We remember which
     * channels are alive so the call ends when the LAST of them hangs up.
     */
    private function onNewchannel(array $p): void
    {
        $call = &$this->trackCall($p['Linkedid'] ?? '');
        if ($call === null) {
            return;
        }
        $call['channels'][$p['Uniqueid'] ?? ''] = true;
    }

    /**
     * The first DialBegin of a call is the moment a CRM cares about: someone
     * is being called. Later DialBegins of the same Linkedid (Local channels,
     * queues, forwarding) belong to the same call and emit nothing.
     */
    private function onDialBegin(array $p): void
    {
        $call = &$this->trackCall($p['Linkedid'] ?? '');
        if ($call === null) {
            return;
        }
        // The worker may have started in the middle of a call and missed the
        // Newchannel events — learn the legs from DialBegin too.
        $call['channels'][$p['Uniqueid'] ?? ''] = true;
        if (($p['DestUniqueid'] ?? '') !== '') {
            $call['channels'][$p['DestUniqueid']] = true;
        }
        if ($call['started']) {
            return;
        }

        $call['started']      = true;
        $call['started_at']   = time();
        $call['from']         = $p['CallerIDNum'] ?? '';
        // `Exten` is where the CALLING channel was in the dialplan when it ran
        // Dial() — on MikoPBX that is the dialed number (internal-users, _X!).
        // DestCallerIDNum is NOT the callee: Asterisk copies the caller's
        // number onto the outgoing channel.
        $call['to']           = $p['Exten'] ?? '';
        $call['channel']      = $p['Channel'] ?? '';
        $call['dest_channel'] = $p['DestChannel'] ?? '';

        $this->emit([
            'event'        => 'call.started',
            'timestamp'    => date('c', $call['started_at']),
            'call_id'      => $p['Linkedid'],
            'from'         => $call['from'],
            'to'           => $call['to'],
            'channel'      => $call['channel'],
            'dest_channel' => $call['dest_channel'],
            'pbx_name'     => $this->pbxName,
        ]);
    }

    /**
     * DialEnd tells whether anyone answered. ANSWER is sticky: once one leg
     * answered, a later NOANSWER/CANCEL of a parallel leg must not overwrite it.
     */
    private function onDialEnd(array $p): void
    {
        $linkedId = $p['Linkedid'] ?? '';
        if (!isset($this->calls[$linkedId])) {
            return;
        }
        $status = $p['DialStatus'] ?? '';
        if ($status !== '' && $this->calls[$linkedId]['dial_status'] !== 'ANSWER') {
            $this->calls[$linkedId]['dial_status'] = $status;
        }
    }

    /**
     * Hangup arrives once per channel. The call is over when no channel with
     * this Linkedid is left; the cause is taken from the first (originating)
     * channel, whose Uniqueid equals the Linkedid.
     */
    private function onHangup(array $p): void
    {
        $linkedId = $p['Linkedid'] ?? '';
        if (!isset($this->calls[$linkedId])) {
            return;
        }
        $call = &$this->calls[$linkedId];
        unset($call['channels'][$p['Uniqueid'] ?? '']);

        if (($p['Uniqueid'] ?? '') === $linkedId) {
            $call['hangup_cause']     = (int)($p['Cause'] ?? 0);
            $call['hangup_cause_txt'] = $p['Cause-txt'] ?? '';
        }
        if ($call['channels'] !== []) {
            return;
        }

        if ($call['started']) {
            $this->emit([
                'event'            => 'call.ended',
                'timestamp'        => date('c'),
                'call_id'          => $linkedId,
                'from'             => $call['from'],
                'to'               => $call['to'],
                'channel'          => $call['channel'],
                'duration_seconds' => time() - $call['started_at'],
                'dial_status'      => $call['dial_status'],
                'hangup_cause'     => $call['hangup_cause'],
                'hangup_cause_txt' => $call['hangup_cause_txt'],
                'pbx_name'         => $this->pbxName,
            ]);
        }
        unset($call);
        // Calls that never dialled anyone (voicemail, feature codes) are simply
        // forgotten here — they produce no events.
        unset($this->calls[$linkedId]);
    }

    /**
     * Returns a reference to the call record, creating it if needed.
     * Keeps the map bounded: the oldest call is evicted when it is full.
     *
     * @return array<string, mixed>|null
     */
    private function &trackCall(string $linkedId): ?array
    {
        $null = null;
        if ($linkedId === '') {
            return $null;
        }
        if (!isset($this->calls[$linkedId])) {
            if (count($this->calls) >= self::MAX_TRACKED_CALLS) {
                $oldest = array_key_first($this->calls);
                unset($this->calls[$oldest]);
                SystemMessages::sysLogMsg(
                    'ModuleExampleIntegration',
                    "Call map is full (" . self::MAX_TRACKED_CALLS . "), dropped call $oldest — its Hangup was probably lost",
                    LOG_WARNING
                );
            }
            $this->calls[$linkedId] = [
                'channels'         => [],
                'started'          => false,
                'started_at'       => 0,
                'from'             => '',
                'to'               => '',
                'channel'          => '',
                'dest_channel'     => '',
                'dial_status'      => '',
                'hangup_cause'     => 0,
                'hangup_cause_txt' => '',
            ];
        }
        return $this->calls[$linkedId];
    }

    /**
     * Delivers one event synchronously.
     *
     * TRAP 3. While this runs, the AMI socket is not read and a supervisor ping
     * waits. WebhookSender caps HTTP at 1 s connect / 3 s total — inside the 5 s
     * ping window. A production integration would push the payload to a queue
     * and POST it from a separate worker with retries.
     */
    private function emit(array $event): void
    {
        $settings = $this->getSettings();
        if ($settings === null) {
            return;
        }
        $this->sender->deliver($event, $settings);
    }

    /**
     * Settings are cached for a few seconds: a saved form takes effect on the
     * next call without restarting the worker (and losing the call map).
     */
    private function getSettings(): ?ModuleExampleIntegration
    {
        if ($this->settings === null || time() - $this->settingsLoadedAt >= self::SETTINGS_TTL) {
            $this->settings = ModuleExampleIntegration::findFirst() ?: null;
            $this->settingsLoadedAt = time();
        }
        return $this->settings;
    }
}

// Worker bootstrap: the core starts workers as `php -f <thisFile> start`.
// The process title must be the class name — that is how the supervisor finds
// the PID and how Processes::processPHPWorker() avoids starting a second copy.
$workerClassname = WorkerExampleIntegrationAMI::class;
if (isset($argv) && count($argv) > 1) {
    cli_set_process_title($workerClassname);
    try {
        $worker = new $workerClassname();
        $worker->start($argv);
    } catch (\Throwable $e) {
        CriticalErrorsHandler::handleExceptionWithSyslog($e);
    }
}
