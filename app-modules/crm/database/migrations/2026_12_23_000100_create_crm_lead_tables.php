<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The enquiries the site produces, and what happens to them afterwards.
 *
 * A lead is a **snapshot**, not a view onto a customer. The name, phone and
 * WhatsApp number are stored on the row even when `customer_id` is set,
 * because the customer record is edited over time and a lead has to keep
 * saying what the person actually typed on the day. Linking without copying
 * would silently rewrite history every time someone fixed a spelling.
 *
 * Attribution is split in two on purpose. `source` is which of our own forms
 * produced the row, set by our code. The UTM, referrer and gclid columns are
 * which marketing channel sent the visitor, read from their session. One
 * column could only ever answer one of those two questions — see the comment
 * on `LeadSource`.
 *
 * Money is integer piasters (CLAUDE.md), so a budget range is two bigints and
 * never a float.
 *
 * Every foreign key out of this module points at `catalog` or `identity`,
 * which are the modules every other one may depend on (ADR 51). Nothing here
 * points at `portfolio` or `content`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // What the customer is told to quote back at us. Generated after
            // the row commits, so a reference never exists for a lead that
            // was rolled back.
            $table->string('reference')->unique();

            $table->string('status')->index();
            $table->string('source')->index();

            // Matched or created on submit, by phone. Nullable because a lead
            // typed in by staff may never become a customer record.
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // The sales agent. Round-robin per area fills this; it stays null
            // when no agent covers the area, which the panel surfaces rather
            // than hiding.
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // The snapshot. `phone` is not unique: the same person is allowed
            // to ask twice, and merging that judgement belongs to a human.
            $table->string('name');
            $table->string('phone')->index();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();

            // What they want, as far as the form knows.
            $table->foreignId('service_id')
                ->nullable()
                ->constrained('services')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->foreignId('area_id')
                ->nullable()
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // "My area isn't listed" from the board. Free text on purpose: it
            // is a request to cover somewhere new, and forcing it into the
            // area tree would invent coverage the company has not agreed to.
            $table->string('area_note')->nullable();

            $table->string('property_type')->nullable();
            $table->unsignedInteger('size_sqm')->nullable();

            $table->foreignId('finishing_level_id')
                ->nullable()
                ->constrained('finishing_levels')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Piasters. Both nullable: the board lets a visitor skip the
            // budget question, and a guessed range is worse than none.
            $table->bigInteger('budget_min')->nullable();
            $table->bigInteger('budget_max')->nullable();

            // One of the configured start-time options, kept as the stored
            // key rather than its label so renaming a label is not a data
            // migration.
            $table->string('start_window')->nullable();

            $table->text('details')->nullable();

            // ---- how they got here -------------------------------------
            $table->text('landing_url')->nullable();
            $table->text('referrer_url')->nullable();
            $table->string('utm_source')->nullable()->index();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();
            $table->string('gclid')->nullable();
            $table->string('locale', 5)->nullable();

            // First touch is what started the relationship, last touch is what
            // closed it. Keeping both is the whole reason this is not one
            // column: the article that earned the trust and the ad that got
            // the click deserve different credit.
            $table->string('first_touch_source')->nullable();
            $table->string('last_touch_source')->nullable();

            // ---- consent -----------------------------------------------
            // Stored with the version of the policy that was shown, because
            // "they agreed" is worth nothing without "to what".
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_policy_version')->nullable();
            $table->string('consent_ip', 45)->nullable();

            // Required by the panel when the status becomes `lost`.
            $table->string('lost_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // The dashboard asks "how many leads of this status arrived this
            // month", and the agent's list asks "mine, newest first".
            $table->index(['status', 'created_at']);
            $table->index(['assigned_to', 'status']);
        });

        Schema::create('lead_notes', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('lead_id')
                ->constrained('leads')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // Who wrote it. Nullable so a note outlives the staff member who
            // left; the activity log keeps the audit trail either way.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->text('body');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['lead_id', 'created_at']);
        });

        Schema::create('engineer_slots', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            // The engineer or supervisor who would attend.
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // Stored UTC, shown Africa/Cairo (CLAUDE.md).
            //
            // `dateTime`, not `timestamp`, and for two reasons. MySQL and
            // MariaDB hand the second NOT NULL `TIMESTAMP` column in a table
            // an implicit `'0000-00-00 00:00:00'` default, which the
            // `NO_ZERO_DATE` mode this project runs with then refuses — so
            // `ends_at` would not create at all. And a slot is a future
            // appointment, which is the one kind of date a 2038 ceiling
            // actually reaches.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            // Which area this slot is offered for. Null means anywhere.
            $table->foreignId('area_id')
                ->nullable()
                ->constrained('areas')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Set when a lead takes the slot. The slot row is the booking:
            // a separate `site_visits` table would need the same engineer,
            // time and area columns and could disagree with this one about
            // whether the slot is free.
            $table->foreignId('lead_id')
                ->nullable()
                ->constrained('leads')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->timestamp('booked_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('reminded_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // "Which slots can this area still book, soonest first."
            $table->index(['starts_at', 'lead_id']);
            $table->index(['user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineer_slots');
        Schema::dropIfExists('lead_notes');
        Schema::dropIfExists('leads');
    }
};
