{{--
    The site supervisor's app.

    The phone keeps this page and opens it with no connection, so it holds no
    name, project or token: resources/js/field.js brings those in.
--}}
@php
    use Finishing\Core\Support\Locales;

    $locale = app()->getLocale();
    $words = collect(['app', 'hello', 'offline', 'signedOut', 'signedOutWaiting', 'refusedCount', 'sending', 'waitingCount',
        'checkedIn', 'notCheckedIn', 'reported', 'kept', 'label', 'kind.check_in', 'kind.report', 'kind.photo', 'kind.issue', 'kind.material', 'kind.visit', 'kind.visit_photo', 'visitKept', 'visitWindow',
        'tooManyPhotos', 'badPhoto', 'emptyReport', 'notKept', 'signOutWaiting', 'signOutOffline', 'discardSure'])
        ->mapWithKeys(fn (string $key): array => [$key => __('field.'.$key)]);
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::tag($locale) }}" dir="{{ Locales::direction($locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#354A40">
    <title>{{ __('field.name') }}</title>
    <link rel="manifest" href="/field/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/field-180.png">
    @vite(['resources/css/app.css', 'resources/css/field.css', 'resources/js/field.js'])
</head>
<body class="fa">
    <header class="fa-top">
        <a class="fa-brand" href="#/"><x-site.monogram :size="30" color="var(--color-canvas)" /><span>{{ __('field.app') }}</span></a>
        <button class="fa-link" type="button" data-do="sign-out">{{ __('field.signOut') }}</button>
    </header>

    <div class="fa-bar" id="bar" role="status" hidden>
        <span data-text="message"></span>
        <a class="fa-link" data-do="waiting" href="#/waiting" hidden>{{ __('field.show') }}</a>
        <a class="fa-link" data-do="sign-in" href="/field/login" hidden>{{ __('field.signIn') }}</a>
    </div>

    <main class="fa-main" id="screen"><noscript>{{ __('field.noScript') }}</noscript></main>

    <script type="application/json" id="words">@json($words, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>

    <template id="t-home">
        <section class="fa-stack">
            <h1 class="fa-title" tabindex="-1" data-text="hello"></h1>
            <h2 class="fa-sub" data-visits-title>{{ __('field.visits') }}</h2>
            <div class="fa-stack" data-visits></div>
            <h2 class="fa-sub" data-projects-title>{{ __('field.projects') }}</h2>
            <p class="fa-empty" data-empty>{{ __('field.noProjects') }}</p>
            <div class="fa-stack" data-list></div>
        </section>
    </template>

    <template id="t-visit-card">
        <a class="fa-card" href="#/">
            <span class="fa-tag" data-urgent>{{ __('field.visitUrgent') }}</span>
            <strong data-text="category"></strong>
            <span data-text="when"></span>
            <span class="fa-muted" data-text="who"></span>
            <span class="fa-muted" data-text="state"></span>
        </a>
    </template>

    <template id="t-visit">
        <form class="fa-stack" data-kind="visit">
            <a class="fa-back" href="#/">{{ __('field.visits') }}</a>
            <div>
                <h1 class="fa-title" tabindex="-1" data-text="category"></h1>
                <p class="fa-muted" data-text="when"></p>
            </div>
            <div class="fa-card">
                <strong data-text="name"></strong>
                <a data-phone href="#/"></a>
                <span class="fa-muted" data-text="place"></span>
                <p class="fa-text" data-text="instructions"></p>
            </div>
            <div class="fa-card">
                <h2 class="fa-day">{{ __('field.visitProblem') }}</h2>
                <p class="fa-text" data-text="description"></p>
                <div class="fa-photos" data-before></div>
            </div>
            <div class="fld">
                <label class="lbl" for="visit-note">{{ __('field.visitNote') }}</label>
                <textarea class="inp" id="visit-note" name="note" maxlength="2000" required></textarea>
                <span class="hint">{{ __('field.visitNoteHint') }}</span>
            </div>
            <fieldset class="fld">
                <legend class="lbl">{{ __('field.visitSolved') }}</legend>
                <label class="fa-pick"><input type="radio" name="solved" value="yes" required>{{ __('field.visitYes') }}</label>
                <label class="fa-pick"><input type="radio" name="solved" value="no" required>{{ __('field.visitNo') }}</label>
            </fieldset>
            <div class="fld">
                <span class="lbl">{{ __('field.photos') }}</span>
                <div class="fa-photos" data-photos></div>
                <label class="btn btn-secondary fa-choose">{{ __('field.addPhotos') }}<input class="fa-file" type="file" accept="image/*" multiple data-choose></label>
            </div>
            <p class="emsg" role="alert" data-error hidden></p>
            <button class="btn btn-primary" type="submit">{{ __('field.save') }}</button>
        </form>
    </template>

    <template id="t-project-card">
        <a class="fa-card" href="#/">
            <strong data-text="name"></strong>
            <span class="fa-muted" data-text="place"></span>
            <span class="fa-meter"><progress max="100" value="0" data-meter></progress><b data-text="progress"></b></span>
            <span class="fa-muted" data-text="status"></span>
        </a>
    </template>

    <template id="t-project">
        <section class="fa-stack">
            <a class="fa-back" href="#/">{{ __('field.projects') }}</a>
            <div>
                <h1 class="fa-title" tabindex="-1" data-text="name"></h1>
                <p class="fa-muted" data-text="place"></p>
            </div>
            <div class="fa-card">
                <span data-text="status"></span>
                <span class="fa-muted" data-text="reported"></span>
                <button class="btn btn-secondary" type="button" data-do="check-in">{{ __('field.checkIn') }}</button>
            </div>
            <a class="btn btn-primary" data-form="report" href="#/">{{ __('field.report') }}</a>
            <div class="fa-two">
                <a class="btn btn-quiet" data-form="issue" href="#/">{{ __('field.issue') }}</a>
                <a class="btn btn-quiet" data-form="material" href="#/">{{ __('field.material') }}</a>
            </div>
            <h2 class="fa-sub">{{ __('field.phases') }}</h2>
            <div class="fa-card" data-phases></div>
        </section>
    </template>

    <template id="t-phase">
        <div class="fa-phase">
            <span data-text="name"></span>
            <span class="fa-meter"><progress max="100" value="0" data-meter></progress><b data-text="progress"></b></span>
        </div>
    </template>

    <template id="t-phase-input">
        <div class="fa-phase" data-row>
            <span class="fa-between"><span data-text="name"></span><b data-text="progress"></b></span>
            <input class="fa-range" type="range" min="0" max="100" step="5" data-phase="">
        </div>
    </template>

    <template id="t-form-report">
        <form class="fa-stack" data-kind="report">
            <a class="fa-back" data-back href="#/" data-text="name"></a>
            <h1 class="fa-title" tabindex="-1">{{ __('field.report') }}</h1>
            <div class="fld">
                <span class="lbl">{{ __('field.photos') }}</span>
                <div class="fa-photos" data-photos></div>
                <label class="btn btn-secondary fa-choose">{{ __('field.addPhotos') }}<input class="fa-file" type="file" accept="image/*" multiple data-choose></label>
                <span class="hint">{{ __('field.photosHint') }}</span>
            </div>
            <div class="fld">
                <label class="lbl" for="note">{{ __('field.note') }}</label>
                <textarea class="inp" id="note" name="note" maxlength="2000"></textarea>
            </div>
            <h2 class="fa-sub">{{ __('field.phases') }}</h2>
            <div class="fa-card" data-phases></div>
            <p class="emsg" role="alert" data-error hidden></p>
            <button class="btn btn-primary" type="submit">{{ __('field.save') }}</button>
        </form>
    </template>

    <template id="t-form-issue">
        <form class="fa-stack" data-kind="issue">
            <a class="fa-back" data-back href="#/" data-text="name"></a>
            <h1 class="fa-title" tabindex="-1">{{ __('field.issue') }}</h1>
            <p class="fa-muted">{{ __('field.internal') }}</p>
            <div class="fld">
                <label class="lbl" for="title">{{ __('field.issueTitle') }}</label>
                <input class="inp" id="title" name="title" maxlength="160" required>
            </div>
            <div class="fld">
                <label class="lbl" for="details">{{ __('field.details') }}</label>
                <textarea class="inp" id="details" name="details" maxlength="2000"></textarea>
            </div>
            <div class="fld">
                <span class="lbl">{{ __('field.photos') }}</span>
                <div class="fa-photos" data-photos></div>
                <label class="btn btn-secondary fa-choose">{{ __('field.addPhotos') }}<input class="fa-file" type="file" accept="image/*" multiple data-choose></label>
            </div>
            <p class="emsg" role="alert" data-error hidden></p>
            <button class="btn btn-primary" type="submit">{{ __('field.save') }}</button>
        </form>
    </template>

    <template id="t-form-material">
        <form class="fa-stack" data-kind="material">
            <a class="fa-back" data-back href="#/" data-text="name"></a>
            <h1 class="fa-title" tabindex="-1">{{ __('field.material') }}</h1>
            <p class="fa-muted">{{ __('field.internal') }}</p>
            <div class="fld">
                <label class="lbl" for="name">{{ __('field.materialName') }}</label>
                <input class="inp" id="name" name="name" maxlength="160" required>
            </div>
            <div class="fld">
                <label class="lbl" for="quantity">{{ __('field.quantity') }}</label>
                <input class="inp" id="quantity" name="quantity" maxlength="80" required>
            </div>
            <div class="fld">
                <label class="lbl" for="needed">{{ __('field.neededBy') }}</label>
                <input class="inp" id="needed" name="needed_by" type="date">
            </div>
            <p class="emsg" role="alert" data-error hidden></p>
            <button class="btn btn-primary" type="submit">{{ __('field.save') }}</button>
        </form>
    </template>

    <template id="t-photo">
        <div class="fa-photo"><img alt=""><button type="button" data-do="remove-photo" data-index="" aria-label="{{ __('field.removePhoto') }}">×</button></div>
    </template>

    <template id="t-waiting">
        <section class="fa-stack">
            <a class="fa-back" href="#/">{{ __('field.projects') }}</a>
            <h1 class="fa-title" tabindex="-1">{{ __('field.waiting') }}</h1>
            <p class="fa-muted">{{ __('field.waitingHint') }}</p>
            <button class="btn btn-primary" type="button" data-do="send-now">{{ __('field.sendNow') }}</button>
            <p class="fa-empty" data-empty>{{ __('field.nothingWaiting') }}</p>
            <div class="fa-stack" data-list></div>
        </section>
    </template>

    <template id="t-waiting-row">
        <div class="fa-card fa-row">
            <strong data-text="kind"></strong>
            <span class="fa-muted" data-text="label"></span>
            <span class="fa-state" data-text="state"></span>
            <div class="fa-two" data-actions>
                <button class="btn btn-sm btn-quiet" type="button" data-do="retry" data-id="">{{ __('field.retry') }}</button>
                <button class="btn btn-sm btn-quiet" type="button" data-do="discard" data-id="">{{ __('field.discard') }}</button>
            </div>
        </div>
    </template>
</body>
</html>
