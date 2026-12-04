<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Models\Units;

class UnitsController extends BaseModuleTagController
{
    protected string $modelClass = Units::class;

    protected string $viewPrefix = 'modules.units';

    protected string $routePrefix = 'units';

    protected string $title = 'Units';
}
