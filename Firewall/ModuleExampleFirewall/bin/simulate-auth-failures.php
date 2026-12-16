<?php

declare(strict_types=1);

/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2026 Alexey Portnov and Nikolay Beketov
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
 * simulate-auth-failures.php — write N "auth failed" lines for one address.
 *
 * Stands in for the service a real module would run on tcp/45080 / udp/45081,
 * so the jail can be tested without that service:
 *
 *   php -f bin/simulate-auth-failures.php 203.0.113.77 5
 *
 * Use an address from a documentation range (192.0.2.0/24, 198.51.100.0/24,
 * 203.0.113.0/24). On a PBX with fail2ban on, enough lines get that address
 * BANNED — never pass your own workstation's address.
 */

// Bootstraps the MikoPBX CLI environment (DI container + autoloader).
require_once 'Globals.php';

use Modules\ModuleExampleFirewall\Lib\ExampleFirewallAuthLog;

$ip    = $argv[1] ?? '';
$count = max(1, (int)($argv[2] ?? 5));

for ($i = 0; $i < $count; $i++) {
    if (!ExampleFirewallAuthLog::logFailure($ip)) {
        fwrite(STDERR, "Not a valid IP address: '$ip'" . PHP_EOL);
        exit(1);
    }
}

echo "Wrote $count line(s) to " . ExampleFirewallAuthLog::getLogFile() . PHP_EOL;
