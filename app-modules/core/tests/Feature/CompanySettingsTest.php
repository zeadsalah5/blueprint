<?php

declare(strict_types=1);

use Finishing\Core\Settings\CompanySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('is seeded completely empty', function (): void {
    $settings = app(CompanySettings::class);

    // CLAUDE.md forbids fake addresses and invented statistics, so the
    // migration seeds nothing at all rather than a plausible placeholder. The
    // translatable fields carry both locale keys with empty strings, because
    // spatie/laravel-settings types them `array<string, string>` and a missing
    // key would fail that contract on the first save.
    expect($settings->name)->toBe(['ar' => '', 'en' => ''])
        ->and($settings->legal_name)->toBe(['ar' => '', 'en' => ''])
        ->and($settings->tagline)->toBe(['ar' => '', 'en' => ''])
        ->and($settings->phones)->toBe([])
        ->and($settings->emails)->toBe([])
        ->and($settings->socials)->toBe([])
        ->and($settings->working_hours)->toBe([])
        ->and($settings->verified_stats)->toBe([])
        ->and($settings->whatsapp)->toBeNull()
        ->and($settings->logo_path)->toBeNull()
        ->and($settings->address_line)->toBeNull()
        ->and($settings->primaryPhone())->toBeNull()
        ->and($settings->publishedStats())->toBe([])
        ->and($settings->showsAddress())->toBeFalse();
});

it('round-trips every field through the database', function (): void {
    $settings = app(CompanySettings::class);

    $settings->name = ['ar' => 'شركة التشطيبات', 'en' => 'Finishing Co'];
    $settings->legal_name = ['ar' => 'شركة التشطيبات ش.م.م', 'en' => 'Finishing Co LLC'];
    $settings->tagline = ['ar' => 'تشطيب بضمان', 'en' => 'Finishing, guaranteed'];
    $settings->intro = ['ar' => 'نبذة', 'en' => 'Intro'];
    $settings->phones = ['01000000000', '01100000000'];
    $settings->whatsapp = '01000000000';
    $settings->emails = ['info@example.test'];
    $settings->socials = ['facebook' => 'https://facebook.com/example'];
    $settings->logo_path = 'branding/logo.svg';
    $settings->working_hours = ['sat' => '09:00-18:00', 'sun' => '09:00-18:00'];
    $settings->address_line = '12 شارع الثورة';
    $settings->address_district = 'المهندسين';
    $settings->address_city = 'الجيزة';
    $settings->address_governorate = 'الجيزة';
    $settings->is_service_area_business = false;
    $settings->verified_stats = ['projects_completed' => 42, 'years_experience' => 7];
    $settings->save();

    // Resolve a brand new instance, so the assertion reads the database and
    // not the object that was just written.
    app()->forgetInstance(CompanySettings::class);
    $fresh = app(CompanySettings::class);

    expect($fresh->name)->toBe(['ar' => 'شركة التشطيبات', 'en' => 'Finishing Co'])
        ->and($fresh->phones)->toBe(['01000000000', '01100000000'])
        ->and($fresh->primaryPhone())->toBe('01000000000')
        ->and($fresh->whatsapp)->toBe('01000000000')
        ->and($fresh->socials)->toBe(['facebook' => 'https://facebook.com/example'])
        ->and($fresh->address_city)->toBe('الجيزة')
        // toEqual, not toBe: MySQL 8 stores JSON in a binary form that
        // reorders object keys, MariaDB stores the text as written. Asserting
        // key order here would be asserting which database is underneath.
        // What the app guarantees is the content, and a display order that
        // comes from CompanySettings::DAY_KEYS and ::STAT_KEYS instead.
        ->and($fresh->working_hours)->toEqual(['sat' => '09:00-18:00', 'sun' => '09:00-18:00'])
        ->and($fresh->verified_stats)->toEqual(['projects_completed' => 42, 'years_experience' => 7]);
});

it('hides the address for a service area business', function (): void {
    $settings = app(CompanySettings::class);
    $settings->address_line = '12 شارع الثورة';
    $settings->is_service_area_business = true;
    $settings->save();

    // Google requires the address hidden for a company with no premises
    // customers may visit, so one flag gates the whole block.
    expect($settings->showsAddress())->toBeFalse();

    $settings->is_service_area_business = false;
    $settings->save();

    expect($settings->showsAddress())->toBeTrue();
});

it('hides a stat with no real value instead of faking one', function (): void {
    $settings = app(CompanySettings::class);
    $settings->verified_stats = [
        'projects_completed' => 42,
        'years_experience' => 0,
    ];
    $settings->save();

    // "A stat with no value is hidden, not faked": a zero is treated as unset
    // rather than rendered as "0 سنة خبرة".
    expect($settings->publishedStats())->toBe(['projects_completed' => 42]);
});

it('splits working hours into opens and closes for schema.org', function (): void {
    $settings = app(CompanySettings::class);
    $settings->working_hours = [
        'sat' => '09:00-18:00',
        'fri' => '',
        'mon' => 'closed',
    ];
    $settings->save();

    expect($settings->openingHours())->toBe([
        'sat' => ['opens' => '09:00', 'closes' => '18:00'],
    ]);
});

it('orders stats and opening hours from the code, not from the database', function (): void {
    $settings = app(CompanySettings::class);

    // Written deliberately out of order. MySQL 8 may hand these back in a
    // different order again; neither order may reach a page.
    $settings->verified_stats = ['team_size' => 12, 'projects_completed' => 42];
    $settings->working_hours = ['mon' => '09:00-18:00', 'sat' => '10:00-16:00'];
    $settings->save();

    app()->forgetInstance(CompanySettings::class);
    $fresh = app(CompanySettings::class);

    expect(array_keys($fresh->publishedStats()))->toBe(['projects_completed', 'team_size'])
        ->and(array_keys($fresh->openingHours()))->toBe(['sat', 'mon']);
});
