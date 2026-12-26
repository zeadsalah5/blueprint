<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\SiteChrome;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Rules\EgyptianMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A submission from one of the short public forms.
 *
 * Only the fields the short CTA form and the contact page collect. The
 * seven-step wizard keeps its state in a Livewire component and validates a
 * step at a time, so it does not come through here.
 *
 * Services and areas arrive as **slugs**, not ids: a form should not carry
 * internal sequential keys, and an unknown slug becomes a validation message
 * rather than a foreign-key error.
 */
class StoreLeadRequest extends FormRequest
{
    /** The hidden field a human never fills in. */
    public const string HONEYPOT = 'website_url';

    /** When the form was rendered, signed, so "too fast" can be measured. */
    public const string TIMER = 'loaded_at';

    /** What a message can be about, as the board lists them. */
    public const array SUBJECTS = ['service', 'visit', 'project', 'maintenance', 'other'];

    /**
     * The contact form keeps its errors apart, so a failed message does not
     * light up the short form elsewhere on the page.
     */
    protected function prepareForValidation(): void
    {
        if ($this->isContact()) {
            $this->errorBag = 'lead_contact';
        }
    }

    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().($this->isContact() ? '#form' : '');
    }

    private function isContact(): bool
    {
        return $this->input('form') === 'contact';
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $chrome = app(SiteChrome::class);

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', new EgyptianMobile],
            'whatsapp' => ['nullable', 'string', new EgyptianMobile],
            'email' => ['nullable', 'email:rfc,filter', 'max:190'],

            'service' => ['nullable', 'string', Rule::in(array_keys($chrome->serviceOptions()))],
            'area' => ['nullable', 'string', Rule::in(array_keys($chrome->areaOptions()))],

            'details' => ['nullable', 'string', 'max:2000'],

            'subject' => [Rule::requiredIf($this->isContact()), 'nullable', Rule::in(self::SUBJECTS)],
            'message' => [Rule::requiredIf($this->isContact()), 'nullable', 'string', 'min:10', 'max:1000'],

            // The lawful basis for ringing them. Not a formality: nothing in
            // the pipeline may call a lead that did not agree to be called.
            'consent' => ['accepted'],

            // A bot fills every field it finds, including the one hidden from
            // people. Must be absent or empty.
            self::HONEYPOT => ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.accepted' => (string) __('validation.crm.consent'),
            self::HONEYPOT.'.prohibited' => (string) __('validation.crm.spam'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => (string) __('qfName'),
            'phone' => (string) __('qfPhone'),
            'whatsapp' => (string) __('qfWhats'),
            'email' => (string) __('qfEmail'),
            'service' => (string) __('qfSvc'),
            'area' => (string) __('qfArea'),
            'details' => (string) __('qfDetails'),
            'subject' => (string) __('contact.subject'),
            'message' => (string) __('contact.message'),
        ];
    }

    /** The subject has no column of its own, so it heads the message. In Arabic: staff read it. */
    private function details(): ?string
    {
        if ($this->filled('message')) {
            return __('contact.subjects.'.$this->string('subject'), [], 'ar')."\n\n".$this->string('message');
        }

        return $this->filled('details') ? $this->string('details')->toString() : null;
    }

    /**
     * The validated submission, with slugs resolved to the keys the pipeline
     * stores.
     */
    public function toSubmission(LeadSource $source): LeadSubmission
    {
        $serviceSlug = $this->string('service')->toString();
        $areaSlug = $this->string('area')->toString();

        return new LeadSubmission(
            name: $this->string('name')->toString(),
            phone: $this->string('phone')->toString(),
            source: $source,
            whatsapp: $this->filled('whatsapp') ? $this->string('whatsapp')->toString() : null,
            email: $this->filled('email') ? $this->string('email')->toString() : null,
            serviceId: $serviceSlug === '' ? null : Service::query()->where('slug', $serviceSlug)->value('id'),
            areaId: $areaSlug === '' ? null : Area::query()->where('slug', $areaSlug)->value('id'),
            details: $this->details(),
            consented: true,
        );
    }
}
