# ModuleExampleIntegration

Reference example: **react to call events and push them to an external system.**

A resident AMI worker subscribes to Asterisk call events, correlates them into
`call.started` / `call.ended` facts, and delivers each one as JSON to

1. a **local JSON-lines file** (always, if a path is configured), and
2. an **HTTP webhook** (optional — skipped, with a log line, when no URL is set).

Requires MikoPBX **2025.1.1** or newer.

## What to read, in this order

| File | What it teaches |
|---|---|
| `Lib/WorkerExampleIntegrationAMI.php` | Subscribing to AMI events, the supervisor ping path, correlating legs into one call, bounding an in-memory map |
| `Lib/ExampleIntegrationConf.php` | Why `CHECK_BY_AMI` and not the other three supervision modes; enable/disable hooks; the module REST endpoint |
| `Lib/WebhookSender.php` | Outbound HTTP with a hard time budget, URL allow-listing, secret redaction |
| `Models/ModuleExampleIntegration.php` | Phalcon model typing rules that bite (untyped `$id`, `?string $x = ''`) |
| `Setup/PbxExtensionSetup.php` | Seeding a usable default without clobbering settings on upgrade |
| `App/Controllers/…Controller.php`, `public/assets/js/src/…-index.js` | Settings form, server-side validation, the **Send a test event** button |

## The three traps this example is built around

**1. The ping must reach a handler, or the worker thrashes.**
`CHECK_BY_AMI` proves liveness by sending `Action: UserEvent, UserEvent: Ping<WorkerClass>`
and waiting up to 5 s for a Pong. Two things must both hold:
the `Filter` whitelist must include `UserEvent: <pingTube>` (adding *any* Add filter
turns the connection into a whitelist), and a registered handler must see the event.
Miss either and the supervisor restarts the worker roughly once a minute, forever,
with nothing in the logs to explain it. `php -l` cannot catch this.

Two more ways to break the same path, both handled in the worker:

* After an AMI disconnect `Util::getAstManager()` returns a **new**
  `AsteriskManager` instance. Filters *and* handlers belong to the old one, so
  both are applied again (`subscribe()`), not only the filters.
* `WorkerBase::replyOnPingRequest()` reads `$parameters['UserEvent']` without a
  check. Call it for a `Hangup` and every call event logs
  `Ping reply failed: Undefined array key "UserEvent"`. Call it only for
  `Event: UserEvent`.

**2. `addEventHandler()` takes `array|string`, never a closure.**
A closure raises a `TypeError`. The two accepted forms are also invoked with
different arity — array handlers get **one** argument, string handlers get **four**.
The single-parameter `onAmiEvent(array $parameters)` signature is correct only
because the handler is registered as `[$this, 'onAmiEvent']`.

**3. A blocking webhook restarts your worker.**
While curl waits, the AMI socket is not being read and the ping goes unanswered.
One missed ping is enough. The budget here is 1 s connect / 3 s total, against a
5 s ping window (the supervisor pings every 60 s). A production integration would queue the payload instead of
POSTing from the event loop.

## Configuration

Web interface → **Modules → Call events integration example**:

| Field | Meaning |
|---|---|
| Deliver events over HTTP | Master switch for the webhook leg |
| Webhook URL | `http://` or `https://` only. **Empty is valid** — the module logs once and skips HTTP |
| Bearer token | Sent as `Authorization: Bearer …`. Never logged |
| Local sink file | Absolute path; one JSON object per line is appended |

Saved settings reach the running worker within 5 s (it re-reads them), so no
restart is needed and calls in progress are not lost. The URL and the sink path
are validated on the server: only `http`/`https`, and an absolute `.jsonl`
path without `..` (the sink is written by root).

The installer seeds the *Local sink file* setting with
`<logsDir>/ModuleExampleIntegration/webhook-sink.jsonl`
(`/storage/usbdisk1/mikopbx/log/...` on a real install); the file itself is
created on the first event. So a fresh install is demonstrable with no external
server at all.

## How to verify it works

### Step 0 — install and enable

Upload the module, enable it, and confirm the worker is alive:

```sh
ps -A -o args | grep WorkerExampleIntegrationAMI
```

Watch the sink from a second SSH session:

```sh
tail -f /storage/usbdisk1/mikopbx/log/ModuleExampleIntegration/webhook-sink.jsonl
```

### Step 1 — prove the transport (no phone needed)

