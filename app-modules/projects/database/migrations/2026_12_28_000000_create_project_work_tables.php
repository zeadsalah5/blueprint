<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** The nine phases named in docs/phases/10-portal-field-app.md. Edited from the panel. */
    private const array PHASES = [
        'هدم وتكسير', 'سباكة', 'كهرباء', 'محارة', 'أرضيات', 'دهانات', 'نجارة', 'تشطيبات نهائية', 'تسليم',
    ];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->foreignId('manager_id')->nullable()->after('area_id')->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->after('manager_id')->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('property_type', 20)->nullable()->after('supervisor_id');
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->date('started_on')->nullable();
            $table->date('finished_on')->nullable();
        });

        Schema::create('phase_templates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 120);
            // Null is the one used when the kind of unit has none of its own.
            $table->string('property_type', 20)->nullable()->index();
            $table->json('phases');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('phase_templates')->insert([
            'ulid' => (string) Str::ulid(),
            'name' => 'المراحل الأساسية',
            'phases' => json_encode(array_map(static fn (string $name): array => ['name' => $name, 'tasks' => []], self::PHASES), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('project_phases', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name', 160);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('sort')->default(0);
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->date('started_on')->nullable();
            $table->date('finished_on')->nullable();
            $table->timestamps();
        });

        Schema::create('phase_tasks', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_phase_id')->constrained('project_phases')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('title', 200);
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('site_check_ins', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            // The day in Cairo, so once a day means the supervisor's day.
            $table->date('day');
            $table->dateTime('checked_in_at');
            $table->timestamps();

            $table->unique(['project_id', 'user_id', 'day']);
        });

        Schema::create('daily_reports', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->uuid('client_id')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('day');
            $table->text('note')->nullable();
            $table->dateTime('reported_at');
            $table->timestamps();

            $table->index(['project_id', 'day']);
        });

        Schema::create('site_issues', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->uuid('client_id')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('title', 160);
            $table->text('details')->nullable();
            $table->dateTime('reported_at');
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('report_photos', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->uuid('client_id')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            // One of the two. A photo of an issue is never shown to the customer.
            $table->foreignId('daily_report_id')->nullable()->constrained('daily_reports')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('site_issue_id')->nullable()->constrained('site_issues')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedInteger('position')->default(0);
            $table->dateTime('hidden_at')->nullable();
            $table->timestamps();
        });

        Schema::create('material_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->uuid('client_id')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('quantity', 80);
            $table->date('needed_by')->nullable();
            $table->string('status', 20)->index();
            $table->dateTime('requested_at');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('change_orders', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description');
            // Piasters.
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('extra_days')->default(0);
            $table->string('status', 20)->index();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('answered_by')->nullable()->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('answered_at')->nullable();
            $table->string('answer_ip', 45)->nullable();
            $table->string('answer_user_agent', 500)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->dateTime('executed_at')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_messages', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnUpdate()->cascadeOnDelete();
            // One of the two wrote it.
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('body');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['project_messages', 'change_orders', 'material_requests', 'report_photos', 'site_issues', 'daily_reports', 'site_check_ins', 'phase_tasks', 'project_phases', 'phase_templates'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropColumn(['property_type', 'planned_start', 'planned_end', 'started_on', 'finished_on']);
        });
    }
};
