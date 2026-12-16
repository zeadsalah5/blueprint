<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Seeds the public site's editorial content with the copy from the approved
 * design boards.
 *
 * This is the one place seeding real sentences is right rather than risky.
 * The strings below are the owner-approved copy in
 * docs/design/pages-desktop-ar/Home.html and AreaDetail.html, read out of the
 * boards rather than retyped (ADR 34), so the site reads exactly as the design
 * was signed off and the editor starts from the approved wording instead of a
 * blank page.
 *
 * It still asserts nothing. There is no statistic, no price, no review and no
 * address here: those live in `CompanySettings`, are seeded empty, and are
 * hidden until the owner verifies them. The two square-bracketed phrases are
 * the design's own visible placeholders, kept visible on purpose.
 *
 * Every ordered property is a list. MySQL 8 reorders JSON object keys while
 * MariaDB preserves them, so a keyed map would have shuffled these sections
 * between local and production (ADR 35).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('homepage.hero_eyebrow', [
            'ar' => 'تشطيب متكامل · تصميم داخلي · ترميم وصيانة',
            'en' => 'Complete finishing · Interior design · Renovation',
        ]);
        $this->migrator->add('homepage.hero_title', [
            'ar' => 'نحوّل مساحتك إلى مكان يعكس أسلوب حياتك',
            'en' => 'We transform spaces into places that feel like you.',
        ]);
        $this->migrator->add('homepage.hero_text', [
            'ar' => 'من التخطيط والتأسيس إلى أدق تفاصيل التشطيب، نقدم حلولاً متكاملة لمساحتك بجودة واهتمام في كل مرحلة.',
            'en' => 'From initial planning to the finest finishing details, we deliver complete solutions with attention to every stage.',
        ]);
        $this->migrator->add('homepage.hero_caption', [
            'ar' => '01 — غرفة معيشة · مستوى بريميوم',
            'en' => '01 — Living room · Premium level',
        ]);

        $this->migrator->add('homepage.scope_items', [
            [
                'icon' => 'layers',
                'title_ar' => 'تشطيب متكامل',
                'title_en' => 'Complete finishing',
                'text_ar' => 'شقق وفلل حتى التسليم',
                'text_en' => 'Apartments & villas to handover',
            ],
            [
                'icon' => 'ruler',
                'title_ar' => 'تصميم داخلي',
                'title_en' => 'Interior design',
                'text_ar' => 'مخططات وتصورات قبل التنفيذ',
                'text_en' => 'Plans & visuals before work',
            ],
            [
                'icon' => 'wrench',
                'title_ar' => 'ترميم وصيانة',
                'title_en' => 'Renovation & repair',
                'text_ar' => 'للوحدات القائمة',
                'text_en' => 'For existing homes',
            ],
            [
                'icon' => 'zap',
                'title_ar' => 'أعمال تخصصية',
                'title_en' => 'Specialist trades',
                'text_ar' => 'كهرباء، سباكة، جبس، أرضيات',
                'text_en' => 'Electrical, plumbing, gypsum, floors',
            ],
        ]);

        $this->migrator->add('homepage.about_title', [
            'ar' => 'التفاصيل تصنع الفرق',
            'en' => 'Details make the difference',
        ]);
        $this->migrator->add('homepage.about_text', [
            'ar' => '[نبذة الشركة — تُكتب وتُعدَّل من لوحة التحكم]. نؤمن أن التشطيب الجيد يبدأ قبل أول يوم شغل: بمعاينة دقيقة، ومخطط واضح، وعرض سعر مفصّل تعرف منه كل بند وكل خامة.',
            'en' => '[Company introduction — written and edited in the admin]. Good finishing starts before the first day on site: with a careful survey, a clear plan and an itemised quote that shows every item and material.',
        ]);
        $this->migrator->add('homepage.about_quote', [
            'ar' => 'المسافة بين بلاطتين، ومنسوب سقف، وزاوية حائط… هي ما يتذكره الناس بعد سنين.',
            'en' => 'The gap between two tiles, a ceiling level, the corner of a wall — that’s what people remember years later.',
        ]);

        $this->migrator->add('homepage.about_steps', [
            [
                'title_ar' => 'نخطط قبل أن ننفذ',
                'title_en' => 'Plan before we build',
                'text_ar' => 'معاينة ومقاسات ومخطط تنفيذ لكل بند.',
                'text_en' => 'Survey, measurements and a plan for every item.',
            ],
            [
                'title_ar' => 'نوضّح قبل أن نبدأ',
                'title_en' => 'Clarify before we start',
                'text_ar' => 'البنود والخامات والمراحل مكتوبة في عرض السعر.',
                'text_en' => 'Items, materials and stages written into the quote.',
            ],
            [
                'title_ar' => 'نتابع حتى التسليم',
                'title_en' => 'Follow through to handover',
                'text_ar' => 'تحديثات منتظمة بالصور واستلام كل مرحلة.',
                'text_en' => 'Regular photo updates and sign-off at each stage.',
            ],
        ]);

        $this->migrator->add('homepage.strengths', [
            [
                'icon' => 'ruler',
                'title_ar' => 'الاهتمام بالتفاصيل',
                'title_en' => 'Attention to detail',
                'text_ar' => 'الفواصل والمناسيب والزوايا: التفاصيل التي يلاحظها الجميع لاحقًا.',
                'text_en' => 'Joints, levels and corners — the details everyone notices later.',
            ],
            [
                'icon' => 'layers',
                'title_ar' => 'تنفيذ احترافي',
                'title_en' => 'Professional execution',
                'text_ar' => 'فرق متخصصة لكل بند وجدول تنفيذ مكتوب يلتزم به الجميع.',
                'text_en' => 'Specialist crews per trade and a written schedule everyone follows.',
            ],
            [
                'icon' => 'shield',
                'title_ar' => 'مراقبة الجودة',
                'title_en' => 'Quality control',
                'text_ar' => 'قوائم فحص واستلام لكل مرحلة قبل الانتقال لما بعدها.',
                'text_en' => 'Inspection checklists and sign-off before the next stage starts.',
            ],
            [
                'icon' => 'msg',
                'title_ar' => 'تواصل شفاف',
                'title_en' => 'Transparent communication',
                'text_ar' => 'مسؤول مشروع واحد وتحديثات بالصور في كل مرحلة.',
                'text_en' => 'One project lead, with photo updates at every stage.',
            ],
            [
                'icon' => 'sliders',
                'title_ar' => 'خيارات تشطيب مرنة',
                'title_en' => 'Flexible finishing options',
                'text_ar' => 'خامات وتشطيبات تناسب الميزانيات المختلفة.',
                'text_en' => 'Materials and finishes that fit different budgets.',
            ],
        ]);

        $this->migrator->add('homepage.process_steps', [
            [
                'title_ar' => 'استشارة أولية',
                'title_en' => 'Initial consultation',
                'text_ar' => 'نفهم احتياجك وميزانيتك.',
                'text_en' => 'Your needs and budget.',
            ],
            [
                'title_ar' => 'معاينة الموقع',
                'title_en' => 'Site visit',
                'text_ar' => 'مقاسات وتقييم حالة الوحدة.',
                'text_en' => 'Measurements and condition.',
            ],
            [
                'title_ar' => 'التخطيط وعرض السعر',
                'title_en' => 'Planning & quotation',
                'text_ar' => 'بنود وخامات ومدة تنفيذ.',
                'text_en' => 'Items, materials, timeline.',
            ],
            [
                'title_ar' => 'اختيار الخامات',
                'title_en' => 'Material selection',
                'text_ar' => 'عينات ومقارنات قبل الشراء.',
                'text_en' => 'Samples before purchase.',
            ],
            [
                'title_ar' => 'تنفيذ المشروع',
                'title_en' => 'Project execution',
                'text_ar' => 'جدول زمني ومتابعة يومية.',
                'text_en' => 'Schedule and daily follow-up.',
            ],
            [
                'title_ar' => 'فحص الجودة',
                'title_en' => 'Quality inspection',
                'text_ar' => 'استلام كل مرحلة بقائمة فحص.',
                'text_en' => 'Checklist sign-off per stage.',
            ],
            [
                'title_ar' => 'التسليم النهائي',
                'title_en' => 'Final delivery',
                'text_ar' => 'تسليم المفتاح والضمان.',
                'text_en' => 'Key handover and warranty.',
            ],
        ]);

        $this->migrator->add('homepage.property_types', [
            [
                'icon' => 'building',
                'title_ar' => 'شقق الكمبوندات',
                'title_en' => 'Compound apartments',
                'text_ar' => 'تشطيب كامل أو تعديل تشطيب المطور.',
                'text_en' => 'Full finishing or adapting the developer finish.',
            ],
            [
                'icon' => 'home',
                'title_ar' => 'فلل وتاون هاوس',
                'title_en' => 'Villas & townhouses',
                'text_ar' => 'تشطيب داخلي وخارجي ولاندسكيب.',
                'text_en' => 'Interior, exterior and landscape.',
            ],
            [
                'icon' => 'layers',
                'title_ar' => 'دوبلكس وبنتهاوس',
                'title_en' => 'Duplexes & penthouses',
                'text_ar' => 'سلالم وأسقف مزدوجة ورووف.',
                'text_en' => 'Stairs, double-height ceilings, roofs.',
            ],
            [
                'icon' => 'brief',
                'title_ar' => 'وحدات إدارية',
                'title_en' => 'Offices',
                'text_ar' => 'مكاتب وعيادات بمتطلبات تشغيل.',
                'text_en' => 'Offices and clinics with operational needs.',
            ],
            [
                'icon' => 'wrench',
                'title_ar' => 'وحدات قائمة',
                'title_en' => 'Lived-in homes',
                'text_ar' => 'تجديد وصيانة للمسكون منها.',
                'text_en' => 'Renovation and maintenance.',
            ],
        ]);

        $this->migrator->add('homepage.faqs', [
            [
                'question_ar' => 'ما هي مراحل تشطيب الشقة؟',
                'question_en' => 'What are the stages of apartment finishing?',
                'answer_ar' => 'تبدأ بالأعمال التأسيسية (كهرباء، سباكة، محارة)، ثم الأرضيات والجبس بورد، ثم الدهانات والتركيبات النهائية، وأخيرًا التنظيف والتسليم. نوضح مدة كل مرحلة في عرض السعر.',
                'answer_en' => 'Rough-in works first (electrical, plumbing, plastering), then flooring and gypsum board, then paint and final fit-out, and finally cleaning and handover. Your quote shows the duration of each stage.',
            ],
            [
                'question_ar' => 'هل توفرون التشطيب بنظام تسليم مفتاح؟',
                'question_en' => 'Do you offer turnkey finishing?',
                'answer_ar' => 'نعم، ننفذ المشروع بالكامل حتى تسليم المفتاح، أو بنودًا محددة فقط حسب احتياجك.',
                'answer_en' => 'Yes — we deliver the whole project through to key handover, or only the specific items you need.',
            ],
            [
                'question_ar' => 'هل تقدمون معاينة للموقع قبل عرض السعر؟',
                'question_en' => 'Do you visit the site before quoting?',
                'answer_ar' => 'نعم، نحدد موعدًا للمعاينة نأخذ فيه المقاسات ونقيّم حالة الوحدة لنعد عرض سعر دقيق.',
                'answer_en' => 'Yes. We book a visit, take measurements and assess the unit so the quote is accurate.',
            ],
            [
                'question_ar' => 'كيف يتم تحديد ميزانية المشروع؟',
                'question_en' => 'How is the project budget determined?',
                'answer_ar' => 'تعتمد على المساحة وحالة الوحدة ومستوى التشطيب ونوع الخامات والأعمال الإضافية. نقدم عرض سعر مفصلًا بالبنود حتى تقارن وتقرر.',
                'answer_en' => 'By area, the unit’s condition, finishing level, materials and extras. You receive an itemised quote so you can compare and decide.',
            ],
            [
                'question_ar' => 'هل يمكن طلب أعمال صيانة فقط؟',
                'question_en' => 'Can I book maintenance only?',
                'answer_ar' => 'نعم، نقدم أعمال الصيانة والإصلاح بشكل مستقل للوحدات القائمة، دوريًا أو عند الحاجة.',
                'answer_en' => 'Yes, maintenance and repairs are available on their own for existing homes — scheduled or when needed.',
            ],
            [
                'question_ar' => 'كيف أتابع تنفيذ المشروع؟',
                'question_en' => 'How do I follow the work on site?',
                'answer_ar' => 'يكون لك مسؤول مشروع واحد يرسل تحديثات منتظمة بالصور، ويتم استلام كل مرحلة معك قبل الانتقال للتالية.',
                'answer_en' => 'You get one project lead who sends regular photo updates, and each stage is signed off with you before the next begins.',
            ],
        ]);
    }

    public function down(): void
    {
        foreach ([
            'hero_eyebrow', 'hero_title', 'hero_text', 'hero_caption', 'scope_items',
            'about_title', 'about_text', 'about_quote', 'about_steps', 'strengths',
            'process_steps', 'property_types', 'faqs',
        ] as $property) {
            $this->migrator->delete("homepage.{$property}");
        }
    }
};
