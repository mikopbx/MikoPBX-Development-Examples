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

namespace Modules\ModuleExampleLangPack\App\Controllers;

use MikoPBX\AdminCabinet\Controllers\BaseController;
use MikoPBX\AdminCabinet\Providers\AssetProvider;
use MikoPBX\Common\Providers\LanguageProvider;
use MikoPBX\Modules\PbxExtensionUtils;
use Modules\ModuleExampleLangPack\App\Forms\ModuleExampleLangPackForm;
use Modules\ModuleExampleLangPack\Models\ModuleExampleLangPack;

/**
 * The only page of the module: /admin-cabinet/module-example-lang-pack/module-example-lang-pack/index
 *
 * It shows every place a module string is resolved:
 *  - Volt:       {{ t._('key') }}                     (index.volt)
 *  - PHP:        $this->translation->_('key', [...]) (saveAction below)
 *  - JavaScript: globalTranslate.key                  (module-example-lang-pack-index.js)
 */
class ModuleExampleLangPackController extends BaseController
{
    private const string MODULE_ID = 'ModuleExampleLangPack';

    public function initialize(): void
    {
        $this->view->logoImagePath = $this->url->get() . 'assets/img/cache/' . self::MODULE_ID . '/logo.svg';
        $this->view->submitMode = null;
        parent::initialize();
    }

    /**
     * Renders the page. The view is picked automatically by
     * BaseController::beforeExecuteRoute(): App/Views/ModuleExampleLangPack/index.volt.
     */
    public function indexAction(): void
    {
        $this->assets->collection(AssetProvider::FOOTER_JS)
            ->addJs('js/pbx/main/form.js', true)
            ->addJs('js/cache/' . self::MODULE_ID . '/module-example-lang-pack-index.js', true);

        $settings = ModuleExampleLangPack::findFirst() ?? new ModuleExampleLangPack();
        $this->view->form = new ModuleExampleLangPackForm($settings);

        // Which language is the interface in, and does this module ship a
        // Messages/<lang>.php for it? If not, the Core uses the module's
        // en.php strings for this page (fallback), while Core strings stay
        // translated.
        $language = (string)$this->di->getShared(LanguageProvider::SERVICE_NAME);
        $moduleLocales = $this->getModuleLocales();
        $this->view->interfaceLanguage = $language;
        $this->view->moduleLocales = implode(', ', $moduleLocales);
        $this->view->moduleHasLocale = in_array($language, $moduleLocales, true);
    }

    /**
     * Saves the form over AJAX (js/pbx/main/form.js).
     *
     * The JS rule already blocks an empty Display name in the browser. The
     * server repeats the check, because a request can bypass the browser, and
     * returns its error text through the same translation service, so the
     * user sees it in the interface language too.
     */
    public function saveAction(): void
    {
        if (!$this->request->isPost()) {
            return;
        }
        // Store the raw text. Escaping happens on output (the form element
        // escapes its value), not on input.
        $displayName = trim((string)$this->request->getPost('display_name', null, ''));
        if ($displayName === '') {
            $this->flash->error($this->translation->_('module_example_lang_pack_ValidateDisplayNameEmpty'));
            $this->view->success = false;

            return;
        }

        $record = ModuleExampleLangPack::findFirst() ?? new ModuleExampleLangPack();
        $record->display_name = $displayName;
        $this->saveEntity($record);
    }

    /**
     * Locale codes for which the module ships a Messages/<code>.php file.
     *
     * @return string[]
     */
    private function getModuleLocales(): array
    {
        $files = glob(PbxExtensionUtils::getModuleDir(self::MODULE_ID) . '/Messages/*.php') ?: [];
        $codes = array_map(static fn(string $file): string => basename($file, '.php'), $files);
        sort($codes);

        return $codes;
    }
}
