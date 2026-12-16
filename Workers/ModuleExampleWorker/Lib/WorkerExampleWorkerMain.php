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

use MikoPBX\Core\System\BeanstalkClient;
use MikoPBX\Core\Workers\WorkerBase;
use MikoPBX\Modules\PbxExtensionUtils;
use Throwable;

require_once 'Globals.php';

/**
 * Class WorkerExampleWorkerMain
 *
 * A long-running Beanstalk queue consumer with retries, a poison file and a
 * graceful SIGTERM. Read ExampleWorkerQueue first: it describes the job
 * format and the delivery contract this worker implements.
 *
 * LIFECYCLE
 *   - ExampleWorkerConf::getModuleWorkers() registers this class with
 *     WorkerSafeScriptsCore as CHECK_BY_BEANSTALK. Once a minute the supervisor
 *     sends "ping" to makePingTubeName(self::class) and waits 5 s for the pong.
 *     No process or no pong → it (re)starts the worker.
 *   - The supervisor launches `php -f WorkerExampleWorkerMain.php start`; the
 *     bootstrap at the bottom calls WorkerBase::startWorker(), which sets the
 *     process title, runs start() and records crashes (module crash-loop guard).
 *   - Signals, all handled by WorkerBase unless overridden here:
 *       SIGUSR1 — "restart please": sets $needRestart, the loop ends after the
 *                 current job; used by Processes::processPHPWorker('restart').
 *       SIGTERM — sent by `killall` when the module is disabled, and by the
 *                 restart escalation. WorkerBase exits at once; we defer the
 *                 exit until the current job is finished (signalHandler()).
 *       SIGKILL — cannot be caught. Nothing is lost anyway: beanstalkd puts a
 *                 reserved job back to "ready" when the connection drops.
 *
 * WHAT ONE JOB DOES
 *   Writes results/<id>.json. That file is both the observable result and the
 *   idempotency marker: a job delivered twice is processed once.
 *
 * @package Modules\ModuleExampleWorker\Lib
 */
class WorkerExampleWorkerMain extends WorkerBase
{
    /**
     * Exactly one consumer. Raising it turns the worker into a pool
     * (WorkerSafeScriptsCore::checkWorkerPool) — then every handler must be
     * safe to run concurrently, which this demo does not try to show.
     */
    public int $maxProc = 1;

    /** Upper bound of the payload.sleep test knob, seconds. */
    private const MAX_TEST_SLEEP = 4;

    /** True while onJob() is running; read by the signal handler. */
    private bool $busy = false;

    /** Id of the job in progress, for log lines. */
    private string $currentJobId = '';

    /** SIGTERM arrived during a job: exit as soon as the job is finished. */
    private bool $stopAfterCurrentJob = false;

    /**
     * Main loop.
     *
     * Two subscriptions on ONE connection: the work tube and the ping tube.
     * BeanstalkClient::wait() reserves the next job from either and calls the
     * matching callback. If the callback returns normally, wait() deletes the
     * job; if it throws, wait() BURIES the job — and buried jobs are deleted by
     * WorkerBeanstalkdTidyUp within minutes. That is why onJob() never lets an
     * exception escape: it decides itself between retry and poison.
     *
     * @param array $argv CLI arguments; $argv[1] is 'start'.
     */
    public function start(array $argv): void
    {
        // A module worker can be spawned AFTER its module was disabled: a
        // supervisor pass or a "restart all workers" that began before the
        // disable still holds the old worker list. The supervisor reaps such
        // orphans only while it still lists the module, so the worker guards
        // itself: no work for a disabled module.
        if (!PbxExtensionUtils::isEnabled(ExampleWorkerQueue::MODULE_ID)) {
            ExampleWorkerQueue::log('module is disabled, worker exits without consuming');
            return;
        }

        $client = new BeanstalkClient(ExampleWorkerQueue::JOBS_TUBE);
        if ($client->isConnected() === false) {
            // Do not exit()/die(): return, let startWorker() finish the process,
            // and the supervisor will try again on its next pass.
            ExampleWorkerQueue::log('beanstalkd is not reachable, will be restarted by the supervisor');
            sleep(2);
            return;
        }
        $client->subscribe($this->makePingTubeName(self::class), [$this, 'pingCallBack']);
        $client->subscribe(ExampleWorkerQueue::JOBS_TUBE, [$this, 'onJob']);

        ExampleWorkerQueue::log('worker started, waiting for jobs');

        // wait(2): block at most 2 s per call, so a restart request
        // ($needRestart) is noticed quickly even on an idle queue.
        while ($this->needRestart === false) {
            $client->wait(2);
        }

        $client->close();
        ExampleWorkerQueue::log('worker stopped cleanly');
    }

