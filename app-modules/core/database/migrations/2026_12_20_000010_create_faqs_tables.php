<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frequently asked questions, written once and attached to anything.
 *
 * Until now an FAQ was a row inside a JSON column on `areas` and on
 * `landing_pages`, and a Builder block on a service. The same question is
 * asked of a service, of the areas it is offered in and of the article about
 * it, so three copies had to be kept in step by hand — and an answer that
 * drifted in one of them was invisible.
 *
 * blueprint.md section 4 specifies the polymorphic table; this creates it and
 * the next migration moves the existing rows into it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->json('question');
            $table->json('answer');

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('faqables', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('faq_id')
                ->constrained('faqs')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // 160 rather than the default 255: with the id, a 255-character
            // utf8mb4 column would put the index past InnoDB's key limit.
            $table->string('faqable_type', 160);
            $table->unsignedBigInteger('faqable_id');

            // The order is per attachment, not per question: the same FAQ can
            // be third on a service page and first on an article.
            $table->unsignedSmallInteger('sort')->default(0);

            $table->timestamps();

            $table->unique(['faq_id', 'faqable_type', 'faqable_id'], 'faqables_unique');
            $table->index(['faqable_type', 'faqable_id', 'sort'], 'faqables_owner_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqables');
        Schema::dropIfExists('faqs');
    }
};
