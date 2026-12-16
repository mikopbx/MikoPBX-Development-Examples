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

namespace Modules\ModuleExampleLangPack\Setup;

use MikoPBX\Modules\Setup\PbxExtensionSetupBase;

/**
 * Installer entry point.
 *
 * The defaults of PbxExtensionSetupBase are all this example needs:
 *  - installDB() creates the table m_ModuleExampleLangPack from the model;
 *  - registerNewModule() stores the module name and description taken from
 *    the keys BreadcrumbModuleExampleLangPack / SubHeaderModuleExampleLangPack;
 *  - addToSidebar() adds the left-menu item whose caption is the KEY
 *    "BreadcrumbModuleExampleLangPack" (not a ready string). The menu resolves
 *    that key on every page load in the current interface language, so the
 *    caption follows the language switch without reinstalling the module.
 */
class PbxExtensionSetup extends PbxExtensionSetupBase
{
}
