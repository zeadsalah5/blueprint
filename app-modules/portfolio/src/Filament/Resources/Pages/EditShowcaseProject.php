<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Finishing\Portfolio\Actions\PublishProject;
use Finishing\Portfolio\Filament\Resources\ShowcaseProjectResource;
use Finishing\Portfolio\Models\ShowcaseProject;
use RuntimeException;

/**
 * Publishing is its own button (ADR 33). Here it does one thing more than
 * elsewhere: a published project is documented local work, so publishing one
 * can be what finally lets its area's service x area landing page publish.
 */
class EditShowcaseProject extends EditRecord
{
    protected static string $resource = ShowcaseProjectResource::class;

    public function getRecord(): ShowcaseProject
    {
        $record = parent::getRecord();

        if (! $record instanceof ShowcaseProject) {
            throw new RuntimeException('EditShowcaseProject was given a '.$record::class.'.');
        }

        return $record;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('نشر المشروع')
                ->icon('heroicon-o-rocket-launch')
                ->color('success')
                ->visible(fn (): bool => ! $this->getRecord()->isPublished())
                ->requiresConfirmation()
                ->modalDescription('سيظهر المشروع في الموقع، ويُحتسب كعمل موثّق في منطقته.')
                ->action(function (): void {
                    app(PublishProject::class)->handle($this->getRecord());

                    Notification::make()->title('نُشر المشروع')->success()->send();

                    $this->refreshFormData(['status', 'published_at']);
                }),

            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
