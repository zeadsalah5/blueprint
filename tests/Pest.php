<?php

declare(strict_types=1);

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
