@php
    use Finishing\Aftercare\Enums\Coverage;
    use Finishing\Aftercare\Enums\MaintenanceStatus;
    use Finishing\Aftercare\Enums\VisitStatus;
    use Finishing\Aftercare\Livewire\PortalAftercare;
    use Finishing\Core\ValueObjects\Money;

    $money = fn (int $piasters): string => __('calc.amount', ['amount' => Money::fromPiasters($piasters)->format(withCurrency: false)]);
    $date = fn ($value): string => $value->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
    $time = fn ($value): string => $value->copy()->timezone('Africa/Cairo')->locale(app()->getLocale())->isoFormat('h:mm a');
@endphp
{{-- The page's one listener is the project's own element. Its news reaches here as it bubbles. --}}
<div x-on:live.window.debounce.300ms="$wire.$refresh()">
    @if ($open)
        <section class="fa-stack" id="aftercare" aria-labelledby="aftercare-title">
            <h2 class="fa-sub" id="aftercare-title">{{ __('aftercare.title') }}</h2>

            @if ($warranty)
                <div class="fa-card">
                    <h3 class="fa-day">{{ __('aftercare.warranty', ['reference' => $warranty->reference]) }}</h3>
                    @foreach ($warranty->items as $row)
                        <div wire:key="item-{{ $row->ulid }}">
                            <span>{{ $row->name }}</span>
                            <span class="fa-muted fa-below">{{ __($row->isCoveredOn($today) ? 'aftercare.until' : 'aftercare.ended', ['date' => $date($row->ends_on)]) }}</span>
                        </div>
                    @endforeach
                    <a class="btn btn-quiet" href="{{ route('filament.portal.warranty', [$project->ulid, $warranty->ulid]) }}">{{ __('aftercare.download') }}</a>
                </div>
            @elseif ($canAsk)
                <p class="fa-muted">{{ __('aftercare.noWarranty') }}</p>
            @endif

            @foreach ($requests as $row)
                <article @class(['fa-card', 'is-waiting' => $row->status === MaintenanceStatus::AwaitingCustomer]) wire:key="request-{{ $row->ulid }}">
                    <strong>{{ $row->category }}</strong>
                    <span class="fa-muted">{{ $row->reference }} — {{ __('aftercare.status.'.$row->status->value) }}</span>
                    <p class="fa-text">{{ $row->description }}</p>
                    @if ($row->photos->isNotEmpty())
                        <div class="fa-photos">
                            @foreach ($row->photos as $photo)
                                <a class="fa-photo" href="{{ $photo->url(1600) }}" target="_blank" rel="noopener" wire:key="photo-{{ $photo->ulid }}"><img src="{{ $photo->url(400) }}" alt="{{ __('aftercare.photoBefore', ['n' => $loop->iteration]) }}" width="400" height="400" loading="lazy"></a>
                            @endforeach
                        </div>
                    @endif
                    <span class="fa-muted">{{ __('aftercare.coverage.'.$row->coverage->value) }}@if ($row->coverage_reason) — {{ $row->coverage_reason }}@endif</span>

                    @if ($row->visit)
                        <span class="fa-between"><span>{{ __('aftercare.visit') }}</span><b>{{ $row->visit->starts_at->copy()->timezone('Africa/Cairo')->locale(app()->getLocale())->isoFormat('dddd D MMMM') }}</b></span>
                        <span class="fa-muted">{{ __('aftercare.window', ['from' => $time($row->visit->starts_at), 'to' => $time($row->visit->ends_at)]) }}</span>
                    @endif

                    @foreach ($row->visits->where('status', VisitStatus::Completed) as $visit)
                        <div class="fa-stack fa-total" wire:key="visit-{{ $visit->ulid }}">
                            <h3 class="fa-day">{{ __('aftercare.visitDone', ['date' => $date($visit->completed_at->copy()->timezone('Africa/Cairo'))]) }}</h3>
                            <p class="fa-text">{{ $visit->note }}</p>
                            @if ($visit->photos->isNotEmpty())
                                <div class="fa-photos">
                                    @foreach ($visit->photos as $photo)
                                        <a class="fa-photo" href="{{ $photo->url(1600) }}" target="_blank" rel="noopener" wire:key="photo-{{ $photo->ulid }}"><img src="{{ $photo->url(400) }}" alt="{{ __('aftercare.photoAfter', ['n' => $loop->iteration]) }}" width="400" height="400" loading="lazy"></a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if ($row->price !== null)
                        <span class="fa-between"><span>{{ __('aftercare.price') }}</span><b>{{ $money($row->price) }}</b></span>
                    @endif
                    @if ($row->status === MaintenanceStatus::Cancelled && $row->cancel_reason)
                        <p class="fa-text">{{ $row->cancel_reason }}</p>
                    @endif

                    @if ($deciding === $row->ulid)
                        @if ($decision === 'approve')
                            <p class="fa-text">{{ __('aftercare.sure', ['amount' => $money($price)]) }}</p>
                        @else
                            <div class="fld">
                                <label class="lbl" for="aftercare-reason">{{ __('portal.orders.reason') }}</label>
                                <textarea class="inp" id="aftercare-reason" wire:model="reason" maxlength="490"></textarea>
                            </div>
                        @endif
                        @error('decision') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                        <div class="fa-two">
                            <button class="btn btn-primary" type="button" wire:click="confirm" wire:loading.attr="disabled">{{ __('aftercare.confirm.'.$decision) }}</button>
                            <button class="btn btn-quiet" type="button" wire:click="clear">{{ __('portal.orders.back') }}</button>
                        </div>
                    @elseif ($row->status === MaintenanceStatus::AwaitingCustomer)
                        <div class="fa-two">
                            <button class="btn btn-primary" type="button" wire:click="decide('{{ $row->ulid }}', 'approve')">{{ __('aftercare.approve') }}</button>
                            <button class="btn btn-quiet" type="button" wire:click="decide('{{ $row->ulid }}', 'decline')">{{ __('portal.orders.reject') }}</button>
                        </div>
                    @elseif ($row->status->isOpen() && ! $row->visit)
                        <button class="fa-back" type="button" wire:click="decide('{{ $row->ulid }}', 'cancel')">{{ __('aftercare.cancel') }}</button>
                    @endif
                </article>
            @endforeach

            @if ($canAsk && $entryKey === null)
                <button class="btn btn-secondary" type="button" wire:click="start">{{ __('aftercare.ask') }}</button>
            @elseif ($canAsk)
                <form class="fa-card" wire:submit="send" x-data="{ busy: false, failed: false }"
                    x-on:livewire-upload-start="busy = true; failed = false" x-on:livewire-upload-finish="busy = false" x-on:livewire-upload-error="busy = false; failed = true">
                    <h3 class="fa-day">{{ __('aftercare.ask') }}</h3>
                    <div class="fld">
                        <label class="lbl" for="aftercare-item">{{ __('aftercare.item') }}</label>
                        <select class="inp" id="aftercare-item" wire:model.live="item">
                            <option value="">{{ __('aftercare.chooseItem') }}</option>
                            @foreach ($warranty?->items ?? [] as $option)
                                <option value="{{ $option->ulid }}">{{ $option->name }}</option>
                            @endforeach
                            <option value="{{ PortalAftercare::OTHER }}">{{ __('aftercare.other') }}</option>
                        </select>
                        @error('item') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                    </div>
                    @if ($chosen)
                        <div @class(['qt-msg', 'is-ok' => $chosen->coverage === Coverage::Covered, 'is-warn' => $chosen->coverage === Coverage::Paid]) role="status">
                            <p>{{ __($chosen->coverage === Coverage::Covered ? 'aftercare.willBeCovered' : 'aftercare.willBePaid') }}</p>
                        </div>
                    @endif
                    <div class="fld">
                        <label class="lbl" for="aftercare-description">{{ __('aftercare.description') }}</label>
                        <textarea class="inp" id="aftercare-description" wire:model="description" maxlength="2000"></textarea>
                        @error('description') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="fld">
                        <label class="lbl" for="aftercare-urgency">{{ __('aftercare.urgency') }}</label>
                        <select class="inp" id="aftercare-urgency" wire:model="urgency">
                            <option value="normal">{{ __('aftercare.urgency.normal') }}</option>
                            <option value="urgent">{{ __('aftercare.urgency.urgent') }}</option>
                        </select>
                    </div>
                    @if ($pictures)
                        <div class="fa-photos">
                            @foreach ($pictures as $index => $file)
                                <div class="fa-photo" wire:key="new-{{ $file->getFilename() }}">
                                    <img src="{{ $file->temporaryUrl() }}" alt="{{ __('aftercare.photoBefore', ['n' => $loop->iteration]) }}">
                                    <button type="button" wire:click="removePicture({{ $index }})" aria-label="{{ __('field.removePhoto') }}">×</button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if (count($pictures) < PortalAftercare::MOST_PICTURES)
                        <label class="btn btn-secondary fa-choose">
                            <span x-show="! busy">{{ __('aftercare.addPicture', ['count' => PortalAftercare::MOST_PICTURES]) }}</span>
                            <span x-show="busy" x-cloak role="status">{{ __('portal.pay.uploading') }}</span>
                            <input class="fa-file" type="file" accept="image/jpeg,image/png,image/webp" data-shrink x-on:shrinking="busy = true; failed = false" wire:model="picture">
                        </label>
                    @endif
                    <p class="emsg" role="alert" x-show="failed" x-cloak>{{ __('portal.pay.uploadFailed') }}</p>
                    @error('picture') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                    @error('form') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                    <div class="fa-two">
                        <button class="btn btn-primary" type="submit" x-bind:disabled="busy" wire:loading.attr="disabled" wire:target="send">{{ __('aftercare.send') }}</button>
                        <button class="btn btn-quiet" type="button" wire:click="clear">{{ __('portal.orders.back') }}</button>
                    </div>
                </form>
            @endif
        </section>
    @endif
</div>
