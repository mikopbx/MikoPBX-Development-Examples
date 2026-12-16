# ModuleExampleLangPack: module translations and the English fallback

A small reference module that shows how a MikoPBX module ships its own
translations, which keys the Core reads by name, what the user sees when a
language is not translated, and what a missing key looks like.

It has one admin page with three blocks:

1. **Status panel.** Shows the interface language, the locales the module ships
   (`Messages/*.php`), and whether the page is using the module's own locale
   file or falling back to `en.php`.
2. **Form with one field, Display name.** Leave it empty and press Save: the
   validation message comes in the interface language, both from the browser
   rule and from the server check.
3. **Yellow panel.** It always shows the raw key
   `module_example_lang_pack_ThisKeyIsMissingOnPurpose`. The key is used by the
   page but defined in no locale file. This is what a missing key looks like.

Translated locales: **en, ru, de**. **fr** and **es** are left untranslated
on purpose. With the interface in French or Spanish the Core strings are
translated, but the module strings (menu caption, page heading, form labels,
validation message) are shown in English.

## What to read, in order

| # | File | What it shows |
|---|------|---------------|
| 1 | `Messages/ru.php` | Source of truth. Keys the Core reads by name (`Breadcrumb<ID>`, `SubHeader<ID>`, `mo_<ID>`, `rep<ID>`) and the module keys with the `module_example_lang_pack_` prefix |
| 2 | `Messages/en.php` | The fallback for every language without its own file. Keep it complete |
| 3 | `Messages/de.php` | A full third locale: the same keys and the same `%placeholders%` |
| 4 | `App/Views/ModuleExampleLangPack/index.volt` | `t._('key')` and `t._('key', ['lang': …])` with placeholders, the missing key |
| 5 | `App/Controllers/ModuleExampleLangPackController.php` | `$this->translation->_()` in PHP for the server error message; detecting the fallback |
| 6 | `App/Forms/ModuleExampleLangPackForm.php` | A translated placeholder in a form element |
| 7 | `public/assets/js/src/module-example-lang-pack-index.js` | `globalTranslate.key` in JavaScript, the missing key on the JS side |
| 8 | `bin/check-translations.php` | CLI self-check of `Messages/` |
| 9 | `Setup/PbxExtensionSetup.php` | Why the menu caption is a key, not a string |

## How the Core resolves a module string

`MessagesProvider` (`src/Common/Providers/MessagesProvider.php` in the Core)
builds one array per request, in this order, later entries overwriting earlier
ones:

1. Core English, then Core strings in the interface language.
2. `Messages/en.php` of **every** module in `custom_modules/`.
3. `Messages/<lang>.php` of every module, if the file exists.

So when `fr.php` is absent, step 3 adds nothing for this module and its keys
keep their English values from step 2. That is the whole fallback mechanism.
There is no per-key fallback chain beyond English: a key that is missing from
`en.php` too is shown as the raw key.

Note: step 2 loads `en.php` of every installed module, enabled or not, so the
keys must be namespaced (`module_example_lang_pack_…`) to avoid clashes with
the Core or other modules.

### Keys the Core reads by name

| Key | Used for |
|-----|----------|
| `BreadcrumbModuleExampleLangPack` | Left-menu caption, page heading, browser tab title, name in **Modules → Installed** |
| `SubHeaderModuleExampleLangPack` | Page sub-heading, module description in the list |
| `mo_ModuleExampleLangPack` | Module name in Core messages about module records (`ModulesModelsBase::getRepresent()`); optional |
| `repModuleExampleLangPack` | Link to a module record in Core messages, with `%represent%`; optional |

The menu caption follows the interface language without reinstalling the
module: `PbxExtensionSetupBase::addToSidebar()` stores the **key**
`BreadcrumbModuleExampleLangPack`, and the sidebar translates it on every page
load. There is no `mo_ModuleModuleExampleLangPack`; the Core never reads such
a key.

## Traps this example shows

- **Missing key, raw key on screen.** Neither Volt (`t._()`) nor JavaScript
  (`globalTranslate`) fail on an unknown key: both return the key itself. In
  JavaScript `globalTranslate` is a `Proxy`, so a missing key is the key string,
  **not** `undefined`. If you see `module_…_Something` on a page, the key is
  missing from `en.php` (or misspelled).
- **Two translation caches.** Volt and PHP strings are cached in Redis DB 4;
  JavaScript strings are cached in a file
  `js/cache/localization-<lang>-<hash>.min.js`. Both are keyed on the module
  version hash, so a version bump refreshes them. After editing `Messages/` by
  hand without a version bump, clearing Redis alone updates the page text but
  **not** the validation messages in JavaScript. Clear both (see below).
- **Do not escape on input.** The controller stores the raw Display name. The
  form element escapes it on output, so `<script>` is shown as text. Using the
  `string` filter on input would store `&lt;…&gt;` in the database.
- **Server-side check.** The JavaScript rule is a convenience. The server
  repeats the empty check and returns its message through the same
  translation service, so a request that bypasses the browser also gets a
  translated error.

## After editing `Messages/`: clear the translation caches

Run on the PBX (SSH console):

```sh
# 1. Volt/PHP strings: the translation arrays in Redis DB 4
redis-cli -n 4 --scan --pattern '_PH_MANAGED_CACHE:*LocalisationArray*' | xargs -r redis-cli -n 4 DEL
# 2. JavaScript strings (globalTranslate): the generated localization files
rm -f /usr/www/sites/admin-cabinet/assets/js/cache/localization-*.min.js
```