Press **Send a test event** on the module page, or call the REST action directly:

```sh
curl -X POST http://127.0.0.1/pbxcore/api/modules/ModuleExampleIntegration/testWebhook
```

(Run it in the PBX shell: requests from `127.0.0.1` need no token. From another
machine add `Authorization: Bearer <JWT>`.) The response reports each leg:

```json
{"result":true,"data":{"sink":"written to /storage/usbdisk1/mikopbx/log/ModuleExampleIntegration/webhook-sink.jsonl","http":"skipped: webhook disabled"}, ...}
```

A line with `"event":"test"` appears in the sink immediately. This proves
delivery, the URL and the token — it does **not** prove the AMI subscription.

If you call it in the first seconds after enabling the module you may get
`Unknown action - testWebhook in …PbxExtensionsProcessor`: the core API worker
still has the old module list. Repeat in ~20 s.

### Step 2 — prove the AMI subscription (the real test)

Place a call **between two internal extensions** — e.g. from `201` dial `202`,
let it ring, answer, talk for a few seconds, hang up.

Two lines must appear in the sink, in this order:

```json
{"event":"call.started","timestamp":"2025-08-01T12:00:00+03:00","call_id":"mikopbx-1754040000.15","from":"201","to":"202","channel":"PJSIP/201-00000010","dest_channel":"PJSIP/202-00000011","pbx_name":"MikoPBX"}
{"event":"call.ended","timestamp":"2025-08-01T12:00:09+03:00","call_id":"mikopbx-1754040000.15","from":"201","to":"202","channel":"PJSIP/201-00000010","duration_seconds":9,"dial_status":"ANSWER","hangup_cause":16,"hangup_cause_txt":"Normal Clearing","pbx_name":"MikoPBX"}
```

What proves it is correct:

