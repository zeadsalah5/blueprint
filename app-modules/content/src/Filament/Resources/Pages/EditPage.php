<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Finishing\Content\Actions\PublishPage;
use Finishing\Content\Filament\Resources\PageResource;
use Finishing\Content\Models\Page;
use Finishing\Core\Enums\PublishStatus;
use InvalidArgumentException;
use RuntimeException;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    public function getRecord(): Page
    {
        $record = parent::getRecord();

        if (! $record instanceof Page) {
            throw new RuntimeException('EditPage was given a '.$record::class.'.');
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
                ->label('نشر الصفحة')
                ->icon('heroicon-o-rocket-launch')
                ->color('success')
                ->visible(fn (): bool => ! $this->getRecord()->isPublished())
                ->requiresConfirmation()
                ->modalDescription('احفظ تعديلاتك الأول. الصفحة هتظهر في الموقع وفي روابط أسفل الصفحة.')
                ->action(function (): void {
                    try {
                        app(PublishPage::class)->handle($this->getRecord()->refresh());
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage() === 'empty'
                            ? 'اكتب محتوى الصفحة بالعربية واحفظه الأول.'
                            : 'لسه فيه نص بين قوسين [ ] محتاج يتكتب.')->send();

                        return;
                    }

                    Notification::make()->success()->title('نُشرت الصفحة')->send();
                }),

            Action::make('unpublish')
                ->label('إخفاء')
                ->color('gray')
                ->visible(fn (): bool => $this->getRecord()->isPublished())
                ->requiresConfirmation()
                ->action(function (): void {
                    $this->getRecord()->update(['status' => PublishStatus::Draft]);
                    Notification::make()->success()->title('الصفحة مخفية')->send();
                }),
        ];
    }
}
