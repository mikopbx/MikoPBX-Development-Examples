# ModuleExampleFirewall — opening ports and adding a fail2ban jail from a module

A reference module for MikoPBX developers. It shows how a module asks the PBX
to open its own ports and how it protects them with fail2ban, **without ever
running iptables or touching `/etc/fail2ban` itself**. The module only
describes what it needs; the core applies it, removes it, and respects the
admin's "firewall off" / "fail2ban off" switches.

What the module does once it is enabled:

| What | Where |
|------|-------|
| Opens tcp/45080 and udp/45081 | 2 rows in `m_FirewallRules` per network filter, category `MODULEEXAMPLEFIREWALL`; a switch in **Network → Firewall** for every network filter |
| fail2ban jail `module_example_firewall` | `/etc/fail2ban/jail.d/pbx_module_example_firewall.conf` |
| fail2ban filter for `auth failed from <ip>` | `/etc/fail2ban/filter.d/module_example_firewall.conf` |
| Log the jail watches | `<logsDir>/ModuleExampleFirewall/auth.log` (`/storage/usbdisk1/mikopbx/log/...` on a real install) |

On disable the rows are deleted, both fail2ban files disappear, and the
admin's per-network choices are saved so that they come back on the next
enable.

## What to read, in order

1. `Lib/ExampleFirewallConf.php` — the three hooks. The class comment explains
   what the core does with each of them.
2. `Lib/ExampleFirewallAuthLog.php` — the log format the filter has to match,
   and why the address is validated before it is written.
3. `Setup/PbxExtensionSetup.php` — the one cleanup the core does not do for you.
4. `Messages/en.php` — the translation keys the core and the firewall page read.
5. `bin/simulate-auth-failures.php` — writes test lines in place of a real service.

## The hooks

| Hook | Called by the core | What the module returns |
|------|--------------------|-------------------------|
| `getDefaultFirewallRules(): array` | `PbxExtensionState::enableFirewallSettings()` on enable / `disableFirewallSettings()` on disable; `FirewallRules::getDefaultRules()` for the firewall page | One category with two rules, default action `allow` |
| `generateFail2BanJails(): string` | `Fail2BanConf::generateModulesJailsLocal()` on every fail2ban start/reload, enabled modules only | Jail text; the core writes it to `jail.d/pbx_<uncamelized id>.conf` |
| `generateFail2BanFilters(): string` | `Fail2BanConf::generateModulesFilters()`, enabled modules only | Filter text; the core writes it to `filter.d/<uncamelized id>.conf` |

`generateFail2BanFilters()` has no default body in `ConfigClass` (only the
constant `SystemConfigInterface::GENERATE_FAIL2BAN_FILTERS` exists), so the
module declares it from scratch.

## Traps this example shows

- **Do not run iptables or fail2ban-client from a module.** Rules you add by
  hand survive "firewall off", survive disabling the module, and are wiped by
  the next core reload anyway. Describe the rules, let the core apply them.
  If you really need custom iptables (ipset, GeoIP), use `onAfterIptablesReload()`:
  the core calls it only when it manages the firewall.
- **One firewall category per module.** `enableFirewallSettings()` reads only
  the first key of the array. A second category shows up on the firewall page
  but never gets rows.
- **Rule `name` must not be a PbxSettings port key** (`SIPPort`, `WEBPort`, …).
  It is stored as `portFromKey`/`portToKey`, and `IptablesConf::updateFirewallRules()`
  overwrites the port of every row whose key is one of those settings.
- **File names are derived from the module id.** `Text::uncamelize('ModuleExampleFirewall', '_')`
  gives `module_example_firewall`: the jail file is `pbx_module_example_firewall.conf`,
  the filter file is `module_example_firewall.conf`, so the jail must say
  `filter = module_example_firewall`. Any other filter name points to a file
  that does not exist.
- **The jail's log file must exist before fail2ban loads the jail**, otherwise
  fail2ban drops the jail ("Have not found any log file"). The jail hook
  creates an empty `auth.log`.
- **The jail hook runs for a disabled module too.** On every enable/disable the
  core calls `generateFail2BanJails()` on the module's config class just to see
  whether a fail2ban reload is needed. Keep the hook free of side effects that
  assume the module is on.
- **Validate what goes into the watched log.** fail2ban bans whatever address
  the regex captures. If a service logs an unchecked user name, an attacker can
  write `auth failed from <admin's IP>` into it and get the admin banned.
  `logFailure()` refuses anything that is not an IP; the filter uses `<ADDR>`,
  not `<HOST>`, so fail2ban never resolves names through DNS.
- **Reuse the core's ban action.** `miko-iptables-multiport-all` adds iptables
  rules on a bare-metal/VM PBX and becomes an Asterisk ACL ban in Docker, where
  the host owns iptables. The jail also takes `maxretry`/`findtime`/`bantime`
  from **Network → Fail2ban**, like the core jails.
