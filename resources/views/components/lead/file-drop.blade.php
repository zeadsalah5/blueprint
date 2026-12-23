{{--
    The wizard's upload step.

    Files are sent one at a time, not as a batch: a batch is a single request,
    and a few phone photos together would pass the host's post_max_size and be
    dropped by PHP with no message at all.
--}}
@props([
    'files' => [],
    'types' => [],
    'limitKb' => 0,
])

@php
    $limit = \Finishing\Crm\Support\DraftFiles::megabytes($limitKb);
@endphp

<div
    class="col"
    style="gap: 14px"
    x-data="{
        over: false, name: '', pct: 0, errors: [],
        async send(list) {
            this.errors = [];
            await this.$wire.clearUploadErrors();
            for (const file of Array.from(list)) {
                if (file.size > {{ $limitKb * 1024 }}) {
                    this.errors.push(file.name + ': ' + @js(__('quote.file.tooBig', ['max' => $limit])));
                    continue;
                }
                this.name = file.name; this.pct = 0;
                await new Promise(done => this.$wire.upload('upload', file, done,
                    () => { this.errors.push(file.name + ': ' + @js(__('quote.file.failed'))); done(); },
                    e => { this.pct = e.detail.progress; }));
            }
            this.name = '';
        },
    }"
>
    <p class="t-caption t-muted" style="margin: 0">{{ __('quote.file.optional') }}</p>

    <div class="drop" :class="{ over }"
        x-on:dragover.prevent="over = true" x-on:dragleave="over = false"
        x-on:drop.prevent="over = false; name || send($event.dataTransfer.files)">
        <input type="file" multiple accept="{{ collect($types)->map(fn (string $type): string => $type === 'jpg' ? '.jpg,.jpeg' : '.'.$type)->implode(',') }}"
            aria-label="{{ __('quote.file.drop') }}" :disabled="name !== ''"
            x-on:change="send($event.target.files).then(() => $refs.pick.value = '')" x-ref="pick">
        <x-ui.icon name="upload" size="lg" />
        <b>{{ __('quote.file.drop') }}</b>
        <span class="t-caption t-muted">{{ __('quote.file.hint', ['types' => mb_strtoupper(implode(' · ', $types)), 'max' => $limit]) }}</span>
        <span class="t-caption t-muted">{{ __('quote.file.kinds') }}</span>
    </div>

    <div x-show="name" x-cloak role="status" class="col" style="gap: 6px">
        <span class="t-caption">{{ __('quote.file.uploading') }}: <bdi x-text="name"></bdi></span>
        <span class="upbar" aria-hidden="true"><span :style="`inline-size: ${pct}%`"></span></span>
    </div>

    <div role="alert" class="col" style="gap: 6px">
        <template x-for="message in errors" :key="message"><span class="emsg"><x-ui.icon name="alert" size="sm" /><span x-text="message"></span></span></template>
        @foreach ($errors->get('upload') as $message)
            <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span>
        @endforeach
    </div>

    @if ($files !== [])
        <ul class="col" style="gap: 10px; margin: 0; padding: 0; list-style: none">
            @foreach ($files as $file)
                <li class="fitem" wire:key="file-{{ $file->id }}">
                    <span class="fthumb" aria-hidden="true">{{ mb_strtoupper($file->extension) }}</span>
                    <span class="col" style="gap: 2px; min-width: 0">
                        <span class="nm"><bdi>{{ $file->name }}</bdi></span>
                        <span class="t-caption t-muted"><bdi dir="ltr">{{ Number::fileSize($file->size) }}</bdi></span>
                    </span>
                    <button type="button" class="btn btn-quiet" wire:click="removeFile('{{ $file->id }}')"
                        aria-label="{{ __('quote.file.remove', ['name' => $file->name]) }}">
                        <x-ui.icon name="x" size="sm" />
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
