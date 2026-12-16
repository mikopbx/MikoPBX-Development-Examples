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

/**
 * bin/queue.php — the producer and the inspection tool of the example.
 *
 * Run inside the station (or the mikopbx container) as root:
 *
 *   php -f bin/queue.php enqueue [--count=N] [--fail] [--sleep=S]
 *       Put N jobs (default 1) into the work tube and print their ids.
 *       --fail   the handler throws: the job is retried, then poisoned.
 *       --sleep  the handler works S seconds (max 4, below the supervisor's
 *                5 s ping timeout): send SIGTERM to the worker meanwhile.
 *   php -f bin/queue.php stats     Tube counters, processed and poisoned totals.
 *   php -f bin/queue.php poison    Print poison.jsonl.
 *   php -f bin/queue.php replay    Re-enqueue every poisoned job with attempt=1
 *                                  and empty poison.jsonl.
 *   php -f bin/queue.php purge     Drop ready jobs, results and the poison file
 *                                  (test cleanup).
 *
 * A producer elsewhere in your module (controller, REST action, AGI script)
 * needs exactly one call: ExampleWorkerQueue::enqueue($payload). It returns at
 * once; the work is done later by WorkerExampleWorkerMain.
 */

// Bootstraps the autoloader and the DI container; must come before any
// MikoPBX\... or Modules\... class is used.
require_once 'Globals.php';

use MikoPBX\Core\System\BeanstalkClient;
use Modules\ModuleExampleWorker\Lib\ExampleWorkerQueue;

$command = $argv[1] ?? '';
// getopt() stops at the first non-option ("enqueue"), so parse by hand:
// --name=value or a bare --flag.
$options = [];
foreach (array_slice($argv, 2) as $arg) {
    if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $arg, $m) === 1) {
        $options[$m[1]] = $m[2] ?? true;
    }
}

switch ($command) {
    case 'enqueue':
        $count = max(1, (int)($options['count'] ?? 1));
        $payload = [
            'fail'  => isset($options['fail']),
            'sleep' => (int)($options['sleep'] ?? 0),
        ];
        // One connection for the whole batch instead of one per job.
        $client = new BeanstalkClient(ExampleWorkerQueue::JOBS_TUBE);
        for ($i = 1; $i <= $count; $i++) {
            $id = ExampleWorkerQueue::enqueue($payload + ['n' => $i], $client);
            echo $id, PHP_EOL;
        }
        $client->close();
        break;

    case 'stats':
        $tube = ExampleWorkerQueue::tubeStats(ExampleWorkerQueue::JOBS_TUBE);
        $poisonFile = ExampleWorkerQueue::poisonFile();
        $poisoned = file_exists($poisonFile) ? count(file($poisonFile, FILE_SKIP_EMPTY_LINES)) : 0;
        $processed = count(glob(ExampleWorkerQueue::resultsDir() . '/*.json') ?: []);
        printf(
            "tube %s: ready=%s reserved=%s delayed=%s buried=%s watching=%s%sprocessed=%d poisoned=%d%s",
            ExampleWorkerQueue::JOBS_TUBE,
            $tube['current-jobs-ready'] ?? '0',
            $tube['current-jobs-reserved'] ?? '0',
            $tube['current-jobs-delayed'] ?? '0',
            $tube['current-jobs-buried'] ?? '0',
            $tube['current-watching'] ?? '0',
            PHP_EOL,
            $processed,
            $poisoned,
            PHP_EOL
        );
        break;

    case 'poison':
        $poisonFile = ExampleWorkerQueue::poisonFile();
        echo file_exists($poisonFile) ? file_get_contents($poisonFile) : '';
        break;

    case 'replay':
        $poisonFile = ExampleWorkerQueue::poisonFile();
        if (!file_exists($poisonFile)) {
            break;
        }
        // Rename first: jobs poisoned while we replay go to a fresh file
        // instead of being lost when we delete this one.
        $replayFile = $poisonFile . '.replay';
        rename($poisonFile, $replayFile);
        $client = new BeanstalkClient(ExampleWorkerQueue::JOBS_TUBE);
        foreach (file($replayFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $job = json_decode($line, true);
            if (!is_array($job) || !isset($job['id'], $job['payload'])) {
                fwrite(STDERR, "skipped malformed line: $line" . PHP_EOL);
                continue;
            }
            unset($job['poisoned_at'], $job['reason']);
            $job['attempt'] = 1;
            ExampleWorkerQueue::publish($job, 0, $client);
            echo $job['id'], PHP_EOL;
        }
        $client->close();
        unlink($replayFile);
        break;

    case 'purge':
        $client = new BeanstalkClient(ExampleWorkerQueue::JOBS_TUBE);
        $dropped = count($client->getMessagesFromTube(ExampleWorkerQueue::JOBS_TUBE));
        $client->close();
        array_map('unlink', glob(ExampleWorkerQueue::resultsDir() . '/*') ?: []);
        @unlink(ExampleWorkerQueue::poisonFile());
        echo "dropped $dropped ready jobs, results and poison file removed", PHP_EOL;
        break;

    default:
        fwrite(STDERR, 'usage: php -f bin/queue.php enqueue [--count=N] [--fail] [--sleep=S] | stats | poison | replay | purge' . PHP_EOL);
        exit(2);
}
