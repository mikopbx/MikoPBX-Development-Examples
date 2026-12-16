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

namespace Modules\ModuleExampleAcl\App\Controllers;

use MikoPBX\AdminCabinet\Controllers\BaseController;
use MikoPBX\AdminCabinet\Plugins\SecurityPlugin;
use Modules\ModuleExampleAcl\Lib\CurrentRole;
use Modules\ModuleExampleAcl\Models\ModuleExampleAclNote;

/**
 * The "public" page: /admin-cabinet/module-example-acl/module-example-acl/index
 *
 * Two independent checks protect what this page shows:
 *
 *  1. PAGE level — the ACL. SecurityPlugin lets the request reach indexAction()
 *     only if the caller's role is allowed (ModuleExampleAclController, index).
 *     ExampleAclConf::onAfterACLPrepared() grants exactly that to one
 *     ModuleUsersUI role. Nothing in this controller re-checks it.
 *
 *  2. ROW level — this controller. The ACL has no idea which notes exist, so
 *     findVisibleNotes() narrows the query by the caller's access group.
 *
 * Forgetting (2) is the classic mistake: the page is "protected", yet every
 * row of every group is printed to anybody who may open it.
 *
 * @package Modules\ModuleExampleAcl\App\Controllers
 */
class ModuleExampleAclController extends BaseController
{
    private string $moduleUniqueID = 'ModuleExampleAcl';

    public function initialize(): void
    {
        $this->view->logoImagePath = $this->url->get() . 'assets/img/cache/' . $this->moduleUniqueID . '/logo.svg';
        $this->view->submitMode = null;
        parent::initialize();
    }

    /**
     * Notes table plus — for those who may open it — a link to the secret page.
     */
    public function indexAction(): void
    {
        $currentRole = new CurrentRole();

        $this->view->notes = $this->findVisibleNotes($currentRole);
        $this->view->currentRole = $currentRole->get();

        // Draw the link only if the very same check the dispatcher will run
        // says yes. Hiding the link is cosmetics: the secret page is protected
        // by the ACL, and a typed URL still ends on the 401 page.
        $securityPlugin = new SecurityPlugin();
        $securityPlugin->setDI($this->di);
        $this->view->canOpenSecretPage = $securityPlugin->isAllowedAction(SecretPageController::class, 'index');

        $this->view->pick('Modules/' . $this->moduleUniqueID . '/ModuleExampleAcl/index');
    }

    /**
     * Row-level filter.
     *
     *  - administrators see every note;
     *  - a ModuleUsersUI role sees public notes and the notes of its own group;
     *  - any other role sees public notes only.
     *
     * The group id comes from the JWT, never from the request, and is passed as
     * a bound parameter. [note_text] is bracketed because PHQL would read the
     * leading "not" of note_text as the NOT keyword (see ModuleExampleAclNote).
     *
     * @return array<int, array<string, mixed>>
     */
    private function findVisibleNotes(CurrentRole $currentRole): array
    {
        $parameters = ['order' => 'id'];

        if (!$currentRole->isAdministrator()) {
            $parameters['conditions'] = '[access_group_id] = :public:';
            $parameters['bind'] = ['public' => ModuleExampleAclNote::OWNER_PUBLIC];

            $groupId = $currentRole->accessGroupId();
            if ($groupId !== '') {
                $parameters['conditions'] .= ' OR [access_group_id] = :groupId:';
                $parameters['bind']['groupId'] = $groupId;
            }
        }

        return ModuleExampleAclNote::find($parameters)->toArray();
    }
}
