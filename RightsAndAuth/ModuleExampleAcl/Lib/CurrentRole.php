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

namespace Modules\ModuleExampleAcl\Lib;

use MikoPBX\AdminCabinet\Plugins\SecurityPlugin;
use MikoPBX\Common\Providers\AclProvider;
use MikoPBX\Common\Providers\JwtProvider;
use Phalcon\Di\Injectable;

/**
 * Answers "who is asking?" inside an admin-cabinet controller.
 *
 * The ACL decides whether a page is served. Once it is served, the page itself
 * has to decide which ROWS to show, and for that it needs the caller's role.
 * The core keeps no "current role" service: SecurityPlugin reads the role from
 * the JWT on every request (private SecurityPlugin::extractRoleFromJwt()).
 * This class repeats that lookup with the same public building blocks, in the
 * same order, so the row filter and the ACL can never disagree about the role:
 *
 *   1. Authorization: Bearer <access token>   (AJAX / REST-style callers)
 *   2. refreshToken cookie -> session in Redis (ordinary browser page loads)
 *   3. nothing found: localhost is an administrator, anybody else a guest.
 *
 * Step 3 is the localhost bypass again (see ExampleAclConf, fact 3): a page
 * opened from 127.0.0.1 without a token is rendered as for an administrator.
 *
 * @package Modules\ModuleExampleAcl\Lib
 */
class CurrentRole extends Injectable
{
    /** Resolved role, cached for the lifetime of this object (one request). */
    private ?string $role = null;

    /**
     * Returns the role of the current request, e.g. 'admins' or 'UsersUIRoleID3'.
     */
    public function get(): string
    {
        if ($this->role !== null) {
            return $this->role;
        }

        $jwt = $this->di->getShared(JwtProvider::SERVICE_NAME);

        $role = $jwt->extractRoleFromHeader($this->request->getHeader('Authorization'));
        if ($role === null && $this->cookies->has('refreshToken')) {
            try {
                $refreshToken = (string)$this->cookies->get('refreshToken')->getValue();
                if ($refreshToken !== '') {
                    $role = $jwt->extractRoleFromRefreshToken($refreshToken);
                }
            } catch (\Throwable) {
                // An undecryptable cookie is "no role", exactly as in SecurityPlugin.
                $role = null;
            }
        }

        if ($role === null) {
            $securityPlugin = new SecurityPlugin();
            $securityPlugin->setDI($this->di);
            $role = $securityPlugin->isLocalHostRequest()
                ? AclProvider::ROLE_ADMINS
                : AclProvider::ROLE_GUESTS;
        }

        return $this->role = $role;
    }

    /**
     * True for the built-in administrator role.
     *
     * A ModuleUsersUI group with "full access" is NOT treated as an
     * administrator here: it may open every page, but row ownership is still
     * decided by its group id. Decide deliberately which behaviour your module
     * needs and write it down — the ACL will not decide it for you.
     */
    public function isAdministrator(): bool
    {
        return $this->get() === AclProvider::ROLE_ADMINS;
    }

    /**
     * ModuleUsersUI access group id of the caller, or '' when the caller's role
     * does not come from ModuleUsersUI ('UsersUIRoleID7' -> '7').
     */
    public function accessGroupId(): string
    {
        $role = $this->get();
        if (!str_starts_with($role, ExampleAclConf::USERS_UI_ROLE_PREFIX)) {
            return '';
        }

        return substr($role, strlen(ExampleAclConf::USERS_UI_ROLE_PREFIX));
    }
}
