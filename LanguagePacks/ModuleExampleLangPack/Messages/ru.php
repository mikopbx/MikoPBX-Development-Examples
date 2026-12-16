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
 * Source of truth for ModuleExampleLangPack strings. Add or change keys here
 * first, then in en.php and de.php. bin/check-translations.php verifies that
 * all three files have the same keys and the same %placeholders%.
 *
 * fr.php and es.php are absent ON PURPOSE: with the interface in French or
 * Spanish the Core shows this module's strings from en.php (fallback).
 */
return [
    // Keys the Core reads by name (built from the module UniqueID).
    // Breadcrumb<ID> is also the left-menu caption, see PbxExtensionSetupBase::addToSidebar().
    'BreadcrumbModuleExampleLangPack' => 'Пример языкового пакета',
    'SubHeaderModuleExampleLangPack'  => 'Как модуль ведёт свои переводы и как работает fallback на английский',
    'mo_ModuleExampleLangPack'        => 'Пример языкового пакета',
    'repModuleExampleLangPack'        => 'Пример языкового пакета - %represent%',

    // Status panel
    'module_example_lang_pack_StatusHeader'      => 'Откуда взяты строки этой страницы',
    'module_example_lang_pack_InterfaceLanguage' => 'Язык интерфейса: %lang%',
    'module_example_lang_pack_ModuleLocales'     => 'Модуль содержит переводы: %locales%',
    'module_example_lang_pack_LocaleTranslated'  => 'Для языка %lang% у модуля есть свой файл Messages/%lang%.php, все строки модуля переведены.',
    'module_example_lang_pack_LocaleFallback'    => 'Для языка %lang% у модуля нет файла Messages/%lang%.php. Строки ядра переведены, а строки модуля показаны на английском из Messages/en.php.',

    // Form
    'module_example_lang_pack_DisplayNameLabel'       => 'Отображаемое имя',
    'module_example_lang_pack_DisplayNamePlaceholder' => 'Например, Приёмная',
    'module_example_lang_pack_DisplayNameHint'        => 'Оставьте поле пустым и нажмите «Сохранить»: сообщение об ошибке будет на языке интерфейса.',
    'module_example_lang_pack_ValidateDisplayNameEmpty' => 'Укажите отображаемое имя',

    // Missing key panel
    'module_example_lang_pack_MissingKeyHeader'      => 'Так выглядит отсутствующий ключ',
    'module_example_lang_pack_MissingKeyExplanation' => 'Ниже запрошен ключ, которого нет ни в одном файле Messages. Ядро не падает и показывает сам ключ.',
];
