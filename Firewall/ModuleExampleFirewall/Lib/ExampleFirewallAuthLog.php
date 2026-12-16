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

namespace Modules\ModuleExampleFirewall\Lib;

use MikoPBX\Core\System\Directories;
use MikoPBX\Core\System\Util;

/**
 * Class ExampleFirewallAuthLog
 *
 * The module's authentication log — the file fail2ban watches.
 *
 * In a real module this would be written by the service that listens on the
 * opened ports (an HTTP API on tcp/45080, a UDP protocol on udp/45081, ...):
 * every rejected login appends one line. This example has no such service, so
 * bin/simulate-auth-failures.php writes the lines for you. The point is the
 * CONTRACT between three places that must agree on one format:
 *
 *   1. this class          writes  "<Y-m-d H:i:s> ModuleExampleFirewall: auth failed from <ip>"
 *   2. the filter          matches "auth failed from <ADDR>"   (ExampleFirewallConf::generateFail2BanFilters())
 *   3. the jail            reads   logpath = getLogFile()      (ExampleFirewallConf::generateFail2BanJails())
 *
 * Change one of them and fail2ban silently stops banning — always re-check with
 * `fail2ban-regex <log> <filter>` (see README, "How to prove it works").
 *
 * @package Modules\ModuleExampleFirewall\Lib
 */
class ExampleFirewallAuthLog
{
    public const MODULE_ID = 'ModuleExampleFirewall';

    /**
     * Directory of the module log: <logsDir>/ModuleExampleFirewall.
     *
     * Directories::getDir(CORE_LOGS_DIR) is the runtime logs root
     * (/storage/usbdisk1/mikopbx/log on a real install). Never hard-code it:
     * it differs between a disk install, a LiveCD and a Docker container.
     */
    public static function getLogDir(): string
    {
        return Directories::getDir(Directories::CORE_LOGS_DIR) . '/' . self::MODULE_ID;
    }

    /**
     * Absolute path of the log file the jail watches.
     */
    public static function getLogFile(): string
    {
        return self::getLogDir() . '/auth.log';
    }

    /**
     * Create the log directory and an empty log file if they are missing.
     *
     * WHY: fail2ban refuses to start a jail whose logpath does not exist
     * ("Have not found any log file for <jail> jail"). The jail is generated
     * as soon as the module is enabled — before anything has failed to log in
     * — so the file has to exist up front.
     */
    public static function ensureLogFile(): void
    {
        Util::mwMkdir(self::getLogDir());
        $file = self::getLogFile();
        if (!file_exists($file)) {
            touch($file);
        }
    }

    /**
     * Append one "auth failed" line for the given address.
     *
     * SECURITY: the address is validated before it reaches the log. fail2ban
     * bans whatever <ADDR> its regex captures, so writing unchecked client
     * input here is a log-injection hole: a crafted "user name" containing
     * "auth failed from 10.0.0.1" would make fail2ban ban an address the
     * attacker chose (for example, the administrator's).
     *
     * @param string $ip IPv4 or IPv6 address of the client that failed to log in.
     *
     * @return bool false if the address is not a valid IP.
     */
    public static function logFailure(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        self::ensureLogFile();
        $line = sprintf('%s %s: auth failed from %s%s', date('Y-m-d H:i:s'), self::MODULE_ID, $ip, PHP_EOL);

        return file_put_contents(self::getLogFile(), $line, FILE_APPEND | LOCK_EX) !== false;
    }
}
