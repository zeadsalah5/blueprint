<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The wording that was fixed in the language files, word for word, now the owner's to edit. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('homepage.quote_title', [
            'ar' => 'اطلب عرض سعر مجاني',
            'en' => 'Request a free quote',
        ]);
        $this->migrator->add('homepage.quote_text', [
            'ar' => 'اترك بياناتك وسيتواصل معك مسؤول المشروعات خلال يوم عمل.',
            'en' => 'Leave your details and a project lead will contact you within one working day.',
        ]);
        $this->migrator->add('homepage.faq_text', [
            'ar' => 'ملقتش إجابتك؟ كلّمنا مباشرة وهنرد عليك.',
            'en' => 'Can’t find your answer? Talk to us directly.',
        ]);
        $this->migrator->add('homepage.contact_text', [
            'ar' => 'اتصل أو راسلنا على واتساب أو اترك رسالة — يرد عليك فريقنا لمناقشة طلبك وتحديد موعد المعاينة إن احتجت.',
            'en' => 'Call, message us on WhatsApp or leave a note — our team will get back to you to discuss your request and book a site visit if needed.',
        ]);
    }

    public function down(): void
    {
        foreach (['quote_title', 'quote_text', 'faq_text', 'contact_text'] as $name) {
            $this->migrator->delete("homepage.{$name}");
        }
    }
};
