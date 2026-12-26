<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament;

use Filament\Resources\RelationManagers\RelationManager;

/** Tabs that later modules add to a project's page. */
final class ProjectTabs
{
    /** @var list<class-string<RelationManager>> */
    private array $tabs = [];

    /**
     * @param  class-string<RelationManager>  $tab
     */
    public function add(string $tab): void
    {
        $this->tabs[] = $tab;
    }

    /**
     * @return list<class-string<RelationManager>>
     */
    public function all(): array
    {
        return $this->tabs;
    }
}
