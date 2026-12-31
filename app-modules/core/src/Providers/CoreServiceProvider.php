<?php

declare(strict_types=1);

namespace Finishing\Core\Providers;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Finishing\Core\Actions\MeasureImage;
use Finishing\Core\Backup\DiskBackupStore;
use Finishing\Core\Console\BackupCommands;
use Finishing\Core\Console\PruneRealtimeEvents;
use Finishing\Core\Contracts\BackupStore;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Core\Contracts\LocalProjectCount;
use Finishing\Core\Contracts\PdfRenderer;
use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Core\Contracts\SearchEngine;
use Finishing\Core\Realtime\ChannelAccess;
use Finishing\Core\Realtime\PollingRealtimeChannel;
use Finishing\Core\Search\DatabaseSearch;
use Finishing\Core\Search\Engines\SearchDocumentEngine;
use Finishing\Core\Support\MpdfRenderer;
use Finishing\Core\Support\NoFileScanning;
use Finishing\Core\Support\NoLocalProjects;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The projects live in `portfolio`, which binds the real counter in
        // its own provider. This one answers 0, so a host without that module
        // keeps every service x area landing page a draft rather than
        // silently passing the check (see HasLocalProject).
        $this->app->bind(LocalProjectCount::class, NoLocalProjects::class);

        // The read side of the search page. ADR 24: behind a contract, so a
        // move to Meilisearch on a VPS is a driver and a config line.
        $this->app->singleton(SearchEngine::class, DatabaseSearch::class);

        // Uploaded files cannot be scanned on this host: a scanner is a
        // subprocess and `proc_open` is disabled (ADR 19). This driver says
        // so plainly rather than reporting "clean" for a file nobody read.
        $this->app->bind(FileScanner::class, NoFileScanning::class);

        // ADR 22: pure PHP, because Chromium cannot be started here.
        $this->app->bind(PdfRenderer::class, MpdfRenderer::class);

        $this->app->bind(BackupStore::class, DiskBackupStore::class);

        // ADR 21: polled, because nothing here can hold a socket open.
        $this->app->bind(RealtimeChannel::class, PollingRealtimeChannel::class);
        $this->app->singleton(ChannelAccess::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([...BackupCommands::all(), PruneRealtimeEvents::class]);
        }

        // Every image field in the panel is for the public site. The default
        // disk is private, for customers' files, and a visitor cannot read it.
        SpatieMediaLibraryFileUpload::configureUsing(
            static fn (SpatieMediaLibraryFileUpload $upload): SpatieMediaLibraryFileUpload => $upload->disk('public')->visibility('public'),
        );

        // Before the conversions are queued: they depend on the size.
        Event::listen(MediaHasBeenAddedEvent::class, static function (MediaHasBeenAddedEvent $event): void {
            resolve(MeasureImage::class)->handle($event->media);
        });

        // Scout's own database engine would match a translatable JSON column
        // across both languages; this one keeps a plain row per locale.
        resolve(EngineManager::class)->extend(
            'search_documents',
            fn (): SearchDocumentEngine => new SearchDocumentEngine,
        );
    }
}
