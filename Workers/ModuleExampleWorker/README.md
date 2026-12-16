# ModuleExampleWorker — a Beanstalk queue worker that does not lose jobs

A reference module for MikoPBX developers. It has no UI and no database. It
shows one pattern from start to end: a background worker that takes jobs from a
Beanstalk queue under the core supervisor, retries failed jobs, sets aside jobs
that keep failing, and survives restarts, `SIGTERM` and `SIGKILL` without
losing work.

## What to read, in this order

| # | File | What it shows |
|---|------|---------------|
| 1 | `Lib/ExampleWorkerQueue.php` | The contract: job format, tube, retry policy, where files go, and two core traps (see below). |
| 2 | `Lib/WorkerExampleWorkerMain.php` | The worker: `WorkerBase`, ping tube, `onJob()` with four outcomes, graceful `SIGTERM`, disabled-module guard. |
| 3 | `Lib/ExampleWorkerConf.php` | Registration with the supervisor (`getModuleWorkers()`, `CHECK_BY_BEANSTALK`) and start on enable. |
| 4 | `bin/queue.php` | The producer (`enqueue`) and the tools to inspect and replay (`stats`, `poison`, `replay`, `purge`). |
| 5 | `Setup/PbxExtensionSetup.php` | Uninstall drains the work tube. |
| 6 | `Messages/{en,ru}.php` | `Breadcrumb<ID>` and `mo_<ID>`; no `mo_Module<ID>`, the core does not read it. |

## How it works

```
producer (bin/queue.php, or ExampleWorkerQueue::enqueue() from your code)
   │  put JSON job {id, attempt=1, payload}            TTR 600 s
   ▼
tube ModuleExampleWorker-jobs ──► WorkerExampleWorkerMain::onJob()
                                    ├─ done       → results/<id>.json
                                    ├─ duplicate  → skipped (result exists)
                                    ├─ retry      → new copy, attempt+1, delay 2 s, 4 s
                                    └─ poison     → poison.jsonl (after 3 attempts)
WorkerSafeScriptsCore ── ping tube ──► WorkerBase::pingCallBack()  (once a minute)
```

- **At-least-once delivery.** When the worker dies with a job reserved,
  beanstalkd returns the job to the queue as soon as the connection drops. The
  job runs again, so the handler must be idempotent. Here the job id is the
  idempotency key: `results/<id>.json` is written atomically (temp file +
  `rename`), and a job whose result exists is skipped.
- **Retries live in the job body.** On failure the worker publishes a copy with
  `attempt + 1` and a delay of `2 s × 2^(attempt-1)`, then lets the core delete
  the original. The copy is published before the original is deleted, so a
  crash in between gives a duplicate (handled by idempotency), never a loss.
- **The callback never throws.** If a `BeanstalkClient::wait()` callback
  throws, the core buries the job, and buried jobs are deleted a few minutes
  later (next trap). `onJob()` catches everything and chooses retry or poison
  itself.
- **Graceful `SIGTERM`.** `WorkerBase` answers `SIGTERM` with `exit(0)` at once.
  The worker overrides `signalHandler()`: during a job it only sets a flag,
  finishes the job, then leaves the loop. The module disable path sends exactly
  this signal (`killall <worker class>`). `SIGUSR1` (supervisor restart) already
  waits for the current job in `WorkerBase`.

## Traps this example shows

1. **A Beanstalk "poison tube" does not keep anything.** The core worker
   `WorkerBeanstalkdTidyUp` runs `BeanstalkClient::cleanTubes()` every 5 minutes
   over all tubes. It deletes every buried job and every ready job older than
   2 × TTR. So failed jobs go to a file, `poison.jsonl`, not to a tube.
2. **TTR also limits how long a job may wait.** For the same reason a job that
   nobody takes within 2 × TTR is deleted. With the core default TTR of 60 s,
   jobs queued while the worker is down are lost after 2 minutes. This module
   publishes with TTR 600 s, which gives about 20 minutes.
3. **A job longer than 5 s triggers a second worker.** While a job runs, the
   worker does not answer the supervisor's ping (same thread). After 5 s without
   a pong the supervisor restarts the worker. Keep jobs short; the `sleep` test
   knob is capped at 4 s for this reason.
4. **A worker can start after its module was disabled.** A supervisor pass or a
   "restart all workers" that started before the disable may still spawn the
   worker. The supervisor reaps such orphans only while it still lists the
   module. The worker checks `PbxExtensionUtils::isEnabled()` at start and exits
   if the module is disabled. Seen in testing: a 6 s job + disable left a
   running orphan before this guard was added.
