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

// Ключи переводов ModuleExampleWorker. Набор ключей совпадает с en.php.
return [
    'BreadcrumbModuleExampleWorker'     => 'Пример воркера очереди',
    'mo_ModuleExampleWorker'            => 'Пример воркера очереди',
    'SubHeaderModuleExampleWorker'      => 'Воркер очереди Beanstalk с повторами, poison-файлом и мягкой остановкой',
    'module_example_worker_Description' => 'Показывает фоновый воркер на WorkerBase под надзором ядра: доставка «хотя бы один раз», повторы с задержкой, «ядовитые» задания и корректная остановка по SIGTERM.',
];
