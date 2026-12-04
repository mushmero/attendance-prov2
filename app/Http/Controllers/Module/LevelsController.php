<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Models\Levels;

class LevelsController extends BaseModuleTagController
{
    protected string $modelClass = Levels::class;

    protected string $viewPrefix = 'modules.levels';

    protected string $routePrefix = 'levels';

    protected string $title = 'Levels';
}
