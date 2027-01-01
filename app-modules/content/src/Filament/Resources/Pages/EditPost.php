<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Finishing\Content\Actions\SavePost;
use Finishing\Content\Filament\Resources\PostResource;
use Finishing\Content\Models\Post;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * The button saves the form and publishes it in one click. It used to ask
 * first, and an editor who missed the question saved a draft and was told it
 * was saved (ADR 172).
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
                ->visible(fn (): bool => $this->getRecord()->status !== PublishStatus::Published)
                ->action(fn () => $this->publish()),

            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(SavePost::class)->handle($this->getRecord(), $data);
    }

    private function publish(): void
    {
        $before = $this->data['status'] ?? null;
        $this->data['status'] = PublishStatus::Published->value;

        try {
            $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
        } catch (ValidationException $e) {
            $this->data['status'] = $before;

            // The field at fault may be far below the button.
            Notification::make()->danger()->title('المقال لم يُنشر')->body($e->getMessage())->send();

            throw $e;
        }

        $post = $this->getRecord();
        $this->refreshFormData(['status', 'published_at']);

        if ($post->isPublished()) {
            Notification::make()->success()->title('نُشر المقال')->send();
        } elseif ($post->status === PublishStatus::Published) {
            Notification::make()->warning()->title('المقال مجدول')
                ->body('سيظهر في الموقع يوم '.$post->published_at?->timezone('Africa/Cairo')->format('Y-m-d H:i').'.')
                ->send();
        }
    }
}