Then hard-refresh the browser (`Ctrl+Shift+R` / `Cmd+Shift+R`).
`redis-cli FLUSHDB` without `-n 4` clears database 0 and does nothing here.
Restarting php-fpm does not clear either cache.

## Adding a language

1. Add or change keys in `ru.php` first.
2. Copy them into every other locale and translate. Keep the key set and the
   `%placeholder%` names identical.
3. Run `php bin/check-translations.php`.
4. Clear the caches as above.

If you add `fr.php` or `es.php`, the fallback demo stops working and the
self-check reports it: remove the code from `INTENTIONALLY_MISSING_LOCALES` in
`bin/check-translations.php` if that is what you want.

## How to prove it works

Install (ZIP with `module.json` at the root):

```sh
cd LanguagePacks/ModuleExampleLangPack
zip -r ../ModuleExampleLangPack.zip . -x '.*'
```

Upload it in **Modules → Upload new module** and enable it, or install it over
REST API v3 (`install-module.sh` from
[mikopbx/agent-skills](https://github.com/mikopbx/agent-skills),
`skills/mikopbx-module/scripts/`).

### 1. CLI self-check (no browser)

```sh
php bin/check-translations.php      # locally, or on the PBX:
php /storage/usbdisk1/mikopbx/custom_modules/ModuleExampleLangPack/bin/check-translations.php
```

Expected:

```
de   15 keys
en   15 keys
ru   15 keys
intentional gaps: locales fr, es (fallback to en), key module_example_lang_pack_ThisKeyIsMissingOnPurpose
OK: all locales have the same 15 keys and placeholders
```

Exit code 0. Any missing or extra key, a changed `%placeholder%`, an added
`fr.php`/`es.php`, or a definition of the "missing on purpose" key gives
`FAIL` with a list and exit code 1.

### 2. Page in each language (curl, no browser)

The admin page accepts `?lang=<code>` when the request carries the session
cookie only. Log in once, keep the `refreshToken` cookie, fetch the page:

```sh
PBX=https://<pbx>
curl -sk -c cj.txt -X POST "$PBX/pbxcore/api/v3/auth:login" \
  --data-urlencode login=admin --data-urlencode password='<password>' -d rememberMe=true -o /dev/null
for l in ru de fr es; do
  curl -sk -b cj.txt "$PBX/admin-cabinet/module-example-lang-pack/module-example-lang-pack/index?lang=$l" \
    | grep -oE 'data-state="(translated|fallback)"|<title>[^<]*|ThisKeyIsMissingOnPurpose' | sort -u | tr '\n' ' '; echo " <- $l"
done
```

Expected: `ru` and `de` give `data-state="translated"` and a translated title
(`MikoPBX|Пример языкового пакета`, `MikoPBX|Beispiel für ein Sprachpaket`);
`fr` and `es` give `data-state="fallback"` and `MikoPBX|Language pack example`;
every language contains `ThisKeyIsMissingOnPurpose`.

### 3. Server validation message in each language

```sh
TOKEN=$(curl -sk -X POST "$PBX/pbxcore/api/v3/auth:login" --data-urlencode login=admin \
  --data-urlencode password='<password>' -d rememberMe=false | jq -r .data.accessToken)
for l in ru de fr; do
  curl -sk -H "Authorization: Bearer $TOKEN" -H 'X-Requested-With: XMLHttpRequest' \
    -X POST "$PBX/admin-cabinet/module-example-lang-pack/module-example-lang-pack/save?lang=$l" \
    -d 'display_name=' | jq -c .message
done
```

Expected: `{"error":["Укажите отображаемое имя"]}`,
`{"error":["Geben Sie einen Anzeigenamen ein"]}`,
`{"error":["Enter a display name"]}` (fr falls back to English).

### 4. In the browser

Switch the interface language (language selector in the top menu) and open
**Modules → Language pack example** (the caption itself changes with the
language):

- ru → de: every module string changes, including the menu caption.
- Clear Display name, press **Save**: the red message is in the interface language.
- fr or es: the Core menu is translated, the module strings stay English, and
  the status panel says so.
- The yellow panel always shows `module_example_lang_pack_ThisKeyIsMissingOnPurpose`
  on both lines (Volt and JavaScript).

What was verified on MikoPBX 2026.3.40 in Docker: install, enable, disable and
uninstall without PHP errors; checks 1–3 above; the menu caption from
`Breadcrumb<ID>` in ru/de/fr/es; the JS dictionaries
(`localization-<lang>-*.min.js`) carry the translated validation prompt for
ru/de and the English one for fr/es and do not contain the missing key; the
cache behaviour described above. **Not verified without a browser:** the
browser validation popup itself and the JavaScript line of the yellow panel
(check 4).

## Files

| File | Role |
|------|------|
| `module.json` | Module metadata |
| `Setup/PbxExtensionSetup.php` | Installer; defaults create the table and the menu item |
| `Models/ModuleExampleLangPack.php` | One row with `display_name` |
| `App/Module.php` | Controller namespace |
| `App/Controllers/ModuleExampleLangPackController.php` | Page and save action |
| `App/Forms/ModuleExampleLangPackForm.php` | Form with the Display name field |
| `App/Views/ModuleExampleLangPack/index.volt` | Status panel, form, yellow panel |
| `public/assets/js/src/module-example-lang-pack-index.js` | Source JS (ES6) |
| `public/assets/js/module-example-lang-pack-index.js` | Babel output (ES5), what the browser loads |
| `Messages/{ru,en,de}.php` | Translations; no `fr.php` / `es.php` on purpose |
| `bin/check-translations.php` | CLI self-check |
