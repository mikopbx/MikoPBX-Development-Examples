# ModuleExampleDataTable — server-paginated grid on REST API v3

A reference module with one admin page, **Modules → Blocked callers**: a
Fomantic-styled [DataTables](https://datatables.net/) grid whose rows come from
the module's own REST API v3 endpoint, one page at a time. The demo entity is a
list of blocked caller numbers (number, comment, date added).

It is the working anchor for the recipe
[Create datatable](https://github.com/mikopbx/DevelopementDocs/blob/master/cookbook/forms/create-datatable.md)
in DevelopementDocs. The recipe explains the idea; this module is the code you
can install and copy.

## What it shows

- A cabinet page whose controller does almost nothing: it links the DataTables
  assets and renders an empty `<table>`. All data flows through REST.
- A REST API v3 resource with `getList` that honours `limit` / `offset` /
  `search` / `order` / `orderWay` and returns `pagination.total`.
- The canonical 7-phase `SaveRecordAction` for POST / PUT / PATCH.
- The two adapters that bind DataTables to v3: `ajax.data` (draw params → query
  string) and `ajax.dataSrc` (`PBXApiResult` → rows).
- The JWT `Authorization: Bearer` header on every grid request.
- A CLI seeder for 32+ demo rows so paging is visible.

## Read in this order

| # | File | What to look at |
|---|------|-----------------|
| 1 | `Models/BlockedCallers.php` | Table `m_ModuleExampleDataTable_BlockedCallers`; untyped primary key |
| 2 | `Lib/RestAPI/BlockedCallers/Controller.php` | `#[ApiResource]`, `#[HttpMapping]`, `#[ResourceSecurity]` (LOCALHOST + BEARER_TOKEN), the five list parameters on `getList()` |
| 3 | `Lib/RestAPI/BlockedCallers/DataStructure.php` | Single Source of Truth for fields, `NUMBER_PATTERN`, `fromRow()` |
| 4 | `Lib/RestAPI/BlockedCallers/Actions/GetListAction.php` | **The data source of the grid**: clamp, whitelist, count, page |
| 5 | `Lib/RestAPI/BlockedCallers/Actions/SaveRecordAction.php` | 7 phases; raw-pattern check; 409 on a duplicate number |
| 6 | `App/Controllers/ModuleExampleDataTableController.php` | `indexAction()` links `dataTables.semanticui.*` and the compiled script |
| 7 | `App/Views/ModuleExampleDataTable/index.volt` | Add form, search box, empty `<table>` |
| 8 | `public/assets/js/src/module-example-data-table-index.js` | `serverSide: true`, `ajax.data`, `ajax.dataSrc`, `beforeSend`, 500 ms debounce |
| 9 | `bin/seed-demo-data.php` | CLI seeding and purge |

`Setup/PbxExtensionSetup.php` and `Lib/ExampleDataTableConf.php` are empty on
purpose: the installer creates the table, the sidebar entry
(`AdditionalMenuItemModuleExampleDataTable`, caption `BreadcrumbModuleExampleDataTable`)
and the asset symlinks, and the REST controller is auto-discovered.

## One draw = one request

```
GET /pbxcore/api/v3/module-example-data-table/blocked-callers
    ?limit=10&offset=10&search=7495&order=number&orderWay=ASC
Authorization: Bearer eyJ...
```

```json
{
  "result": true,
  "data": [ { "id": 11, "number": "+79990000011", "comment": "Robocall #11", "created_at": "2026-12-16 08:30:15" } ],
  "pagination": { "total": 32, "limit": 10, "offset": 10, "hasMore": true }
}
```

| Grid event | Query string |
|------------|--------------|
| Page 2 (page size 10) | `limit=10&offset=10` |
| Typing in the search box | one request ~500 ms after the last keystroke, `search=<text>&offset=0` |
| Clicking a column header | `order=<column>&orderWay=ASC\|DESC` |

## Traps this example shows

1. **The success flag is `result`, not `success`.** `PBXApiResult::$success`
   is serialised as `result`. A `dataSrc` that checks `json.success` shows an
   empty grid.
2. **DataTables needs `recordsTotal` / `recordsFiltered`.** Copy
   `pagination.total` (the count *after* the search filter) into both, or the
   pager shows a single page.
3. **DataTables writes cells with `innerHTML`.** User data goes through
   `$.fn.dataTable.render.text()`. The server does not save you here: the core
   sanitizer removes `onerror=` but keeps `<img src=x>` in a comment.
4. **The core sanitizer does not reject a value that fails `pattern`.** It
   strips every non-digit instead, so `+7 (495) 123` would be saved as
   `7495123`. `SaveRecordAction` checks the raw value against
   `DataStructure::NUMBER_PATTERN` and returns 422.
5. **Never put `order` into SQL as is.** `GetListAction` whitelists the column
   and normalises the direction. Column names in PHQL go in `[brackets]`.
6. **Count without limit/offset, page with a stable order.** The secondary
   `[id]` sort key stops rows from jumping between pages when many rows share
   the sorted value.
7. **The browser is not localhost.** The resource accepts LOCALHOST (curl on the
   PBX itself) or a Bearer token. Core `token-manager.js` (loaded on every
   cabinet page) wraps `$.ajax`, waits for `window.tokenManagerReady` and adds
   the header; the grid also sets it in `beforeSend` to make the dependency
   visible. Without a token the endpoint returns 401 and the grid is empty.
8. **Debounce the search yourself.** DataTables' `searchDelay` only works with
   its built-in box, which is hidden here (`dom: 'rtip'`).
9. **The browser loads the compiled file.** `js/cache/ModuleExampleDataTable/`
   is a symlink to `public/assets/js/`. Rebuild after every edit of `src/`:

   ```bash
   babel public/assets/js/src/module-example-data-table-index.js \
     --out-dir public/assets/js --source-maps inline --presets airbnb
   ```

## How to prove it works

Examples use a Docker container named `mikopbx`; on a real PBX run the same
commands over SSH without `docker exec mikopbx`.

### 1. Install and enable

Over REST API v3 (see `install-module.sh` in
[mikopbx/agent-skills](https://github.com/mikopbx/agent-skills), skill
`mikopbx-module`):

```bash
cd WebInterface/ModuleExampleDataTable && zip -r ../ModuleExampleDataTable.zip . -x '.*'
PBX_URL=https://127.0.0.1 PBX_INSECURE=1 PBX_LOGIN=admin PBX_PASSWORD=... \
  ./install-module.sh ../ModuleExampleDataTable.zip
```

Expected: the left menu has **Modules → Blocked callers**.

### 2. Seed 32 rows

```bash
docker exec mikopbx php -f /storage/usbdisk1/mikopbx/custom_modules/ModuleExampleDataTable/bin/seed-demo-data.php 32
# Created 32 rows, total 32
```

Or over REST, one POST per row:

```bash
for i in $(seq -w 1 32); do
  curl -sk -H "Authorization: Bearer $TOKEN" \
    -X POST https://127.0.0.1/pbxcore/api/v3/module-example-data-table/blocked-callers \
    --data-urlencode "number=+7999000$i" --data-urlencode "comment=Seed #$i" >/dev/null
done
```

Use `--data-urlencode` for numbers: with plain `-d`, `+` arrives as a space.

### 3. REST checks (inside the PBX, LOCALHOST needs no token)

```bash
U=http://127.0.0.1/pbxcore/api/v3/module-example-data-table/blocked-callers
X="docker exec mikopbx curl -sS"

$X -G $U -d limit=10 -d offset=10 -d order=number -d orderWay=ASC | jq -c '{n:(.data|length), first:.data[0].number, pagination}'
# {"n":10,"first":"+79990000011","pagination":{"total":32,"limit":10,"offset":10,"hasMore":true}}

$X -G $U -d search=Robocall | jq -c '.pagination.total'        # 6
$X -G $U -d "order=number;drop" -d limit=2 | jq -c '.result'   # true, unknown column falls back to id
$X -X POST $U --data-urlencode "number=+7 (495) 123" -w ' %{http_code}\n' -o /dev/null   # 422
$X -X POST $U --data-urlencode number=+79990000001 -w ' %{http_code}\n' -o /dev/null      # 409 duplicate
$X -X PATCH $U/99999 -d comment=x -w ' %{http_code}\n' -o /dev/null                       # 404

# From outside the PBX without a token:
curl -sk -o /dev/null -w '%{http_code}\n' https://127.0.0.1/pbxcore/api/v3/module-example-data-table/blocked-callers   # 401
```

The resource is listed in the OpenAPI spec:
`GET /pbxcore/api/v3/openapi:getSpecification` → paths
`/pbxcore/api/v3/module-example-data-table/blocked-callers*`.

### 4. Browser checks (DevTools → Network)

Open **Modules → Blocked callers** and filter Network by `blocked-callers`.

- [ ] Page 2 sends a new request with `offset=10&limit=10`.
- [ ] Typing in the search box sends **one** request about 500 ms after the last
      keystroke, with `search=`.
- [ ] Clicking the "Number" header sends `order=number&orderWay=ASC`, clicking
      again — `orderWay=DESC`.
- [ ] Every request has the `Authorization: Bearer …` request header.
- [ ] Adding a number shows it in the grid; the trash button removes it and the
      grid stays on the same page.

These need a logged-in browser and are not covered by the CLI checks above.

### 5. Clean up

```bash
docker exec mikopbx php -f /storage/usbdisk1/mikopbx/custom_modules/ModuleExampleDataTable/bin/seed-demo-data.php --purge
```

Uninstalling the module with `keepSettings=false` drops the table as well.
