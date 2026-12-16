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

namespace Modules\ModuleExampleFirewall\Setup;

use MikoPBX\Common\Models\PbxSettings;
use MikoPBX\Modules\Setup\PbxExtensionSetupBase;

/**
 * Class PbxExtensionSetup
 *
 * Installer / uninstaller of the firewall example.
 *
 * Install needs nothing beyond the base class: the module has no tables, and
 * its firewall rows are created on ENABLE, not on install
 * (PbxExtensionState::enableFirewallSettings()).
 *
 * Uninstall has one job the core does not do for us. When the module is
 * disabled, the core saves the admin's per-network choices into the PbxSettings
 * key "<ModuleID>FirewallSettings", so that a ban for a subnet survives
 * disable → enable. The core never deletes that key. Without the override
 * below it would stay in m_PbxSettings forever after the module is removed,
 * and an unrelated reinstall months later would silently restore old bans.
 *
 * keepSettings matters: the core uninstalls with keepSettings = true when it
 * UPDATES a module (ModuleInstallationBase) — then the snapshot must survive,
 * otherwise every module update would reset the admin's firewall choices.
 *
 * @package Modules\ModuleExampleFirewall\Setup
 */
class PbxExtensionSetup extends PbxExtensionSetupBase
{
    /**
     * Remove the firewall snapshot unless the caller asked to keep settings.
     *
     * @param bool $keepSettings true on module update, false on a real removal.
     */
    public function unInstallDB(bool $keepSettings = false): bool
    {
        if (!$keepSettings) {
            $snapshot = PbxSettings::findFirst([
                'conditions' => '[key] = :key:',
                'bind'       => ['key' => $this->moduleUniqueID . 'FirewallSettings'],
            ]);
            if ($snapshot !== null && !$snapshot->delete()) {
                $this->messages[] = implode(', ', $snapshot->getMessages());

                return false;
            }
        }

        return parent::unInstallDB($keepSettings);
    }
}