* **exactly one** `call.started` and **one** `call.ended` — not one per channel leg;
* both carry the **same `call_id`** (Asterisk's `Linkedid`);
* `from` / `to` are the two extensions you used;
* `duration_seconds` roughly matches the call from the first ring to the hang-up;
* `dial_status` is `ANSWER` for an answered call. Let it ring out, reject it or
  hang up while ringing and you get `NOANSWER`, `BUSY` or `CANCEL` — that is the
  field a CRM should use to log a missed call;
* `hangup_cause` / `hangup_cause_txt` come from the originating channel's
  `Hangup` event: `16` / `Normal Clearing` for a normal hang-up. For unanswered
  calls the value depends on the channel driver (a `Local` channel reports `0` /
  `Unknown`), so do not use it alone to detect a missed call.

`to` is the `Exten` of the calling channel at the moment it ran `Dial()` — on
MikoPBX that is the dialed number (`[internal-users]`, `_X!`). `DestCallerIDNum`
is **not** the callee: Asterisk copies the caller's number onto the new channel.

### Step 2b — the same without a phone (Local channels)

This reproduces the AMI side of Step 2 in a container or on a PBX with no
registered phones. The dialplan below lives only in Asterisk's memory and
disappears on the next dialplan reload — enabling or upgrading a module reloads
it, so add it after Step 0. `channel originate` is not available
on MikoPBX (`res_clioriginate` is not loaded), so the call is placed with the AMI
`Originate` action through the core connection.

```sh
asterisk -rx 'dialplan add extension 202,1,Set(CALLERID(num)=201) into exint-a'
asterisk -rx 'dialplan add extension 202,2,Dial(Local/202@exint-b,10) into exint-a'
asterisk -rx 'dialplan add extension 203,1,Set(CALLERID(num)=201) into exint-a'
asterisk -rx 'dialplan add extension 203,2,Dial(Local/203@exint-b,3) into exint-a'
asterisk -rx 'dialplan add extension 202,1,Answer() into exint-b'
asterisk -rx 'dialplan add extension 202,2,Wait(4) into exint-b'
asterisk -rx 'dialplan add extension 202,3,Hangup() into exint-b'
asterisk -rx 'dialplan add extension 203,1,Wait(15) into exint-b'

cat > /tmp/originate.php <<'PHP'
<?php
require_once 'Globals.php';
$am = MikoPBX\Core\System\Util::getAstManager('off');
print_r($am->sendRequestTimeout('Originate', [
    'Channel' => $argv[1], 'Application' => 'Wait', 'Data' => '8', 'Async' => 'true',
]));
PHP
php /tmp/originate.php Local/202@exint-a   # answered: 201 -> 202
php /tmp/originate.php Local/203@exint-a   # rings 3 s, nobody answers
```

Expected in the sink (Linkedid values differ):

```json
{"event":"call.started",...,"call_id":"mikopbx-1797435180.4","from":"201","to":"202","channel":"Local/202@exint-a-00000002;2","dest_channel":"Local/202@exint-b-00000003;1",...}
{"event":"call.ended",...,"call_id":"mikopbx-1797435180.4","from":"201","to":"202",...,"duration_seconds":5,"dial_status":"ANSWER","hangup_cause":16,"hangup_cause_txt":"Normal Clearing",...}
{"event":"call.started",...,"call_id":"mikopbx-1797435189.8","from":"201","to":"203",...}
{"event":"call.ended",...,"call_id":"mikopbx-1797435189.8","from":"201","to":"203",...,"duration_seconds":3,"dial_status":"NOANSWER","hangup_cause":0,"hangup_cause_txt":"Unknown",...}
```

Four channels take part in each of these calls (two halves of two Local
channels), yet there is exactly one `call.started` and one `call.ended`.
Clean up with `asterisk -rx 'dialplan remove context exint-a'` and the same for
`exint-b`.

### Step 3 — prove the HTTP leg without owning a server

Run a one-shot loopback listener on the PBX, set the webhook URL to it, and place
another call:

```sh
# terminal 1 — a throwaway HTTP sink on loopback. Port 8088 is taken by
# Asterisk's own HTTP server on MikoPBX, so use another one. `nc` is not on
# PATH, but BusyBox ships it (GNU netcat would want `nc -l 18088`):
busybox nc -l -p 18088

# module page: Webhook URL = http://127.0.0.1:18088/hook  → Save
```

The listener prints the raw `POST /hook HTTP/1.1` request with the headers
(including `Authorization: Bearer …`) and the JSON body — proof of the exact
bytes that would reach a real CRM. (BusyBox `nc` closes the connection without
an answer, so the module logs `Empty reply from server`; a listener that keeps
the connection open hits the 3 s budget: `Operation timed out after 3000
milliseconds`. Both are the budget working, not a failure of the module.) If you prefer Python, which
MikoPBX also ships:

```sh
python3 -c 'import socket;s=socket.socket();s.bind(("127.0.0.1",18088));s.listen(1);c,_=s.accept();print(c.recv(8192).decode())'
```

### Failure modes worth triggering on purpose

| Do this | Expected behaviour |
|---|---|
| Clear the webhook URL | Sink keeps filling; one `LOG_INFO` per 5 min, never an error. The default `core.logsLevel` is 4 (warning), so this line is not in the system log unless the level is raised |
| Point the URL at a black hole (`http://192.0.2.1/x`) | `Connection timed out after 1000 milliseconds` (the 1 s connect budget), `LOG_WARNING`, worker survives, next call still delivered |
| Set the URL to `file:///etc/passwd` | Refused before curl is touched; `LOG_WARNING` naming the scheme |
| Put a token in the query string | The log shows `?<redacted>`, never the token |

Warnings are written to the system log (`/storage/usbdisk1/mikopbx/log/system/messages`)
with the suffix `on ModuleExampleIntegration`.

## What cannot be checked without a phone or a browser

* A real SIP call between two phones (Step 2) and the `hangup_cause` / `dial_status`
  values for BUSY and a caller who hangs up while ringing — Step 2b covers only
  the answered and the no-answer case on Local channels.
* The settings page itself: saving the form, the browser-side validation and the
  **Send a test event** button.

## What this example deliberately does not do

* **No retries, no queue.** Delivery is best-effort and synchronous. Once
  delivery must be guaranteed, hand the payload to a Beanstalk/Redis queue and do
  the HTTP in a second worker with back-off.
* **No AMI account of its own.** It borrows the core connection via
  `Util::getAstManager()` and narrows it with a runtime `Filter`, so nothing in
  `manager.conf` changes. A module that *does* contribute a `manager.conf`
  section applies it with `ManagerConf::reload()` — not the deprecated
  `System::invokeActions()`.
* **No billing-grade accuracy.** MikoPBX's own CDR pipeline consumes
  `UserEvent: CdrConnector` from the dialplan, which is more precise than raw
  `DialBegin` / `Hangup`. Raw AMI is used here because it is the general
  mechanism this example exists to teach.
