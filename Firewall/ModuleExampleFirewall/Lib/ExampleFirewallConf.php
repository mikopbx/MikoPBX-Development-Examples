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

use MikoPBX\Common\Models\Fail2BanRules;
use MikoPBX\Modules\Config\ConfigClass;

/**
 * Class ExampleFirewallConf
 *
 * The ConfigClass of the firewall / fail2ban example. Three hooks, no workers,
 * no UI, no database of its own:
 *
 *   getDefaultFirewallRules()  open tcp/45080 and udp/45081 in the PBX firewall
 *   generateFail2BanJails()    the jail   /etc/fail2ban/jail.d/pbx_module_example_firewall.conf
 *   generateFail2BanFilters()  the filter /etc/fail2ban/filter.d/module_example_firewall.conf
 *
 * WHAT THE MODULE DOES NOT DO — and why that is the lesson:
 *   It never runs iptables, never writes to /etc/fail2ban and never restarts
 *   fail2ban. It only DESCRIBES rules; the core owns applying them:
 *     - PbxExtensionState::enableFirewallSettings() turns the description into
 *       rows of m_FirewallRules (one row per rule per network filter) when the
 *       module is enabled, and disableFirewallSettings() deletes them on
 *       disable, saving the admin's choices into the PbxSettings key
 *       "ModuleExampleFirewallFirewallSettings" first.
 *     - IptablesConf builds iptables from m_FirewallRules — and does nothing
 *       when the PBX firewall is off (PBXFirewallEnabled = 0) or when the
 *       system cannot manage iptables at all (Docker: canManageFirewall() is
 *       false).
 *     - Fail2BanConf deletes every pbx_*.conf jail and module_*.conf filter,
 *       then writes them again from the hooks of ENABLED modules only. That is
 *       how both files disappear when the module is disabled. When fail2ban is
 *       off (PBXFail2BanEnabled = 0) it is not touched at all.
 *   A module that calls iptables or fail2ban-client itself breaks exactly
 *   these guarantees: its rules survive "firewall off", survive disabling the
 *   module, and are lost on the next core reload anyway.
 *
 * NAMES ARE DERIVED, NOT CHOSEN:
 *   The core names the files from the module id: Text::uncamelize(
 *   'ModuleExampleFirewall', '_') = 'module_example_firewall'. The jail file is
 *   'pbx_' . that . '.conf', the filter file is that . '.conf'. Hence the jail
 *   below must say "filter = module_example_firewall" — any other filter name
 *   points to a file that does not exist and fail2ban drops the jail.
 *
 * @see \MikoPBX\Modules\PbxExtensionState::enableFirewallSettings()
 * @see \MikoPBX\Common\Models\FirewallRules::getDefaultRules()
 * @see \MikoPBX\Core\System\Configs\Fail2BanConf::generateModulesJailsLocal()
 * @see \MikoPBX\Core\System\Configs\Fail2BanConf::generateModulesFilters()
 *
 * @package Modules\ModuleExampleFirewall\Lib
 */
class ExampleFirewallConf extends ConfigClass
{
    public const TCP_PORT = 45080;
    public const UDP_PORT = 45081;

    /** Section name in jail.d; also the name for `fail2ban-client status <jail>`. */
    public const JAIL_NAME = 'module_example_firewall';

    /** Must equal the filter file name the core writes, without ".conf". */
    public const FILTER_NAME = 'module_example_firewall';

