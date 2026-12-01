<?php

declare(strict_types=1);

namespace Finishing\Core\Actions;

/**
 * Marks a class as an Action: the only place business logic is allowed to live.
 *
 * The rules from CLAUDE.md, restated so they are visible where they apply:
 *
 *  - One Action does one thing and exposes exactly one public `handle()`.
 *  - Controllers, Livewire components and Filament resources call Actions;
 *    they never contain logic themselves.
 *  - Data crosses a boundary as a spatie/laravel-data DTO, not an array.
 *  - A state change runs inside a DB transaction, fires a domain Event and is
 *    recorded in the activity log.
 *  - Every Action has a Pest test.
 *
 * The signature of `handle()` is deliberately not declared here: each Action
 * takes its own DTO and returns its own result, and forcing a shared signature
 * would push logic back into arrays.
 */
interface Action {}
