<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Projects\Actions\MarkMessagesRead;
use Finishing\Projects\Actions\PostMessage;
use Finishing\Projects\Mail\MessageForCustomer;
use Finishing\Projects\Mail\MessageForManager;
use Finishing\Projects\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

beforeEach(fn () => Support::fakes());

it('tells the manager once until they have read, without the words', function (): void {
    $project = Support::started();
    $post = app(PostMessage::class);
    $post->handle($project, $project->customer, 'سؤال خاص جدًا');
    $post->handle($project, $project->customer, 'وكمان سؤال');

    Mail::assertQueued(MessageForManager::class, 1);
    Mail::assertQueued(MessageForManager::class, fn (MessageForManager $mail): bool => $mail->hasTo(Support::manager($project)->email));
    (new MessageForManager($project))->assertSeeInHtml($project->reference)->assertDontSeeInHtml('سؤال خاص جدًا');

    app(MarkMessagesRead::class)->handle($project, byCustomer: false);
    $post->handle($project, $project->customer, 'سؤال جديد');
    Mail::assertQueued(MessageForManager::class, 2);

    // Answering is reading, so what comes after it is news again.
    $post->handle($project, Support::manager($project), 'رد');
    $post->handle($project, $project->customer, 'شكرًا');
    Mail::assertQueued(MessageForManager::class, 3);
});

it('tells the customer while the portal is open', function (): void {
    $project = Support::started();
    $post = app(PostMessage::class);
    $post->handle($project, Support::manager($project), 'أهلًا');
    Mail::assertNotQueued(MessageForCustomer::class);

    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    app(MarkMessagesRead::class)->handle($project, byCustomer: true);
    $post->handle($project, Support::manager($project), 'ميعاد التسليم اتحدد');
    $post->handle($project, Support::manager($project), 'يوم الخميس');
    Mail::assertQueued(MessageForCustomer::class, 1);
    Mail::assertQueued(MessageForCustomer::class, fn (MessageForCustomer $mail): bool => $mail->hasTo((string) $project->customer->email));
    (new MessageForCustomer($project))->assertSeeInHtml('/portal/projects/'.$project->ulid)->assertDontSeeInHtml('ميعاد التسليم');
});

it('writes to nobody who cannot be reached', function (): void {
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    $project = Support::started();
    $manager = Support::manager($project);
    $manager->update(['is_active' => false]);
    $project->customer->update(['email' => null]);

    app(PostMessage::class)->handle($project, $project->customer, 'سؤال');
    app(PostMessage::class)->handle($project->refresh(), $manager, 'رد');
    Mail::assertNotQueued(MessageForManager::class);
    Mail::assertNotQueued(MessageForCustomer::class);
});
