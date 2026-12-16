# Firewall and fail2ban Examples

Examples of modules that open their own network ports and protect them with
fail2ban.

## How a module talks to the firewall

A module never runs iptables or fail2ban commands. It implements hooks on its
ConfigClass, and the core does the rest:

| Hook | What it gives the core |
|------|------------------------|
| `getDefaultFirewallRules()` | Ports to open. The core turns them into `m_FirewallRules` rows for every network filter on enable, deletes them on disable, and remembers the admin's per-network choices in between |
| `generateFail2BanJails()` | A jail; written to `/etc/fail2ban/jail.d/pbx_<module_id>.conf` |
| `generateFail2BanFilters()` | A filter; written to `/etc/fail2ban/filter.d/<module_id>.conf` |
| `onAfterIptablesReload()` | A place for custom iptables rules (ipset, GeoIP); called only when the core manages iptables |

The core skips iptables when the PBX firewall is off or when it cannot manage
iptables (Docker), and skips fail2ban when fail2ban is off. A module that goes
through these hooks gets that behaviour for free.

## Examples

### [ModuleExampleFirewall](ModuleExampleFirewall/)

Opens tcp/45080 and udp/45081, adds a fail2ban jail on the module's own log,
and keeps a subnet ban across disable → enable. The README lists the traps
(one category per module, derived file names, log injection, the snapshot the
core never deletes) and the commands that prove each part works, including the
iptables checks that need a live PBX.

## Related documentation

- [Module class hooks](https://github.com/mikopbx/DevelopementDocs/blob/master/module-developement/hooks-reference.md)
- [Recipes: firewall](https://github.com/mikopbx/DevelopementDocs/blob/master/module-developement/recipes.md)
