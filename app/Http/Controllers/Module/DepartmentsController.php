<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Models\Departments;

class DepartmentsController extends BaseModuleTagController
{
    protected string $modelClass = Departments::class;

    protected string $viewPrefix = 'modules.departments';

    protected string $routePrefix = 'department';

    protected string $title = 'Departments';
}
