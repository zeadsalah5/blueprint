<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Projects\Actions\ApproveChangeOrder;
use Finishing\Projects\Actions\ExecuteChangeOrder;
use Finishing\Projects\Actions\ProposeChangeOrder;
use Finishing\Projects\Actions\RejectChangeOrder;
use Finishing\Projects\Actions\WithdrawChangeOrder;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Mail\ChangeOrderAnswer;
use Finishing\Projects\Mail\ChangeOrderForCustomer;
use Finishing\Projects\Models\ChangeOrder;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Tests\Support;
use Finishing\Sales\Contracts\SignedContracts;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\ContractAddendum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Pennant\Feature;

uses(RefreshDatabase::class);

beforeEach(fn () => Support::fakes());

function extraWork(Project $project): ChangeOrder
{
    return app(ProposeChangeOrder::class)->handle($project, 'سقف معلق', 'سقف جبس في الريسبشن', 750_050, 5, $project->manager_id);
}

it('adds approved work to the contract once, and leaves what was signed alone', function (): void {
    $project = Support::started();
    $contract = Contract::query()->findOrFail($project->contract_id);
    $signed = [$contract->total, $contract->body, $contract->fingerprint, $contract->milestones()->pluck('amount')->all()];
    $order = extraWork($project);
    $approve = app(ApproveChangeOrder::class);

    $approve->handle($order, Support::answer($project));
    $approve->handle($order, Support::answer($project));

    $book = app(SignedContracts::class)->find($project->contract_id);
    expect(ContractAddendum::query()->count())->toBe(1)
        ->and($book?->extras)->toBe(750_050)
        ->and($book?->total())->toBe($signed[0] + 750_050)
        ->and(array_sum(array_column($book->payments ?? [], 'amount')))->toBe($signed[0] + 750_050);

    $after = Contract::query()->findOrFail($project->contract_id);
    expect([$after->total, $after->body, $after->fingerprint, $after->milestones()->pluck('amount')->all()])->toBe($signed)
        ->and($project->refresh()->planned_end?->toDateString())->toBe('2026-03-06');

    $order->refresh();
    expect($order->status)->toBe(ChangeOrderStatus::Approved)
        ->and($order->answered_by)->toBe($project->customer_id)
        ->and($order->answer_ip)->toBe('192.0.2.9')
        ->and($order->answered_at)->not->toBeNull();
});

it('cannot be done without the customer\'s approval', function (): void {
    $project = Support::started();
    $execute = app(ExecuteChangeOrder::class);
    $order = extraWork($project);
    expect(projectProblem(fn () => $execute->handle($order, $project->manager_id)))->toBe(ProjectProblem::NotApproved);

    app(RejectChangeOrder::class)->handle($order, Support::answer($project), 'غالي');
    expect(projectProblem(fn () => $execute->handle($order, $project->manager_id)))->toBe(ProjectProblem::NotApproved)
        ->and($order->refresh()->status)->toBe(ChangeOrderStatus::Rejected)
        ->and(ContractAddendum::query()->count())->toBe(0);

    $approved = extraWork($project);
    app(ApproveChangeOrder::class)->handle($approved, Support::answer($project));
    $execute->handle($approved, $project->manager_id);
    expect($approved->refresh()->status)->toBe(ChangeOrderStatus::Executed);
});

it('is answered by its own customer, and only while it is open', function (): void {
    $project = Support::started();
    $stranger = Support::answer(Support::planned());
    $order = extraWork($project);

    expect(projectProblem(fn () => app(ApproveChangeOrder::class)->handle($order, $stranger)))->toBe(ProjectProblem::NotYours)
        ->and(projectProblem(fn () => app(RejectChangeOrder::class)->handle($order, $stranger, null)))->toBe(ProjectProblem::NotYours);

    app(WithdrawChangeOrder::class)->handle($order);
    expect(projectProblem(fn () => app(ApproveChangeOrder::class)->handle($order, Support::answer($project))))->toBe(ProjectProblem::AlreadyAnswered)
        ->and(projectProblem(fn () => app(WithdrawChangeOrder::class)->handle($order)))->toBe(ProjectProblem::AlreadyAnswered)
        ->and(ContractAddendum::query()->count())->toBe(0);
});

it('is never edited, deleted or free', function (): void {
    $order = extraWork(Support::started());

    expect(fn () => $order->update(['amount' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $order->refresh()->delete())->toThrow(LogicException::class)
        ->and(fn () => app(ProposeChangeOrder::class)->handle($order->project, 'x', 'y', 0, 0, null))->toThrow(InvalidArgumentException::class);
});

it('is announced to the customer while the portal is open, and the answer to the manager', function (): void {
    $project = Support::started();
    extraWork($project);
    Mail::assertNotQueued(ChangeOrderForCustomer::class);

    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    $order = extraWork($project);
    Mail::assertQueued(ChangeOrderForCustomer::class, fn (ChangeOrderForCustomer $mail): bool => $mail->hasTo((string) $project->customer->email));
    (new ChangeOrderForCustomer($order))->assertSeeInHtml('سقف معلق')->assertDontSeeInHtml('7,500');

    app(RejectChangeOrder::class)->handle($order, Support::answer($project), 'مش دلوقتي');
    Mail::assertQueued(ChangeOrderAnswer::class, fn (ChangeOrderAnswer $mail): bool => $mail->hasTo(Support::manager($project)->email));
    (new ChangeOrderAnswer($order->refresh()))->assertSeeInHtml('مش دلوقتي');
});