    /**
     * Handles one job from the work tube.
     *
     * Never throws (see start()). Ends in exactly one of four outcomes:
     *   done      — result written;
     *   duplicate — result already exists (redelivery after a crash), skipped;
     *   retry     — a copy with attempt+1 is published with a delay;
     *   poison    — attempts exhausted or the job is malformed, written to
     *               poison.jsonl.
     * In every case this method returns and wait() deletes the original job.
     * The new copy (retry) is published BEFORE the original is deleted, so a
     * crash in between duplicates the job instead of losing it.
     *
     * @param BeanstalkClient $message The client holding the reserved job.
     */
    public function onJob(BeanstalkClient $message): void
    {
        try {
            $body = $message->getBody();
        } catch (\TypeError) {
            // getBody() is declared ": string"; a producer that published an
            // array instead of a JSON string makes it throw. Treat as malformed.
            $body = '(non-string body)';
        }
        $job = json_decode($body, true);
        if (!is_array($job)
            || !is_string($job['id'] ?? null)
            || !ExampleWorkerQueue::isValidJobId($job['id'])
            || !is_array($job['payload'] ?? null)
        ) {
            // Retrying a job we cannot even parse is pointless.
            ExampleWorkerQueue::toPoison(['raw' => $body], 'malformed job');
            ExampleWorkerQueue::log('malformed job moved to poison');
            return;
        }

        $jobId = $job['id'];
        $attempt = (int)($job['attempt'] ?? 1);
        $this->busy = true;
        $this->currentJobId = $jobId;

        try {
            $resultFile = ExampleWorkerQueue::resultFile($jobId);
            if (file_exists($resultFile)) {
                ExampleWorkerQueue::log("job $jobId: already processed, duplicate delivery skipped");
                return;
            }

            $result = $this->handle($job['payload']);

            // Write to a temp file and rename: rename() is atomic, so a crash
            // never leaves a half-written marker that would hide an unfinished job.
            $tmp = $resultFile . '.tmp';
            file_put_contents($tmp, json_encode([
                'id'           => $jobId,
                'attempt'      => $attempt,
                'result'       => $result,
                'processed_at' => time(),
                'pid'          => getmypid(),
            ], JSON_UNESCAPED_UNICODE));
            rename($tmp, $resultFile);

            ExampleWorkerQueue::log("job $jobId: done on attempt $attempt");
        } catch (Throwable $e) {
            $this->retryOrPoison($job, $attempt, $e, $message);
        } finally {
            $this->busy = false;
            $this->currentJobId = '';
            if ($this->stopAfterCurrentJob) {
                // The job is finished; now honour the SIGTERM. Returning from
                // start() lets WorkerBase end the process normally.
                $this->needRestart = true;
            }
        }
    }

