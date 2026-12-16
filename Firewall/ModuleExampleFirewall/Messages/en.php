<?php

declare(strict_types=1);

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

// Translation keys for ModuleExampleFirewall. Every key here must also exist in ru.php.
// mo_<ModuleID> is the module name core models use (ModulesModelsBase::getRepresent()).
// fw_<category in lower case>Description labels the module's switch in Network → Firewall.
return [
    'BreadcrumbModuleExampleFirewall'     => 'Firewall and fail2ban example',
    'SubHeaderModuleExampleFirewall'      => 'Opens tcp/45080 and udp/45081 and adds a fail2ban jail',
    'mo_ModuleExampleFirewall'            => 'Firewall and fail2ban example',
    'fw_moduleexamplefirewallDescription' => 'Example module ports (tcp/45080, udp/45081)',
];
