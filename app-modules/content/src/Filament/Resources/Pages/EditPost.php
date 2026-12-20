<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Finishing\Content\Actions\PublishPost;
use Finishing\Content\Filament\Resources\PostResource;
use Finishing\Content\Models\Post;
use RuntimeException;

/**
 * Publishing is its own button, not a value in the status select (ADR 33):
 * it stamps the date, fires ContentPublished and so refreshes the sitemap
 * and the search index. A dropdown would do none of that.
 */
class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    public function getRecord(): Post
    {
        $record = parent::getRecord();

        if (! $record instanceof Post) {
            throw new RuntimeException('EditPost was given a '.$record::class.'.');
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
                ->label('نشر المقال')
                ->icon('heroicon-o-rocket-launch')
                ->color('success')
                ->visible(fn (): bool => ! $this->getRecord()->isPublished())
                ->requiresConfirmation()
                ->modalDescription('سيظهر المقال في الموقع وفي خريطة الموقع وفي البحث.')
                ->action(function (): void {
                    app(PublishPost::class)->handle($this->getRecord());

                    Notification::make()->title('نُشر المقال')->success()->send();

                    $this->refreshFormData(['status', 'published_at']);
                }),

            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
