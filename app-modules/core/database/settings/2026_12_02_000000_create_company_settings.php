<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Seeds the company settings with empty values.
 *
 * Everything is blank on purpose. The brand rule is "proof over promise;
 * unknown facts stay visible placeholders; a stat with no value is hidden,
 * never faked" — so this migration must not invent a phone number, an address
 * or a project count. The owner fills them in from /admin.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('company.name', ['ar' => '', 'en' => '']);
        $this->migrator->add('company.legal_name', ['ar' => '', 'en' => '']);
        $this->migrator->add('company.tagline', ['ar' => '', 'en' => '']);
        $this->migrator->add('company.intro', ['ar' => '', 'en' => '']);

        $this->migrator->add('company.phones', []);
        $this->migrator->add('company.whatsapp', null);
        $this->migrator->add('company.emails', []);
        $this->migrator->add('company.socials', []);

        $this->migrator->add('company.logo_path', null);

        // Empty: a day with no entry is closed or not yet decided, and the
        // site shows nothing either way. The owner adds "sat" => "09:00-17:00"
        // and so on from the settings page.
        $this->migrator->add('company.working_hours', []);

        $this->migrator->add('company.address_line', null);
        $this->migrator->add('company.address_district', null);
        $this->migrator->add('company.address_city', null);
        $this->migrator->add('company.address_governorate', null);

        // Default to hiding the address: a finishing company usually works at
        // the customer's property rather than receiving visitors, and Google
        // requires the address hidden for a Service Area Business.
        $this->migrator->add('company.is_service_area_business', true);

        // Empty. A stat exists only once the owner has a real figure for it;
        // the recognised keys are projects_completed, years_experience,
        // areas_covered and team_size, with labels in lang/*.json.
        $this->migrator->add('company.verified_stats', []);
    }

    public function down(): void
    {
        foreach ([
            'name', 'legal_name', 'tagline', 'intro', 'phones', 'whatsapp', 'emails',
            'socials', 'logo_path', 'working_hours', 'address_line', 'address_district',
            'address_city', 'address_governorate', 'is_service_area_business',
            'verified_stats',
        ] as $property) {
            $this->migrator->delete("company.{$property}");
        }
    }
};
