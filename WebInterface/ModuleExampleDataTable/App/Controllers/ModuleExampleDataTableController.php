<?php
/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2026 Alexey Portnov and Nikolay Beketov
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

declare(strict_types=1);

namespace Modules\ModuleExampleDataTable\App\Controllers;

use MikoPBX\AdminCabinet\Providers\AssetProvider;

/**
 * The "Blocked callers" page.
 *
 * WHY indexAction() IS ALMOST EMPTY: the page is a static shell - an empty
 * <table> plus a script. Every row arrives later from the REST API v3 endpoint
 * GET /pbxcore/api/v3/module-example-data-table/blocked-callers, one page at a
 * time. This is how the core Call Detail Records page works too.
 *
 * The sidebar entry "Modules -> Blocked callers" points to this controller's
 * indexAction (core Elements::addMenuItemsFromExternalModules requires a
 * Modules\<ID>\App\Controllers\<ID>Controller class with indexAction()).
 *
 * @package Modules\ModuleExampleDataTable\App\Controllers
 */
class ModuleExampleDataTableController extends ModuleExampleDataTableBaseController
{
    public function indexAction(): void
    {
        // DataTables CSS/JS ship with the core cabinet; the module only links them.
        $this->assets->collection(AssetProvider::HEADER_CSS)
            ->addCss('css/vendor/datatable/dataTables.semanticui.css', true)
            ->addCss("css/cache/{$this->moduleUniqueID}/module-example-data-table-index.css", true);

        // js/cache/<ID>/ is a symlink to public/assets/js/ created by the
        // installer. The browser loads the Babel-compiled file, never src/.
        $this->assets->collection(AssetProvider::FOOTER_JS)
            ->addJs('js/vendor/datatable/dataTables.semanticui.js', true)
            ->addJs("js/cache/{$this->moduleUniqueID}/module-example-data-table-index.js", true);
    }
}
