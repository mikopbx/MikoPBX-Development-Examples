<?php

declare(strict_types=1);

/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2025 Alexey Portnov and Nikolay Beketov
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

/*
 * English strings. Keep this file complete: it is the fallback for every
 * interface language that has no Messages/<lang>.php (fr and es here).
 */
return [
    'BreadcrumbModuleExampleLangPack' => 'Language pack example',
    'SubHeaderModuleExampleLangPack'  => 'How a module keeps its translations and how the English fallback works',
    'mo_ModuleExampleLangPack'        => 'Language pack example',
    'repModuleExampleLangPack'        => 'Language pack example - %represent%',

    'module_example_lang_pack_StatusHeader'      => 'Where the strings on this page come from',
    'module_example_lang_pack_InterfaceLanguage' => 'Interface language: %lang%',
    'module_example_lang_pack_ModuleLocales'     => 'The module ships translations for: %locales%',
    'module_example_lang_pack_LocaleTranslated'  => 'The module has its own Messages/%lang%.php for %lang%, so all module strings are translated.',
    'module_example_lang_pack_LocaleFallback'    => 'The module has no Messages/%lang%.php for %lang%. Core strings are translated, module strings are shown in English from Messages/en.php.',

    'module_example_lang_pack_DisplayNameLabel'       => 'Display name',
    'module_example_lang_pack_DisplayNamePlaceholder' => 'For example, Reception',
    'module_example_lang_pack_DisplayNameHint'        => 'Leave the field empty and press Save: the error message is shown in the interface language.',
    'module_example_lang_pack_ValidateDisplayNameEmpty' => 'Enter a display name',

    'module_example_lang_pack_MissingKeyHeader'      => 'This is what a missing key looks like',
    'module_example_lang_pack_MissingKeyExplanation' => 'The key below is requested but defined in no Messages file. The Core does not fail, it shows the key itself.',
];
