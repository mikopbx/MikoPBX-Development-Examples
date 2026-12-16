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

use MikoPBX\Common\Providers\ConfigProvider;
use MikoPBX\Core\System\BeanstalkClient;
use MikoPBX\Core\System\Directories;
use MikoPBX\Core\System\Util;
use Phalcon\Di\Di;

/**
 * Class ExampleWorkerQueue
 *
 * Everything the PRODUCER (bin/queue.php) and the CONSUMER
 * (WorkerExampleWorkerMain) must agree on lives here, in one place:
 * tube name, job format, retry policy, file locations.
 *
 * READ THIS FIRST — THE CONTRACT OF THIS EXAMPLE:
 *
 *   1. Delivery is AT-LEAST-ONCE. Beanstalk gives a job back to the queue when
 *      the consumer's connection drops while the job is reserved (worker killed,
 *      crashed, restarted). So the same job can be handled twice, and the
 *      handler must be idempotent. Here every job carries its own id and the
 *      handler skips an id whose result file already exists.
 *
 *   2. A failed job is NOT released/buried in place. The worker publishes a NEW
 *      copy with attempt+1 and a delay (exponential backoff) and lets the core
 *      delete the old one. The attempt counter lives in the job body, so it is
 *      visible in logs and survives a worker restart.
 *
 *   3. After MAX_ATTEMPTS the job is "poison": it is appended to a durable file
 *      (poison.jsonl), not left in Beanstalk. See POISON below for why.
 *
 * TRAP — WHY THE POISON QUEUE IS A FILE AND NOT A BEANSTALK TUBE:
 *   The core worker WorkerBeanstalkdTidyUp runs BeanstalkClient::cleanTubes()
 *   every 5 minutes over ALL tubes. It deletes every BURIED job, and every READY
 *   job whose age exceeds 2 x TTR. A "poison tube" that nobody consumes is
 *   therefore silently emptied a few minutes later — exactly when an admin
 *   would come to look at it. Anything that must survive goes to disk.
 *
 * TRAP — TTR ALSO LIMITS HOW LONG A JOB MAY WAIT:
 *   For the same reason, a ready job older than 2 x TTR is deleted even if it
 *   was never processed (e.g. the module was disabled for a while). We publish
 *   with JOB_TTR = 600 s, so queued work survives ~20 minutes without a
 *   consumer. The core default TTR of 60 s would give only 2 minutes.
 *
 * @package Modules\ModuleExampleWorker\Lib
 */
final class ExampleWorkerQueue
{
    /** Module id, also the name of the log directory. */
    public const MODULE_ID = 'ModuleExampleWorker';

    /**
     * Work tube. Beanstalk tube names allow letters, digits and "-+/;.$_()".
     * BeanstalkClient replaces "\" with "-", so a class name would also work;
     * an explicit name is easier to find in `stats-tube` output.
     */
    public const JOBS_TUBE = 'ModuleExampleWorker-jobs';

    /** Total attempts per job (the first run + 2 retries). */
    public const MAX_ATTEMPTS = 3;

    /** Retry delay = RETRY_BASE_DELAY * 2^(attempt-1) seconds: 2 s, 4 s, ... */
    public const RETRY_BASE_DELAY = 2;

    /** Time-to-run of a job in seconds (see the TTR trap above). */
    public const JOB_TTR = 600;

    /**
     * Builds a new job and puts it into the work tube.
     *
     * Job format (JSON string):
     *   id          — unique id, the idempotency key
     *   attempt     — 1 for a fresh job, incremented on every retry
     *   payload     — business data; this demo understands two test knobs:
     *                   fail  (bool) — the handler always throws (poison test)
     *                   sleep (int)  — seconds of simulated work (SIGTERM test)
     *   enqueued_at — unix time of the first publication
     *   last_error  — message of the previous failure, '' for a fresh job
     *
     * We publish a JSON STRING, not an array: BeanstalkClient::publish()
     * serialize()s whatever it gets, and wait() hands the callback either the
     * raw JSON or the unserialize()d value. Passing one JSON string on both ends
     * keeps getBody() returning the same string the producer built.
     *
     * @param array $payload Business data of the job.
     * @param BeanstalkClient|null $client Reuse a connection when enqueuing many jobs.
     *
     * @return string The job id.
     */
    public static function enqueue(array $payload, ?BeanstalkClient $client = null): string
    {
        $job = [
            'id'          => self::newJobId(),
            'attempt'     => 1,
            'payload'     => $payload,
            'enqueued_at' => time(),
            'last_error'  => '',
        ];
        self::publish($job, 0, $client);

        return $job['id'];
    }

