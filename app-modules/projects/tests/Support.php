<?php

declare(strict_types=1);

namespace Finishing\Projects\Tests;

use Carbon\CarbonImmutable;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\StartProject;
use Finishing\Projects\Data\CustomerAnswer;
use Finishing\Projects\Data\StartProjectData;
use Finishing\Projects\Models\Project;
use Finishing\Sales\Actions\AcceptQuotation;
use Finishing\Sales\Actions\SendSignatureCode;
use Finishing\Sales\Actions\SignContract;
use Finishing\Sales\Data\SignatureInput;
use Finishing\Sales\Mail\SignatureCodeMail;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Tests\Support as Sales;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Permission\Models\Role;

/** Projects as they really begin: a quotation accepted, a contract signed, a team chosen. */
final class Support
{
    public static function fakes(): void
    {
        Mail::fake();
        Storage::fake('local');

        foreach (StaffRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }
    }

    public static function planned(): Project
    {
        $version = Sales::sent(Lead::factory()->status(LeadStatus::VisitBooked)->create())->sentVersion() ?? throw new RuntimeException;
        app(AcceptQuotation::class)->handle($version, []);
        $contract = Contract::query()->where('quotation_version_id', $version->id)->sole();
        app(SendSignatureCode::class)->handle($contract);
        app(SignContract::class)->handle($contract, new SignatureInput(
            name: 'منى أحمد',
            drawing: Sales::drawing(),
            code: Mail::sent(SignatureCodeMail::class)->last()->code,
            fingerprint: $contract->fingerprint,
            ip: '192.0.2.7',
            userAgent: 'Test Browser',
        ));

        return Project::query()->where('contract_id', $contract->id)->sole();
    }

    public static function started(): Project
    {
        return app(StartProject::class)->handle(self::planned(), new StartProjectData(
            managerId: self::staff(StaffRole::ProjectManager)->id,
            supervisorId: self::staff(StaffRole::SiteSupervisor)->id,
            propertyType: null,
            plannedStart: CarbonImmutable::parse('2026-01-01'),
            plannedEnd: CarbonImmutable::parse('2026-03-01'),
        ));
    }

    public static function staff(StaffRole $role): User
    {
        return User::factory()->role($role)->create();
    }

    public static function manager(Project $project): User
    {
        return User::query()->findOrFail($project->manager_id);
    }

    public static function supervisor(Project $project): User
    {
        return User::query()->findOrFail($project->supervisor_id);
    }

    public static function answer(Project $project): CustomerAnswer
    {
        return new CustomerAnswer($project->customer, '192.0.2.9', 'Test Browser');
    }

    /** A customer's picture of a transfer. */
    public static function picture(): string
    {
        return Storage::disk('local')->path((string) UploadedFile::fake()->image('transfer.jpg', 300, 500)->store('sent', 'local'));
    }
}
