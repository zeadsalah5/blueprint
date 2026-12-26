@php
    use Finishing\Aftercare\Support\AftercareAccess;
    use Finishing\Core\ValueObjects\Money;
    use Finishing\Projects\Support\CustomerPayments;

    $money = fn (int $piasters): string => __('calc.amount', ['amount' => Money::fromPiasters($piasters)->format(withCurrency: false)]);
    $date = fn ($value): string => $value->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
@endphp
<div class="fa-stack fa-gap" data-live="project.{{ $ulid }}" data-live-cursor="{{ $cursor }}" data-live-wait="{{ $wait }}" x-on:live.debounce.300ms="$wire.$refresh()">
    <section class="fa-stack">
        <div>
            <h1 class="fa-title">{{ __('portal.project', ['reference' => $project->reference]) }}</h1>
            <p class="fa-muted">{{ collect([$project->property_type?->publicLabel(), $project->area?->name])->filter()->implode('، ') }}</p>
        </div>
        <div class="fa-card">
            <span class="fa-between"><strong>{{ __('portal.status.'.$project->status->value) }}</strong><b>{{ $project->progress() }}%</b></span>
            <span class="fa-meter"><progress max="100" value="{{ $project->progress() }}" aria-label="{{ __('portal.progress') }}"></progress></span>
            @if ($project->finished_on)
                <span class="fa-muted">{{ __('portal.finishedOn', ['date' => $date($project->finished_on)]) }}</span>
            @elseif ($project->planned_end)
                <span class="fa-muted">{{ __('portal.plannedEnd', ['date' => $date($project->planned_end)]) }}</span>
            @endif
            @if ($project->manager)
                <span class="fa-muted">{{ __('portal.manager', ['name' => $project->manager->name]) }}</span>
            @endif
        </div>
    </section>

    @if ($waiting->isNotEmpty())
        <section class="fa-stack" aria-labelledby="orders">
            <h2 class="fa-sub" id="orders">{{ __('portal.orders.waiting') }}</h2>
            @foreach ($waiting as $order)
                <article class="fa-card is-waiting" wire:key="order-{{ $order->ulid }}">
                    <strong>{{ $order->title }}</strong>
                    <p class="fa-text">{{ $order->description }}</p>
                    <span class="fa-between"><span>{{ __('portal.orders.amount') }}</span><b>{{ $money($order->amount) }}</b></span>
                    @if ($order->extra_days)
                        <span class="fa-between"><span>{{ __('portal.orders.days') }}</span><b>{{ $order->extra_days }}</b></span>
                    @endif
                    @if ($deciding === $order->ulid)
                        @if ($approving)
                            <p class="fa-text">{{ __('portal.orders.sure', ['amount' => $money($order->amount)]) }}</p>
                        @else
                            <div class="fld">
                                <label class="lbl" for="reason">{{ __('portal.orders.reason') }}</label>
                                <textarea class="inp" id="reason" wire:model="reason" maxlength="1000"></textarea>
                            </div>
                        @endif
                        @error('order') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                        <div class="fa-two">
                            <button class="btn btn-primary" type="button" wire:click="confirm" wire:loading.attr="disabled">{{ $approving ? __('portal.orders.confirm') : __('portal.orders.confirmReject') }}</button>
                            <button class="btn btn-quiet" type="button" wire:click="cancel">{{ __('portal.orders.back') }}</button>
                        </div>
                    @else
                        <div class="fa-two">
                            <button class="btn btn-primary" type="button" wire:click="decide('{{ $order->ulid }}', true)">{{ __('portal.orders.approve') }}</button>
                            <button class="btn btn-quiet" type="button" wire:click="decide('{{ $order->ulid }}', false)">{{ __('portal.orders.reject') }}</button>
                        </div>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if (CustomerPayments::areOpen())
        <livewire:portal-payments :project="$project" wire:key="payments" />
    @endif

    @if (AftercareAccess::isOpen())
        <livewire:portal-aftercare :project-id="$project->id" wire:key="aftercare" />
    @endif

    <section class="fa-stack" aria-labelledby="feed">
        <h2 class="fa-sub" id="feed">{{ __('portal.feed') }}</h2>
        @forelse ($days as $day => $reports)
            <article class="fa-card" wire:key="day-{{ $day }}">
                <h3 class="fa-day">{{ $date($reports->first()->day) }}</h3>
                @foreach ($reports as $report)
                    @if ($report->note)
                        <p class="fa-text">{{ $report->note }}</p>
                    @endif
                    @if ($report->photos->isNotEmpty())
                        <div class="fa-photos">
                            @foreach ($report->photos as $photo)
                                <a class="fa-photo" href="{{ $photo->url(1600) }}" target="_blank" rel="noopener" wire:key="photo-{{ $photo->ulid }}">
                                    <img src="{{ $photo->url(400) }}" alt="{{ __('portal.photo', ['n' => $loop->iteration, 'date' => $date($report->day)]) }}" width="400" height="400" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </article>
        @empty
            <p class="fa-empty">{{ __('portal.noReports') }}</p>
        @endforelse
        @if ($hasMore)
            <button class="btn btn-secondary" type="button" wire:click="more">{{ __('portal.more') }}</button>
        @endif
    </section>

    @if ($project->phases->isNotEmpty())
        <section class="fa-stack" aria-labelledby="phases">
            <h2 class="fa-sub" id="phases">{{ __('field.phases') }}</h2>
            <div class="fa-card">
                @foreach ($project->phases as $phase)
                    <div class="fa-phase" wire:key="phase-{{ $phase->ulid }}">
                        <span>{{ $phase->name }}</span>
                        <span class="fa-meter"><progress max="100" value="{{ $phase->progress }}" aria-label="{{ $phase->name }}"></progress><b>{{ $phase->progress }}%</b></span>
                        @if ($phase->finished_on)
                            <span class="fa-muted">{{ __('portal.phaseDone', ['date' => $date($phase->finished_on)]) }}</span>
                        @elseif ($phase->planned_end)
                            <span class="fa-muted">{{ __('portal.phasePlanned', ['date' => $date($phase->planned_end)]) }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="fa-stack" aria-labelledby="papers">
        <h2 class="fa-sub" id="papers">{{ __('portal.papers') }}</h2>
        @if ($contract)
            <div class="fa-card">
                <span class="fa-between"><span>{{ __('portal.contractTotal') }}</span><b>{{ $money($contract->signedTotal) }}</b></span>
                @if ($contract->extras)
                    <span class="fa-between"><span>{{ __('portal.extras') }}</span><b>{{ $money($contract->extras) }}</b></span>
                    <span class="fa-between fa-total"><span>{{ __('portal.total') }}</span><b>{{ $money($contract->total()) }}</b></span>
                @endif
                @unless (CustomerPayments::areOpen())
                    <h3 class="fa-day">{{ __('portal.payments') }}</h3>
                    @foreach ($contract->payments as $payment)
                        <span class="fa-between"><span>{{ $payment['name'] }}</span><b>{{ $money($payment['amount']) }}</b></span>
                    @endforeach
                @endunless
            </div>
            <div class="fa-two">
                <a class="btn btn-quiet" href="{{ route('filament.portal.document', [$ulid, 'contract']) }}">{{ __('portal.contract') }}</a>
                <a class="btn btn-quiet" href="{{ route('filament.portal.document', [$ulid, 'quotation']) }}">{{ __('portal.quotation') }}</a>
            </div>
        @endif
        @foreach ($answered as $order)
            <div class="fa-card" wire:key="answered-{{ $order->ulid }}">
                <span class="fa-between"><strong>{{ $order->title }}</strong><b>{{ $money($order->amount) }}</b></span>
                <span class="fa-muted">{{ __('portal.order.'.$order->status->value, ['date' => $order->answered_at ? $date($order->answered_at->timezone('Africa/Cairo')) : '']) }}</span>
            </div>
        @endforeach
    </section>

    <section class="fa-stack" aria-labelledby="messages">
        <h2 class="fa-sub" id="messages">{{ __('portal.messages.title') }}</h2>
        <div class="fa-chat" role="log">
            @forelse ($messages as $line)
                <div @class(['fa-line', 'is-mine' => $line->isFromCustomer()]) wire:key="message-{{ $line->ulid }}">
                    <span class="fa-muted">{{ $line->isFromCustomer() ? __('portal.messages.you') : $line->user?->name }} · <bdi>{{ $line->created_at->timezone('Africa/Cairo')->locale(app()->getLocale())->isoFormat('D MMM، h:mm a') }}</bdi></span>
                    <p class="fa-text">{{ $line->body }}</p>
                </div>
            @empty
                <p class="fa-muted">{{ __('portal.messages.none') }}</p>
            @endforelse
        </div>
        <form class="fld" wire:submit="send">
            <label class="lbl" for="message">{{ __('portal.messages.label') }}</label>
            <textarea class="inp" id="message" wire:model="message" maxlength="2000"></textarea>
            @error('message') <p class="emsg" role="alert">{{ $message }}</p> @enderror
            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="send">{{ __('portal.messages.send') }}</button>
        </form>
    </section>
</div>
