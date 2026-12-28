<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The homepage wording that was fixed in the language files, word for word, now the owner's to edit. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('homepage.section_texts', [
            'ar' => [
                'heroExplore' => 'استكشف أعمالنا',
                'heroVisit' => 'معاينة الموقع بموعد مسبق',
                'svcEyebrow' => 'خدماتنا',
                'svcTitle' => 'حلول متكاملة لكل تفاصيل مساحتك',
                'svcText' => 'مشروع متكامل من الألف للياء، أو خدمة واحدة تحتاجها الآن. فريق واحد ينسّق كل التخصصات، وعرض سعر واحد واضح.',
                'whoEyebrow' => 'من نحن',
                'projEyebrow' => 'أعمالنا',
                'projTitle' => 'مشاريع تحكي التفاصيل',
                'whyEyebrow' => 'لماذا نحن',
                'whyTitle' => 'ما الذي يمكنك أن تتوقعه منّا',
                'whyText' => 'وعود قليلة، والتزامات واضحة يمكنك متابعتها بنفسك في كل مرحلة.',
                'lvlEyebrow' => 'مستويات التشطيب',
                'lvlTitle' => 'مستوى يناسب مساحتك وميزانيتك',
                'lvlText' => 'الفرق بين المستويات في الخامات والتفاصيل والتجهيزات — أما جودة التنفيذ فواحدة في كل مستوى.',
                'lvlHelp' => 'مش متأكد تختار أيه؟ هنساعدك تحدد المستوى المناسب أثناء المعاينة.',
                'procEyebrow' => 'طريقة العمل',
                'procTitle' => 'سبع خطوات واضحة من أول مكالمة حتى التسليم',
                'areaEyebrow' => 'مناطق الخدمة',
                'areaTitle' => 'نخدم القاهرة والجيزة والمدن الجديدة',
                'areaText' => 'تُعرض فقط المناطق التي نعمل بها فعليًا وتُدار من لوحة التحكم. منطقتك مش موجودة؟ كلّمنا.',
                'areaAsk' => 'منطقتك غير موجودة؟',
                'testEyebrow' => 'آراء العملاء',
                'testTitle' => 'تجارب حقيقية، تُنشر بموافقة أصحابها',
                'faqEyebrow' => 'أسئلة شائعة',
                'faqTitle' => 'إجابات قبل ما تسأل',
                'ctaEyebrow' => 'اطلب معاينة الآن',
                'ctaTitle' => 'مشروعك يبدأ بخطوة',
                'ctaText' => 'احكيلنا عن مشروعك ودعنا نساعدك في تحويل أفكارك إلى واقع.',
            ],
            'en' => [
                'heroExplore' => 'Explore Our Projects',
                'heroVisit' => 'Site visits by appointment',
                'svcEyebrow' => 'Services',
                'svcTitle' => 'Complete solutions for every detail of your space',
                'svcText' => 'An end-to-end project, or the single service you need right now. One team coordinates every trade — and one clear quote covers it all.',
                'whoEyebrow' => 'About us',
                'projEyebrow' => 'Our projects',
                'projTitle' => 'Projects told through their details',
                'whyEyebrow' => 'Why choose us',
                'whyTitle' => 'What you can expect from us',
                'whyText' => 'Few promises, and clear commitments you can check for yourself at every stage.',
                'lvlEyebrow' => 'Finishing levels',
                'lvlTitle' => 'A level for every space and budget',
                'lvlText' => 'Levels differ in materials, details and fittings — never in the quality of workmanship.',
                'lvlHelp' => 'Not sure which to choose? We’ll help you decide during the site visit.',
                'procEyebrow' => 'How we work',
                'procTitle' => 'Seven clear steps from first call to handover',
                'areaEyebrow' => 'Areas we serve',
                'areaTitle' => 'Serving Cairo, Giza and the new cities',
                'areaText' => 'Only areas where we actually operate are listed, managed from the admin. Don’t see yours? Ask us.',
                'areaAsk' => 'Don’t see your area?',
                'testEyebrow' => 'Testimonials',
                'testTitle' => 'Real experiences, published with permission',
                'faqEyebrow' => 'FAQ',
                'faqTitle' => 'Answers before you ask',
                'ctaEyebrow' => 'Book a Site Visit',
                'ctaTitle' => 'Your project starts with one step',
                'ctaText' => 'Tell us about your project and let us help turn your ideas into reality.',
            ],
        ]);
    }

    public function down(): void
    {
        $this->migrator->delete('homepage.section_texts');
    }
};
