<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Finishing\Projects\Models\Project;
use Illuminate\Support\Facades\Auth;
use LogicException;

/** A tab on a project. Whoever may open the project reads it; whoever runs it changes it. */
abstract class ProjectRelationManager extends RelationManager
{
    protected function project(): Project
    {
        $project = $this->getOwnerRecord();

        return $project instanceof Project ? $project : throw new LogicException('This tab belongs to a project.');
    }

    protected function mayChange(): bool
    {
        return Auth::user()?->can('update', $this->project()) ?? false;
    }
}