- **The core never deletes `<ModuleID>FirewallSettings`.** That PbxSettings key
  holds the admin's per-network choices while the module is disabled. Without
  the override in `Setup/PbxExtensionSetup.php` it would stay after the module
  is removed and silently restore old bans on a reinstall months later. Keep it
  when `keepSettings` is true: the core uninstalls with `keepSettings = true`
  when it updates a module.
- **`mo_<ModuleID>` yes, `mo_Module<ID>` no.** The core reads `mo_ModuleExampleFirewall`
  (`ModulesModelsBase::getRepresent()`); the label of the switch on the firewall
  page is `fw_moduleexamplefirewallDescription` (`fw_` + category in lower case + `Description`).
- **PHQL column names go in `[...]`** with bound values:
  `'conditions' => '[key] = :key:'`.

## How to prove it works

Commands run on the PBX (SSH, or `docker exec -it mikopbx sh` for a container).
`$DB` is `/cf/conf/mikopbx.db`, `$LOG` is `/storage/usbdisk1/mikopbx/log/ModuleExampleFirewall/auth.log`.
After an enable or disable, fail2ban is reloaded by the `WorkerModelsEvents`
worker; give it up to a minute.

1. Install and enable the module (admin UI, or REST v3 — see
   `module-developement/module-installer.md` in DevelopementDocs).
2. Two rows per network filter:
   ```sh
   sqlite3 $DB "select networkfilterid,protocol,portfrom,action from m_FirewallRules where category='MODULEEXAMPLEFIREWALL'"
   ```
3. The jail and the filter exist and the jail is running:
   ```sh
   cat /etc/fail2ban/jail.d/pbx_module_example_firewall.conf /etc/fail2ban/filter.d/module_example_firewall.conf
   fail2ban-client status module_example_firewall
   ```
4. The filter matches the log format — expect `5 matched`:
   ```sh
   php -f /storage/usbdisk1/mikopbx/custom_modules/ModuleExampleFirewall/bin/simulate-auth-failures.php 203.0.113.77 5
   fail2ban-regex $LOG /etc/fail2ban/filter.d/module_example_firewall.conf | grep '^Lines'
   ```
   A non-IP argument is refused (`exit 1`), so nothing else reaches the log.
5. A ban for a subnet survives disable → enable. In **Network → Firewall**
   add (or open) a network filter, switch the module's ports off for it and
   save. The rows of that filter get `action = block`. Disable the module: the
   rows are gone and the choice is saved:
   ```sh
   sqlite3 $DB "select value from m_PbxSettings where key='ModuleExampleFirewallFirewallSettings'"
   # {"4":"allow","5":"block"}
   ```
   Enable it again: the rows come back with `block` for that filter, and the
   PbxSettings key is consumed.
6. Disable: no rows, and within a minute both fail2ban files are gone.
7. Uninstall without keeping settings: the `ModuleExampleFirewallFirewallSettings`
   key is gone too.

## Verifying on a live PBX

A Docker container cannot check the iptables part: there `canManageFirewall()`
is false, the core never touches iptables, and the module's ports are only rows
in the database. Run this on a VM or bare-metal PBX with **Network → Firewall**
and **Fail2ban** both on. Keep a second way in (console or hypervisor)
before you enable the firewall: a wrong rule can lock you out.

1. Enable the module. `iptables -S INPUT` shows ACCEPT rules for tcp/45080 and
   udp/45081 (one per network filter where the module's switch is on).
2. `fail2ban-client status module_example_firewall` answers; both files from
   step 3 above exist.
3. Optional: write 5 failures for `203.0.113.77` (step 4 above), then
   `fail2ban-regex` finds 5 matches. With **Max retry** at 5 or less the
   address appears in `fail2ban-client status module_example_firewall` and in
   `iptables -S f2b-ModuleExampleFirewall`.
4. Disable the module: no `MODULEEXAMPLEFIREWALL` rows, no ACCEPT rules for
   45080/45081 in `iptables -S INPUT`, both fail2ban files deleted.
5. Block the module's ports for one subnet, disable and enable the module: the
   subnet is still blocked (step 5 above, plus `iptables -S INPUT` has no ACCEPT
   for that subnet).
6. Switch the PBX firewall off (`PBXFirewallEnabled = 0`): enabling or disabling
   the module adds no iptables rules — only the database rows change.

## Files

| File | Role |
|------|------|
| `module.json` | Module metadata |
| `Lib/ExampleFirewallConf.php` | ConfigClass: firewall rules, fail2ban jail and filter |
| `Lib/ExampleFirewallAuthLog.php` | The watched log: path, format, validation |
| `Setup/PbxExtensionSetup.php` | Removes the firewall snapshot on a real uninstall |
| `bin/simulate-auth-failures.php` | Writes test "auth failed" lines |
| `Messages/{en,ru}.php` | Translations |
