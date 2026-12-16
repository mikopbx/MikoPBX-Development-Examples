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

// Translation keys of ModuleExampleWorker. Every key here must also exist in ru.php.
//   Breadcrumb<ID> — module name on its page and in the Modules list.
//   mo_<ID>        — module name in lists built by ModulesModelsBase::getRepresent().
// There is no mo_Module<ID>: the core never reads it.
return [
    'BreadcrumbModuleExampleWorker'     => 'Queue worker example',
    'mo_ModuleExampleWorker'            => 'Queue worker example',
    'SubHeaderModuleExampleWorker'      => 'Beanstalk queue worker with retries, a poison file and a graceful stop',
    'module_example_worker_Description' => 'Demonstrates a supervised WorkerBase queue consumer: at-least-once delivery, retries with backoff, poison jobs and a graceful SIGTERM.',
];