5. **`BeanstalkClient` payload format.** `publish()` serializes what you pass;
   `wait()` hands the callback the raw string only when it is valid JSON. Both
   ends here exchange one JSON string, so `getBody()` returns what the producer
   built.
6. **Never `exit()` in the worker.** Return from `start()` and let
   `WorkerBase::startWorker()` end the process; it also counts crashes, so a
   crash-looping module gets disabled instead of respawned forever.

## Files written at run time

All under `<logsDir>/ModuleExampleWorker/`
(`/storage/usbdisk1/mikopbx/log/ModuleExampleWorker/` on a station):

| File | Content |
|------|---------|
| `worker.log` | One line per event: start, done, retry, poison, signal, stop. |
| `results/<id>.json` | Result of each processed job; also the idempotency marker. |
| `poison.jsonl` | One JSON line per job given up, with `reason` and `last_error`. |

Uninstall drains ready jobs from the tube but keeps the logs directory.

## How to prove it works

Run as root on the station (or in the `mikopbx` container) with the module
installed and enabled. `Q` is a shortcut:

```bash
M=/storage/usbdisk1/mikopbx/custom_modules/ModuleExampleWorker
L=/storage/usbdisk1/mikopbx/log/ModuleExampleWorker
Q="php -f $M/bin/queue.php"
W='Modules\ModuleExampleWorker\Lib\WorkerExampleWorkerMain'
pid() { ps -A -o pid,args | grep "[W]orkerExampleWorkerMain" | awk '{print $1}'; }
```

1. **The worker runs under the supervisor.** Right after enable:
   `pid` prints one PID, and `tail $L/worker.log` shows `worker started`.
2. **9 jobs done, 1 poisoned after 3 attempts.**
   ```bash
   $Q purge
   $Q enqueue --count=9 >/dev/null; $Q enqueue --fail
   sleep 10; $Q stats
   # tube ...: ready=0 reserved=0 delayed=0 ...   processed=9 poisoned=1
   grep retry $L/worker.log | tail -2   # retry #2 in 2s, retry #3 in 4s
   $Q poison                            # attempt 3, reason "failed 3 attempts"
   ```
3. **Graceful SIGTERM finishes the current job.**
   ```bash
   $Q enqueue --sleep=4; sleep 1; kill -TERM $(pid); sleep 5
   tail -3 $L/worker.log
   # SIGTERM while job ... is running: finishing it first
   # job ...: done on attempt 1
   # worker stopped cleanly
   ```
4. **Jobs wait while the worker is down; the supervisor brings it back.**
   ```bash
   $Q enqueue --count=3 >/dev/null; $Q stats   # ready=3, watching=0
   sleep 65; $Q stats                          # ready=0, processed +3
   ```
5. **SIGKILL in the middle of a job loses nothing.**
   ```bash
   ID=$($Q enqueue --sleep=4); sleep 1; kill -9 $(pid); sleep 1
   $Q stats                     # ready=1: beanstalkd returned the job
   sleep 65; grep "$ID" $L/worker.log   # done on attempt 1 by the new PID
   ```
6. **Duplicate delivery is skipped.** Publish a job with an id that already
   has a result:
   ```bash
   cd /tmp && php -r 'require_once "Globals.php";
     Modules\ModuleExampleWorker\Lib\ExampleWorkerQueue::publish(
       ["id" => "'"$ID"'", "attempt" => 1, "payload" => [], "enqueued_at" => time(), "last_error" => ""]);'
   sleep 3; tail -1 $L/worker.log   # already processed, duplicate delivery skipped
   ```
7. **Replay of poisoned jobs.** `$Q replay` re-enqueues them with `attempt=1`;
   the `--fail` job fails 3 more times and comes back to `poison.jsonl`.
8. **Disable stops the worker and it stays stopped.** Disable the module, wait
   70 s: `pid` prints nothing. A manual
   `php -f $M/Lib/WorkerExampleWorkerMain.php start` logs
   `module is disabled, worker exits without consuming`.
9. Clean up: `$Q purge`, then uninstall the module.

## What cannot be proved in a container

Nothing in this module needs a phone or a browser; all of the above was run in
the `mikopbx` Docker container (MikoPBX 2026.3.40). Not covered:

- a real station reboot (jobs sit in beanstalkd memory; a reboot loses queued
  jobs; persist them yourself if that matters);
- releases older than 2026.3.40 — `module.json` says 2025.1.1 because the APIs
  used (`WorkerBase::startWorker()`, `signalHandler()`, `BeanstalkClient`,
  `PbxExtensionUtils::isEnabled()`) exist there, but the module was not run on
  it.
