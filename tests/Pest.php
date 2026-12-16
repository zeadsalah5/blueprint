<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Module tests live outside tests/, so they have to be bound to the base
| TestCase explicitly. Without this they run with no booted application and
| every container resolution fails with "Target class [config] does not exist".
|
*/

uses(TestCase::class)->in('Feature');
uses(TestCase::class)->in(__DIR__.'/../app-modules');

/*
|--------------------------------------------------------------------------
| Database
|--------------------------------------------------------------------------
|
| Every public page reads settings and the catalogue, so a feature test that
| forgets RefreshDatabase would run against whatever the last run left behind
| and pass or fail depending on the order it happened to run in. Binding it
| here for tests/Feature means it cannot be forgotten. Module tests declare it
| per file, because their Unit directories hold tests that touch no database
| and should not pay for a transaction.
|
*/

uses(RefreshDatabase::class)->in('Feature');
