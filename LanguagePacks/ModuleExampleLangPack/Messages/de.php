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

return [
    'BreadcrumbModuleExampleLangPack' => 'Beispiel für ein Sprachpaket',
    'SubHeaderModuleExampleLangPack'  => 'Wie ein Modul seine Übersetzungen pflegt und wie der Rückgriff auf Englisch funktioniert',
    'mo_ModuleExampleLangPack'        => 'Beispiel für ein Sprachpaket',
    'repModuleExampleLangPack'        => 'Beispiel für ein Sprachpaket - %represent%',

    'module_example_lang_pack_StatusHeader'      => 'Woher die Texte dieser Seite stammen',
    'module_example_lang_pack_InterfaceLanguage' => 'Sprache der Oberfläche: %lang%',
    'module_example_lang_pack_ModuleLocales'     => 'Das Modul enthält Übersetzungen für: %locales%',
    'module_example_lang_pack_LocaleTranslated'  => 'Das Modul hat für %lang% eine eigene Datei Messages/%lang%.php, alle Texte des Moduls sind übersetzt.',
    'module_example_lang_pack_LocaleFallback'    => 'Das Modul hat für %lang% keine Datei Messages/%lang%.php. Die Texte des Systems sind übersetzt, die Texte des Moduls erscheinen auf Englisch aus Messages/en.php.',

    'module_example_lang_pack_DisplayNameLabel'       => 'Anzeigename',
    'module_example_lang_pack_DisplayNamePlaceholder' => 'Zum Beispiel Empfang',
    'module_example_lang_pack_DisplayNameHint'        => 'Lassen Sie das Feld leer und klicken Sie auf Speichern: Die Fehlermeldung erscheint in der Sprache der Oberfläche.',
    'module_example_lang_pack_ValidateDisplayNameEmpty' => 'Geben Sie einen Anzeigenamen ein',

    'module_example_lang_pack_MissingKeyHeader'      => 'So sieht ein fehlender Schlüssel aus',
    'module_example_lang_pack_MissingKeyExplanation' => 'Der folgende Schlüssel wird angefordert, ist aber in keiner Messages-Datei definiert. Das System bricht nicht ab, sondern zeigt den Schlüssel selbst an.',
];