    /**
     * Publishes an already built job (fresh, retry or replayed from poison).
     *
     * @param array $job Job array (see enqueue()).
     * @param int $delay Seconds before the job becomes ready.
     * @param BeanstalkClient|null $client Existing connection, or null to open one.
     *
     * @return void
     */
    public static function publish(array $job, int $delay = 0, ?BeanstalkClient $client = null): void
    {
        $client ??= new BeanstalkClient(self::JOBS_TUBE);
        $client->publish(
            json_encode($job, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            self::JOBS_TUBE,
            1024,
            $delay,
            self::JOB_TTR
        );
    }

    /**
     * Retry delay for the attempt that has just failed.
     *
     * @param int $failedAttempt 1-based number of the failed attempt.
     *
     * @return int Seconds.
     */
    public static function retryDelay(int $failedAttempt): int
    {
        return self::RETRY_BASE_DELAY * (2 ** max(0, $failedAttempt - 1));
    }

    /**
     * <logsDir>/ModuleExampleWorker — created on first use.
     *
     * Directories::CORE_LOGS_DIR resolves to /storage/usbdisk1/mikopbx/log on a
     * real station; never hard-code that path.
     */
    public static function logDir(): string
    {
        $dir = Directories::getDir(Directories::CORE_LOGS_DIR) . '/' . self::MODULE_ID;
        Util::mwMkdir($dir);

        return $dir;
    }

    /** Human-readable worker log. */
    public static function logFile(): string
    {
        return self::logDir() . '/worker.log';
    }

    /** One JSON line per job that exhausted its attempts. */
    public static function poisonFile(): string
    {
        return self::logDir() . '/poison.jsonl';
    }

    /** One file per successfully processed job id (the idempotency marker). */
    public static function resultsDir(): string
    {
        $dir = self::logDir() . '/results';
        Util::mwMkdir($dir);

        return $dir;
    }

    /**
     * Path of the result file for a job id.
     *
     * The id comes from the job body, i.e. from outside the process. It is
     * used in a file name, so anything but [A-Za-z0-9-] is rejected rather
     * than escaped — never build a path from untrusted input as is.
     */
    public static function resultFile(string $jobId): string
    {
        if (!self::isValidJobId($jobId)) {
            throw new \InvalidArgumentException('Invalid job id');
        }

        return self::resultsDir() . "/$jobId.json";
    }

    /** Job ids are generated by newJobId(); accept only that alphabet. */
    public static function isValidJobId(string $jobId): bool
    {
        return preg_match('/^[A-Za-z0-9-]{1,64}$/', $jobId) === 1;
    }

    /**
     * Appends one line to the module log.
     *
     * A plain append with LOCK_EX is enough for a single worker plus an
     * occasional CLI call, and it is safe to call from a signal handler.
     */
    public static function log(string $message): void
    {
        $line = sprintf('[%s] [pid %d] %s%s', date('Y-m-d H:i:s'), getmypid(), $message, PHP_EOL);
        file_put_contents(self::logFile(), $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Appends a job to the durable poison file.
     *
     * @param array $job The job as it was on its last attempt.
     * @param string $reason Why it was given up.
     */
    public static function toPoison(array $job, string $reason): void
    {
        $job['poisoned_at'] = time();
        $job['reason'] = $reason;
        file_put_contents(
            self::poisonFile(),
            json_encode($job, JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Reads counters of a tube straight from beanstalkd ("stats-tube").
     *
     * The raw protocol is used on purpose: BeanstalkClient has no stats method,
     * and the Pheanstalk API changed between MikoPBX releases (4.x → 8.x), while
     * the wire protocol did not. Returns [] when the tube does not exist yet
     * (beanstalkd creates a tube on first use and drops it when it is empty
     * and nobody uses or watches it).
     *
     * @param string $tube Tube name.
     *
     * @return array<string, string> e.g. ['current-jobs-ready' => '3', ...]
     */
    public static function tubeStats(string $tube): array
    {
        $config = Di::getDefault()->getShared(ConfigProvider::SERVICE_NAME)->beanstalk;
        $socket = @fsockopen((string)$config->host, (int)$config->port, $errno, $errstr, 2);
        if ($socket === false) {
            throw new \RuntimeException("beanstalkd is unreachable: $errstr");
        }
        stream_set_timeout($socket, 2);
        fwrite($socket, "stats-tube $tube\r\n");
        $status = (string)fgets($socket);
        $stats = [];
        if (str_starts_with($status, 'OK ')) {
            $length = (int)substr($status, 3);
            $yaml = (string)stream_get_contents($socket, $length + 2);
            foreach (explode("\n", $yaml) as $row) {
                if (preg_match('/^([a-z-]+):\s*(.*)$/', trim($row), $m) === 1) {
                    $stats[$m[1]] = $m[2];
                }
            }
        }
        fclose($socket);

        return $stats;
    }

    /** RFC 4122 version 4 id without external dependencies. */
    private static function newJobId(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
