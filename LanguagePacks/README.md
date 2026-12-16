# Language Pack Examples

How a MikoPBX module ships translations, and how the Core falls back to
English when a language is not translated.

## Available Examples

### [ModuleExampleLangPack](ModuleExampleLangPack/)

A module with its own `Messages/` in **en, ru, de**, and **fr/es left
untranslated on purpose** to show the fallback. One admin page shows:

- the menu caption and page heading taken from `Breadcrumb<ModuleUniqueID>`;
- which locale file serves the page right now (own file or fallback to `en.php`);
- a form whose validation message follows the interface language (JavaScript
  rule and server check);
- a yellow panel that always shows the raw key
  `module_example_lang_pack_ThisKeyIsMissingOnPurpose`: what a missing key
  looks like.

It also ships a CLI self-check (`bin/check-translations.php`) that verifies all
locales have the same keys and placeholders, and documents the two
translation caches to clear after editing `Messages/` (Redis DB 4 and the
`js/cache/localization-*.min.js` files).

Start with its [README](ModuleExampleLangPack/README.md).

## How module translations work, in short

```
ModuleX/Messages/
├── ru.php   source of truth: add and change keys here first
├── en.php   fallback for every language without its own file; keep it complete
├── de.php   … one file per language code
```

Each file `return`s a `key => string` array. On every request the Core merges,
in this order: Core English, Core strings in the interface language,
`en.php` of every module, `<lang>.php` of every module. A module without
`<lang>.php` therefore shows its English strings; a key missing from `en.php`
too is shown as the raw key.

The language codes the Core accepts are listed in
`LanguageProvider::AVAILABLE_LANGUAGES`
(`src/Common/Providers/LanguageProvider.php` in the Core), e.g. `en`, `ru`,
`de`, `es`, `fr`, `pt_BR`, `uk`, `zh_Hans`. A `Messages/<code>.php` with any
other name is ignored.

Large packs can split a language into a directory,
`Messages/<lang>/*.php`; the Core loads the directory form first and the flat
file otherwise.

## Related Documentation

- [Translations in the module development guide](https://github.com/mikopbx/DevelopementDocs/blob/master/module-developement/translations.md)
- [ModuleTemplate](https://github.com/mikopbx/ModuleTemplate): the starter module with the full locale set
- `translations` skill in [mikopbx/agent-skills](https://github.com/mikopbx/agent-skills): the ru-first workflow for translating all locales
