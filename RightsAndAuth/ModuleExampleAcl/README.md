# ModuleExampleAcl — page and row access for ModuleUsersUI roles

A reference module for the MikoPBX access-control system. It shows how a module
plugs its admin-cabinet pages into the core ACL, how a limited role created by
**ModuleUsersUI** is granted one page and denied another, and how the page
then filters its *rows* by the caller's access group.

Requirements: [DevelopementDocs#7](https://github.com/mikopbx/DevelopementDocs/issues/7)
(ACL under a limited ModuleUsersUI user) and
[DevelopementDocs#12](https://github.com/mikopbx/DevelopementDocs/issues/12)
(PHQL column-name trap). Minimum MikoPBX: 2026.1 (JWT sessions).

## What it demonstrates

| Page | URL | Administrator | Role `UsersUIRoleID<id>` of the configured group |
|------|-----|---------------|-------------------------------------------------|
| Notes ("public") | `/admin-cabinet/module-example-acl/module-example-acl/index` | all three demo notes + link to the secret page | `[demo-public]` and `[demo-owned]` only, no link |
| Secret page | `/admin-cabinet/module-example-acl/secret-page/index` | settings form | **401**, also on a typed URL |
| Settings save (AJAX) | `POST /admin-cabinet/module-example-acl/secret-page/save` | saves | rejected, the row is not changed |

On the secret page the administrator enters the id of a ModuleUsersUI access
group. The role `UsersUIRoleID<id>` of that group gets the notes page. Empty
value: nobody but administrators.

Three demo notes are seeded on enable and re-pointed after every save:

| Marker | Owner (`access_group_id`) | Who sees it |
|--------|---------------------------|-------------|
| `[demo-public]` | `''` | everybody who can open the page |
| `[demo-owned]` | configured group id (`-1` until one is set) | that group and administrators |
| `[demo-secret]` | `-1` | administrators only |

## Read in this order

1. `Lib/ExampleAclConf.php` — the class comment lists five facts about the
   MikoPBX ACL; then `onAfterACLPrepared()` (grant/deny),
   `onGetControllerPermissions()` (UI hint for JavaScript),
   `applySettings()` (drop the ACL cache), `seedDemoNotes()`.
2. `App/Controllers/ModuleExampleAclController.php` — page level vs row level;
   `findVisibleNotes()` is the row filter.
3. `Lib/CurrentRole.php` — how a controller learns the caller's role
   (the same lookup SecurityPlugin does).
4. `App/Controllers/SecretPageController.php` — a protected page with no role
   check in it, and why the save drops the ACL cache synchronously.
5. `Models/ModuleExampleAclNote.php` — the `note_text` naming trap.
6. `App/Views/*`, `public/assets/js/src/module-example-acl-secret-page.js`
   (compiled to `public/assets/js/` with Babel).

## Traps this example makes visible

1. **The ACL component is the controller FQCN**, not the URL. A rule for
   `module-example-acl` is never consulted and the page stays denied silently.
2. **Default is DENY.** The secret page is denied by *not* granting it; there is
   no `deny()` call anywhere.
3. **The ACL is cached for 24 h.** Every change of rules must be followed by
   `AclProvider::clearCache()`. Do it synchronously where the change happens:
   `modelsEventChangeData()` is asynchronous, is not sent for a newly inserted
   row (`ModelsBase::processSettingsChanges()` needs a snapshot), and in our
   test on 2026.3.40 did not arrive for an update of the settings either.
4. **Localhost is an administrator.** `SecurityPlugin::beforeDispatch()` skips
   the ACL check when `REMOTE_ADDR` is `127.0.0.1`. A limited user's token sent
   from the PBX itself opens the secret page. **Never verify ACL from
   127.0.0.1** — see below. Note that `isAllowedAction()` still answers by the
   token's role, so on localhost the link to the secret page is hidden while the
   page itself opens: the two checks disagree only there.
5. **Hook order between modules is not defined.** `onAfterACLPrepared()` may run
   before ModuleUsersUI has registered the role; hence `isRole()` + `addRole()`.
6. **Page access is not row access.** The ACL lets the role open the notes page;
   which notes it sees is a bound query on `access_group_id` in the controller.
   The group id comes from the JWT, never from the request.
7. **PHQL keyword prefixes.** `note_text LIKE :m:` fails with
   `Column 'e_text' doesn't belong to any of the selected models`: PHQL reads
   the leading `not` as `NOT`. Write `[note_text]`; bracket every column name
   in `conditions`.
8. **A hidden button is not protection.** `canOpenSecretPage` only decides
   whether a link is drawn.

## How to prove it works

You need ModuleUsersUI and a machine **other than the PBX** to send requests
from. Do **not** test from `127.0.0.1` on the PBX (SSH session, `curl` inside a
container, browser on the PBX console): SecurityPlugin lets localhost through
without an ACL check, and both pages open for every role. With Docker Desktop on
macOS/Windows, requests to the published port arrive from the VM gateway
(`192.168.65.1`), not from `127.0.0.1`, so the host machine is a valid "other
machine"; the container's bridge IP is not reachable from a macOS host.

1. Install and enable ModuleUsersUI and this module.
2. ModuleUsersUI: create an access group (no rights needed) and a user in it
   with a password. Note the group id (from the URL of the group page, or
   `sqlite3 …/custom_modules/ModuleUsersUI/db/module.db "select id,name from m_ModuleUsersUI_AccessGroups"`).
3. As administrator open **Notes → Secret page**, enter the group id, save.
4. From another machine:

```bash
PBX=https://pbx.example.com
# log in as the limited user; the JWT payload carries "role":"UsersUIRoleID<id>"
TOKEN=$(curl -sk -X POST "$PBX/pbxcore/api/v3/auth:login" \
  --data-urlencode login=limited --data-urlencode 'password=...' -d rememberMe=false \
  | jq -r .data.accessToken)
A=(-H "Authorization: Bearer $TOKEN")

# notes page: 200, only [demo-public] and [demo-owned], no secret link
curl -sk "${A[@]}" "$PBX/admin-cabinet/module-example-acl/module-example-acl/index" \
  | grep -o 'demo-[a-z]*\]\|module-example-acl-secret-link' | sort -u

# secret page by direct URL: 401
curl -sk -o /dev/null -w '%{http_code}\n' "${A[@]}" \
  "$PBX/admin-cabinet/module-example-acl/secret-page/index"

# settings save: rejected, the stored group id does not change
curl -sk -o /dev/null -w '%{http_code}\n' "${A[@]}" -H 'X-Requested-With: XMLHttpRequest' \
  -X POST "$PBX/admin-cabinet/module-example-acl/secret-page/save" -d limited_group_id=5

# UI hint from onGetControllerPermissions(): custom.canOpenSecretPage = false
curl -sk -G "${A[@]}" -H 'X-Requested-With: XMLHttpRequest' "$PBX/admin-cabinet/acl/checkPermissions" \
  --data-urlencode 'controller=Modules\ModuleExampleAcl\App\Controllers\ModuleExampleAclController' | jq -c .data.custom
```

5. Cache invalidation: as administrator change the group id to another value —
   the limited user's next request to the notes page gets 401 at once; set it
   back — 200 again. Disable the module — 401; enable — 200.
6. The trap, on the PBX itself (expected to "fail"): the same token from
   `127.0.0.1` opens the secret page with HTTP 200.

```bash
curl -s -o /dev/null -w '%{http_code}\n' -H "Authorization: Bearer $TOKEN" \
  http://127.0.0.1/admin-cabinet/module-example-acl/secret-page/index   # 200
```

7. The PHQL trap: in `ModuleExampleAclNote::findFirst()` drop the brackets
   around `note_text` and enable the module — enabling fails with
   `Column 'e_text' doesn't belong to any of the selected models`.

Checked on MikoPBX 2026.3.40 (Docker, requests from the macOS host). Not
checked: a browser session of the limited user on a separate machine (the
cookie path was checked with curl and the `refreshToken` cookie), and the
behaviour behind a reverse proxy.

## Files

```
App/Controllers/ModuleExampleAclController.php  notes page, row filter
App/Controllers/SecretPageController.php        settings page, admin only
App/Forms/ModuleExampleAclForm.php              group id field
App/Views/ModuleExampleAcl/index.volt           notes table, conditional link
App/Views/SecretPage/index.volt                 settings form
Lib/ExampleAclConf.php                          ACL hooks, cache, demo data
Lib/CurrentRole.php                             caller's role from the JWT
Models/ModuleExampleAcl.php                     settings row
Models/ModuleExampleAclNote.php                 notes with an owner group
Messages/ru.php, Messages/en.php                UI strings
public/assets/js/src/…                          ES6 source, compiled next to it
```
