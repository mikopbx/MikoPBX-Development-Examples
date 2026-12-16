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

namespace Modules\ModuleExampleDataTable\Setup;

use MikoPBX\Modules\Setup\PbxExtensionSetupBase;

/**
 * Installer / uninstaller.
 *
 * Nothing to override - the base class already does everything this module
 * needs:
 * - installDB()      creates m_ModuleExampleDataTable_BlockedCallers from
 *                    Models/BlockedCallers.php annotations;
 * - addToSidebar()   stores the PbxSettings key AdditionalMenuItemModuleExampleDataTable
 *                    so the page appears under "Modules" in the left menu. The
 *                    caption is the translation key BreadcrumbModuleExampleDataTable
 *                    ("Blocked callers" in Messages/en.php);
 * - installFiles()   symlinks public/assets/{js,css,img} to
 *                    assets/{js,css,img}/cache/ModuleExampleDataTable.
 *
 * @package Modules\ModuleExampleDataTable\Setup
 */
class PbxExtensionSetup extends PbxExtensionSetupBase
{
}
