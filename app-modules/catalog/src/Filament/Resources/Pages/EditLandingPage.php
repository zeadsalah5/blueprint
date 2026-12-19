<?php

declare(strict_types=1);

namespace Finishing\Catalog\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Finishing\Catalog\Actions\AssessLandingPage;
use Finishing\Catalog\Actions\PublishLandingPage;
use Finishing\Catalog\Exceptions\LandingPageNotReady;
use Finishing\Catalog\Filament\Resources\LandingPageResource;
use Finishing\Catalog\Models\LandingPage;
use RuntimeException;

class EditLandingPage extends EditRecord
{
    protected static string $resource = LandingPageResource::class;

    /**
     * Narrowed from Filament's `Model`: every action on this page works with
     * a landing page, and saying so once beats a cast in each of them.
     */
    public function getRecord(): LandingPage
    {
        $record = parent::getRecord();

        if (! $record instanceof LandingPage) {
            throw new RuntimeException('EditLandingPage was given a '.$record::class.'.');
        }

        return $record;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('check')
                ->label('افحص الصفحة')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color('gray')
                ->action(function (): void {
                    $results = app(AssessLandingPage::class)->handle($this->getRecord());
                    $failed = array_filter($results, static fn ($result): bool => ! $result->passed);

                    Notification::make()
                        ->status($failed === [] ? 'success' : 'warning')
                        ->title($failed === [] ? 'الصفحة جاهزة للنشر' : 'باقي بعض الشروط')
                        ->body(implode("\n", array_map(
                            static fn ($result): string => ($result->passed ? '✓ ' : '✗ ').$result->message
                                .($result->measured === null ? '' : ' ('.$result->measured.')'),
                            $results,
                        )))
                        ->persistent()
                        ->send();
                }),

            Action::make('publish')
                ->label('نشر')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('success')
                ->visible(fn (): bool => ! $this->getRecord()->isPublished())
                ->requiresConfirmation()
                ->action(function (): void {
                    try {
                        app(PublishLandingPage::class)->handle($this->getRecord());

                        Notification::make()->success()->title('تم نشر الصفحة')->send();
                    } catch (LandingPageNotReady $exception) {
                        Notification::make()
                            ->danger()
                            ->title('الصفحة غير جاهزة للنشر')
                            ->body(implode("\n", array_map(
                                static fn ($failure): string => '• '.$failure->message,
                                $exception->failures,
                            )))
                            ->persistent()
                            ->send();
                    }
                }),

            DeleteAction::make(),
        ];
    }
}