    /**
     * Describe the ports this module needs open.
     *
     * FORMAT (read by FirewallRules::getDefaultRules() and
     * PbxExtensionState::enableFirewallSettings()):
     *   [ <category> => [
     *       'rules'     => [ [name, protocol, portfrom, portto], ... ],
     *       'action'    => 'allow' | 'block',   // default for every network filter
     *       'shortName' => label in Network → Firewall when no translation exists,
     *   ] ]
     *
     * TRAPS:
     *   - ONE category per module. enableFirewallSettings() reads only the
     *     first key (key($defaultRules)); a second category is shown in the UI
     *     but never gets rows in m_FirewallRules.
     *   - The category is stored upper-cased (MODULEEXAMPLEFIREWALL). The UI
     *     label is the translation key 'fw_' . strtolower(category) .
     *     'Description', see Messages/*.php.
     *   - 'name' is also stored as portFromKey/portToKey. Never use a PbxSettings
     *     port key there (SIPPort, WEBPort, ...): IptablesConf::updateFirewallRules()
     *     would overwrite your port with that setting's value.
     *   - Rows are created for every network filter that exists at enable time.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getDefaultFirewallRules(): array
    {
        return [
            'ModuleExampleFirewall' => [
                'rules'     => [
                    [
                        'name'     => 'ModuleExampleFirewallTcp',
                        'protocol' => 'tcp',
                        'portfrom' => self::TCP_PORT,
                        'portto'   => self::TCP_PORT,
                    ],
                    [
                        'name'     => 'ModuleExampleFirewallUdp',
                        'protocol' => 'udp',
                        'portfrom' => self::UDP_PORT,
                        'portto'   => self::UDP_PORT,
                    ],
                ],
                'action'    => 'allow',
                'shortName' => 'Example firewall module',
            ],
        ];
    }

    /**
     * Return the jail; the core writes it to jail.d/pbx_module_example_firewall.conf.
     *
     * WHEN THE CORE CALLS IT:
     *   - Fail2BanConf::generateModulesJailsLocal(), on every fail2ban start or
     *     reload, for enabled modules only;
     *   - ReloadModuleStateAction::handleModuleConfigChanges() whenever the
     *     module is enabled or disabled, just to check the result is not empty
     *     and schedule a fail2ban reload. That call happens for a DISABLED
     *     module too, so this method must not have side effects that assume the
     *     module is on. Creating an empty log file is harmless, so it is fine.
     *
     * Returning '' means "no jail". Returning '#' asks the core for a default
     * jail on the system log with an iptables-allports action — not what we
     * want, because our failures are in our own log.
     *
     * ACTION: miko-iptables-multiport-all is the core's own action
     * (Fail2BanConf::generateActions()). On a bare-metal / VM PBX it adds
     * iptables DROP rules for the listed ports; in Docker, where iptables is
     * managed by the host, the core points the same action name at an Asterisk
     * ACL ban instead. Reusing it keeps the module correct in both places.
     *
     * The ban parameters follow the admin's settings in
     * Network → Fail2ban (m_Fail2BanRules, id = 1), like the core jails do.
     */
    public function generateFail2BanJails(): string
    {
        ExampleFirewallAuthLog::ensureLogFile();

        $maxRetry = 5;
        $findTime = 600;
        $banTime  = 3600;
        // Column names in PHQL conditions always go in [...]; values are bound.
        $settings = Fail2BanRules::findFirst([
            'conditions' => '[id] = :id:',
            'bind'       => ['id' => 1],
        ]);
        if ($settings !== null) {
            $maxRetry = (int)$settings->maxretry ?: $maxRetry;
            $findTime = (int)$settings->findtime ?: $findTime;
            $banTime  = (int)$settings->bantime ?: $banTime;
        }

        $ports   = self::TCP_PORT . ',' . self::UDP_PORT;
        $logPath = ExampleFirewallAuthLog::getLogFile();

        return '[' . self::JAIL_NAME . ']' . PHP_EOL
            . 'enabled = true' . PHP_EOL
            . 'filter = ' . self::FILTER_NAME . PHP_EOL
            . "logpath = $logPath" . PHP_EOL
            . 'logencoding = utf-8' . PHP_EOL
            . "maxretry = $maxRetry" . PHP_EOL
            . "findtime = $findTime" . PHP_EOL
            . "bantime = $banTime" . PHP_EOL
            . "action = miko-iptables-multiport-all[name=ModuleExampleFirewall, port=\"$ports\"]" . PHP_EOL;
    }

    /**
     * Return the filter; the core writes it to filter.d/module_example_firewall.conf.
     *
     * ConfigClass has no default for this hook (only the constant
     * SystemConfigInterface::GENERATE_FAIL2BAN_FILTERS exists), so the method
     * is declared here from scratch. The core puts the returned string into the
     * file verbatim.
     *
     * The regex matches the line ExampleFirewallAuthLog::logFailure() writes:
     *   2026-12-16 18:30:00 ModuleExampleFirewall: auth failed from 203.0.113.77
     * fail2ban cuts the timestamp off before it applies failregex. <ADDR>
     * matches an IPv4/IPv6 address only; <HOST> would also accept host names
     * and make fail2ban resolve them through DNS.
     */
    public function generateFail2BanFilters(): string
    {
        return '[Definition]' . PHP_EOL
            . 'failregex = ^\s*ModuleExampleFirewall: auth failed from <ADDR>\s*$' . PHP_EOL
            . 'ignoreregex =' . PHP_EOL;
    }
}