    /**
     * Graceful SIGTERM: finish the job in progress, then stop.
     *
     * WorkerBase registers its handler as $this->signalHandler(...), so an
     * override in the subclass is what actually runs. The base behaviour for
     * SIGTERM is closeRedis() + exit(0) immediately — fine for an idle worker,
     * but it would abort a half-done job. While a job is running we only raise
     * a flag; onJob() turns it into $needRestart when the job is finished.
     * In every other situation the base handler runs unchanged.
     *
     * Keep the code here trivial: signals are async (pcntl_async_signals), so
     * the handler can interrupt anything, including the autoloader.
     *
     * @param int $signal Signal number.
     */
    public function signalHandler(int $signal): void
    {
        if (($signal === SIGTERM || $signal === SIGINT) && $this->busy) {
            $this->stopAfterCurrentJob = true;
            ExampleWorkerQueue::log("SIGTERM while job {$this->currentJobId} is running: finishing it first");
            return;
        }
        parent::signalHandler($signal);
    }

    /**
     * The business logic of one job. Replace it with your own.
     *
     * Test knobs in the payload:
     *   fail  — throw, to exercise retries and the poison file;
     *   sleep — simulate long work, to exercise the graceful SIGTERM.
     * Keep real jobs well under 5 seconds: while a job runs the worker does not
     * answer the supervisor's ping (same connection, same thread), and a ping
     * left unanswered for 5 s makes the supervisor start a NEW worker. Long
     * work belongs in smaller jobs, or in a separate process.
     *
     * @param array $payload Business data from the job.
     *
     * @return array Result stored in the result file.
     */
    private function handle(array $payload): array
    {
        // Capped at MAX_TEST_SLEEP, below the supervisor's 5 s ping timeout.
        $sleep = min(self::MAX_TEST_SLEEP, max(0, (int)($payload['sleep'] ?? 0)));
        // sleep() returns early when a signal arrives, so sleep until a
        // deadline: the simulated work must really last $sleep seconds even
        // when SIGTERM lands in the middle of it.
        $deadline = time() + $sleep;
        while (($left = $deadline - time()) > 0) {
            sleep($left);
        }
        if (!empty($payload['fail'])) {
            throw new \RuntimeException('simulated failure (payload.fail = true)');
        }

        return ['echo' => $payload];
    }

    /**
     * Publishes the next attempt with a backoff delay, or gives the job up.
     *
     * @param array $job The job that failed.
     * @param int $attempt Number of the attempt that failed.
     * @param Throwable $error The failure.
     * @param BeanstalkClient $client Connection to publish the retry on.
     */
    private function retryOrPoison(array $job, int $attempt, Throwable $error, BeanstalkClient $client): void
    {
        $job['last_error'] = $error->getMessage();

        if ($attempt >= ExampleWorkerQueue::MAX_ATTEMPTS) {
            ExampleWorkerQueue::toPoison($job, "failed $attempt attempts");
            ExampleWorkerQueue::log("job {$job['id']}: attempt $attempt failed ({$error->getMessage()}), moved to poison");
            return;
        }

        $delay = ExampleWorkerQueue::retryDelay($attempt);
        $job['attempt'] = $attempt + 1;
        try {
            ExampleWorkerQueue::publish($job, $delay, $client);
            ExampleWorkerQueue::log(
                "job {$job['id']}: attempt $attempt failed ({$error->getMessage()}), retry #{$job['attempt']} in {$delay}s"
            );
        } catch (Throwable $publishError) {
            // Could not schedule the retry (beanstalkd went away). The original
            // job is about to be deleted, so keep it on disk instead of losing it.
            ExampleWorkerQueue::toPoison($job, 'retry publish failed: ' . $publishError->getMessage());
            ExampleWorkerQueue::log("job {$job['id']}: retry could not be published, moved to poison");
        }
    }
}

// Worker bootstrap: `php -f WorkerExampleWorkerMain.php start`.
// startWorker() checks $argv[1] === 'start', sets the process title the
// supervisor greps for, runs start() and records crashes in Redis so that a
// crash-looping module gets disabled instead of respawned forever.
WorkerExampleWorkerMain::startWorker($argv ?? []);
