# منصة التشطيبات: الـ Blueprint الكامل وخطة التنفيذ مع Claude Code

Dec 1, 2026 · @zead

## 1. الرؤية: منصة تشغيل لشركة التشطيبات، مش موقع تعريفي

المنصة هتغطي رحلة العميل كلها، من أول بحث في جوجل لحد الصيانة بعد التسليم بسنين. معظم مواقع التشطيبات في مصر بتقف عند صفحة خدمات وزرار واتساب. إحنا هنكمّل بعدها: تقدير تكلفة فوري، وعرض سعر رقمي، وعقد ومراحل دفع، وبوابة يتابع منها العميل مشروعه يوم بيوم، وضمان رقمي بعد التسليم.

**رحلة العميل اللي المنصة بتغطيها:**

1. **يلاقيك**: SEO وLocal SEO، وكمان ظهور في إجابات أدوات الذكاء الاصطناعي (GEO).
2. **يقتنع**: مشاريع حقيقية بصور قبل وبعد، وتقييمات موثقة مربوطة بمشروع فعلي، وأسعار شفافة.
3. **يقدّر التكلفة**: حاسبة ذكية بتطلع تقدير مفصل في دقيقتين.
4. **يحجز معاينة**: مواعيد حقيقية من جدول المهندسين، ومن غير مكالمات رايحة جاية.
5. **يستلم عرض سعر رقمي**: صفحة تفاعلية فيها البنود والخامات، ويوافق عليها أونلاين.
6. **يتابع التنفيذ**: بوابة عميل فيها مراحل الشغل وصور يومية ودفعات وموافقات.
7. **يستلم ويضمن**: شهادة ضمان رقمية، وطلبات صيانة من نفس البوابة.
8. **يرشّح غيره**: برنامج إحالة بكود خاص لكل عميل.

**المبادئ المعمارية للمدى البعيد:**

- **Modular Monolith**: تطبيق Laravel واحد متقسم لموديولات مستقلة (CRM، مشاريع، محتوى...). أي موديول ممكن يتفصل خدمة لوحده بعدين لو احتجنا، من غير ما نعيد البناء.
- **API-First**: كل حاجة في المنصة متاحة كـ API، علشان تطبيق موبايل أو تكامل جديد يتبني من غير ما نلمس الأساس.
- **Event-Driven**: كل حدث مهم (عميل جديد، مرحلة خلصت، دفعة اتسددت) بيطلع Event. أي ميزة جديدة تشترك فيه من غير ما تعدّل الكود القديم.
- **Feature Flags**: كل ميزة جديدة بتتفعل وتتقفل من لوحة التحكم، فتجربها على جزء من العملاء الأول.
- **Content-as-Data**: الخدمات والمناطق والأسعار والخامات بيانات في قاعدة البيانات، مش نصوص جوه الكود.
- **جاهزة لأكتر من لغة وفرع**: عربي من أول يوم، والإنجليزي جاهز (للعملاء الأجانب والمصريين في الخليج). وكمان دعم فروع متعددة.
- **AI-Ready**: البنية مجهزة لـ Laravel AI SDK والبحث الدلالي (Vector Search) من البداية.

## 2. المميزات اللي هتفرقك عن السوق المصري

أقوى 3 مميزات: بوابة العميل، والحاسبة الذكية، وعرض السعر الرقمي. التلاتة بيحلّوا أكبر مخاوف العميل المصري من شركات التشطيب: الأسعار المخفية، وإنه ميعرفش إيه اللي بيحصل في شقته، والزيادات اللي بتظهر في نص الشغل.

| # | الميزة | الفكرة | ليه بتفرق | المرحلة |
| --- | --- | --- | --- | --- |
| 1 | بوابة العميل (Client Portal) | العميل يدخل بحسابه ويشوف مراحل المشروع، وصور يومية من الموقع، والجدول الزمني، والدفعات، ويوافق على التعديلات | أكبر شكوى في السوق إن العميل مش عارف إيه اللي بيحصل. ده بيحوّل الثقة لميزة تنافسية | V2 |
| 2 | حاسبة تكلفة ذكية | يختار نوع الوحدة والمساحة وعدد الغرف ومستوى التشطيب، ويطلع له تقدير مفصل بالبنود ويتبعتله PDF | بتجيب عملاء بنية شراء عالية، وكل استخدام ليها بيبقى Lead مؤهل | MVP |
| 3 | عرض سعر رقمي تفاعلي | صفحة خاصة فيها البنود والخامات والكميات، ويختار بين بدائل، ويوافق ويوقع أونلاين | بديل للـ PDF والإكسيل. بيسرّع قرار التعاقد وبيقفل باب الخلاف على البنود | V2 |
| 4 | مكتبة الخامات (Materials Library) | كتالوج سيراميك ودهانات وأرضيات وأدوات صحية، بالصور والأسعار ومستوى الجودة | العميل يختار خاماته بنفسه، والسعر يتحدث تلقائيًا في الحاسبة وعرض السعر | V2 |
| 5 | حجز معاينة بمواعيد حقيقية | تقويم مربوط بجدول المهندسين، والعميل يختار الوقت المتاح ويتأكد الحجز على واتساب | بيلغي دايرة الاتصالات، وبيرفع نسبة الحضور | MVP |
| 6 | مشاريع موثقة بقبل وبعد | سلايدر قبل/بعد، وفيديو، ومراحل التنفيذ، وتقييم العميل مربوط بالمشروع نفسه | دليل حقيقي بدل صور منقولة من الإنترنت، ومحتوى SEO قوي | MVP |
| 7 | ضمان رقمي وصيانة بعد التسليم | شهادة ضمان بكود QR، وطلبات صيانة من البوابة، وتذكير بالصيانة الدورية | علاقة طويلة مع العميل ودخل متكرر من الصيانة | V2 |
| 8 | مساعد تصميم بالذكاء الاصطناعي | العميل يرفع صورة الأوضة ويختار ستايل، ويشوف تصور مبدئي للتصميم | تجربة مبهرة نادرة في السوق، ومادة قوية للسوشيال ميديا | V3 |
| 9 | مساعد محادثة ذكي | يجاوب أسئلة الزوار من محتوى الموقع، ويجمع بياناتهم، ويحجز معاينة | شغال 24 ساعة، وبيأهّل العميل قبل ما المبيعات تكلمه | V3 |
| 10 | مؤشر أسعار التشطيب الشهري | صفحة بتتحدث كل شهر بمتوسط سعر المتر لكل مستوى، من بيانات عروض الأسعار الفعلية | أصل بيانات بيجيب روابط ومواقع بتستشهد بيه، وأدوات الذكاء الاصطناعي كمان | V2 |
| 11 | برنامج الإحالة | كل عميل له كود، ولما حد يتعاقد بيه ياخد مكافأة | التسويق بالتوصية هو أقوى قناة في التشطيبات | V3 |
| 12 | تطبيق الموظفين في الموقع | المشرف يرفع صور الإنجاز اليومي ويسجل الحضور والمشاكل من الموبايل | مصدر الصور اليومية لبوابة العميل، وتحكم في التنفيذ | V2 |

كل الأسعار والتقديرات في الحاسبة ومؤشر الأسعار بتتدخل من لوحة التحكم، ولازم تبقى أرقام الشركة الحقيقية. لو الأرقام مش دقيقة، الميزة هتخسرك الثقة بدل ما تكسبهالك.

## 3. البنية التقنية

الأساس هو Laravel 13 وFilament 5 وPostgreSQL. [Laravel 13](https://laravel.com/docs/13.x/releases) نزل في مارس 2026 ومعاه AI SDK رسمي وبحث دلالي (Vector Search)، ودعمه الأمني لحد 2028. [Filament 5](https://filamentphp.com/content/danharrin-filament-v5-blueprint) نزل في يناير 2026 على Livewire 4. اخترنا PostgreSQL بدل MySQL لأن البحث الدلالي في Laravel 13 معتمد على إضافة pgvector، ودي هتلزم مميزات الذكاء الاصطناعي بعدين.

| الطبقة | الاختيار | السبب |
| --- | --- | --- |
| Backend | Laravel 13 على PHP 8.4 | أحدث إصدار، وفيه AI SDK رسمي |
| قاعدة البيانات | **MySQL** (ADR 18) | الاستضافة المشتركة مش بتدّي PostgreSQL. البحث العربي بـ FULLTEXT، والبحث الدلالي اتشال |
| Cache وQueue | **database driver + كرون** (ADR 19 و20) | مفيش Redis ولا Horizon على الاستضافة المشتركة. الكرون بينادي `queue:work --stop-when-empty` كل دقيقة |
| لوحة التحكم | Filament 5 | 3 لوحات: الإدارة `/admin`، وبوابة العميل `/portal`، والموظفين في الموقع `/field` |
| الموقع العام | Blade + Livewire 4 + Alpine.js + Tailwind CSS 4 | صفحات بتترسم على السيرفر (SSR) فجوجل يقراها كاملة، وسرعة عالية |
| Real-time | **Polling** خلف عقد `RealtimeChannel` (ADR 21) | مفيش عمليات دايمة على الاستضافة المشتركة، فالبوابة بتسأل السيرفر على فترات |
| الصور والملفات | spatie/laravel-medialibrary + تخزين S3-compatible (Cloudflare R2) | صور WebP/AVIF بمقاسات متعددة تلقائيًا |
| الصلاحيات | spatie/laravel-permission + Filament Shield | أدوار وصلاحيات مفصلة |
| الترجمة | spatie/laravel-translatable | عربي الآن، وإنجليزي جاهز |
| الإعدادات | spatie/laravel-settings | كل إعدادات الشركة من لوحة التحكم |
| Feature Flags | Laravel Pennant | تفعيل الميزات الجديدة تدريجيًا |
| سجل التعديلات | spatie/laravel-activitylog | مين عدّل إيه وإمتى |
| SEO | موديول SEO خاص + spatie/schema-org + spatie/laravel-sitemap | تحكم كامل في كل صفحة |
| PDF | **mPDF** خلف عقد `PdfRenderer` (ADR 22) | `proc_open` مقفولة على السيرفر، فـ Browsershot مش هيشتغل. mPDF بيدعم تشكيل العربي وRTL |
| الذكاء الاصطناعي | Laravel AI SDK | مستقل عن مزود معين، فتقدر تغيّر المزود من غير ما تعدّل الكود |
| API | Laravel Sanctum + JSON:API Resources | جاهز لتطبيق موبايل وتكاملات |
| واتساب | WhatsApp Business Cloud API | إشعارات وتأكيد حجوزات |
| الدفع (V2) | Paymob أو Fawry | دفع أونلاين للمقدمات والدفعات |
| الجودة | Pest 4 + Larastan (level 8) + Pint + Rector | اختبارات وفحص كود تلقائي |
| المراقبة | Laravel Nightwatch أو Sentry + Laravel Pulse | تنبيهات أخطاء وأداء |
| النسخ الاحتياطي | **نسخ هوستنجر + تصدير SQL مجدول بـ PHP** (ADR 23) | `spatie/laravel-backup` بينادي `mysqldump` عبر `proc_open` المقفولة |
| الاستضافة | **Hostinger shared hosting** (ADR 18) | الموجود فعلًا. الترقية لـ VPS بتبقى تبديل درايفر بفضل قاعدة قابلية النقل (ADR 24) |
| CI/CD | GitHub Actions | اختبارات ونشر تلقائي مع كل تعديل |

**هيكل المجلدات (Modular Monolith):** كل موديول بيبقى مجلد مستقل فيه كل حاجته، باستخدام حزمة `internachi/modular`.

```
app-modules/
  core/          # الإعدادات، الفروع، الترجمة، الميديا
  identity/      # المستخدمين، الأدوار، الصلاحيات
  catalog/       # الخدمات، التصنيفات، المناطق، الخامات
  content/       # الصفحات، المدونة، الأسئلة الشائعة
  seo/           # Meta، Schema، Sitemap، Redirects، Landing pages
  portfolio/     # المشاريع المنفذة، قبل وبعد، التقييمات
  pricing/       # قواعد التسعير، الحاسبة، مؤشر الأسعار
  crm/           # العملاء المحتملين، الحجوزات، المتابعة
  sales/         # عروض الأسعار، العقود
  projects/      # التنفيذ: المراحل، التقارير اليومية، الدفعات
  aftercare/     # الضمان، طلبات الصيانة
  notifications/ # واتساب، إيميل، SMS، إشعارات داخلية
  analytics/     # التتبع، التقارير، مصادر العملاء
  ai/            # المساعد الذكي، تصميم AI، البحث الدلالي

كل موديول جواه:
  src/Models  src/Actions  src/Data  src/Enums  src/Events
  src/Listeners  src/Policies  src/Filament  src/Http
  database/migrations  database/factories  routes  resources  tests
```

**قواعد الكود اللي Claude Code لازم يلتزم بيها:**

- كل منطق العمل في **Actions** (كلاس واحد بيعمل حاجة واحدة)، ومفيش منطق في الـ Controllers أو Filament Resources.
- البيانات بتتنقل بـ **DTOs** من spatie/laravel-data، والحالات بـ **PHP Enums**.
- الموديولات بتتكلم مع بعض بالـ **Events** أو بـ Contracts واضحة، مش باستدعاء Models موديول تاني مباشرة.
- الفلوس بتتخزن كأرقام صحيحة بالقرش (integer)، والتواريخ UTC وبتتعرض بتوقيت القاهرة.
- كل جدول له `id` داخلي و`ulid` للروابط العامة، علشان محدش يخمّن عدد العملاء من رقم الطلب.
- كل Action له اختبار Pest، وأي PR ميتدمجش إلا لو الاختبارات وLarastan عدّوا.

## 4. الموديولات وقاعدة البيانات

المنصة فيها 14 موديول، وكل موديول مسؤول عن جداوله لوحده. الجدول ده هو المرجع اللي Claude Code هيبني عليه الـ Migrations. كل الجداول فيها `id` و`ulid` و`created_at` و`updated_at`، والجداول المهمة فيها `deleted_at` (Soft Deletes).

| الموديول | الجداول الأساسية | ملاحظات التصميم |
| --- | --- | --- |
| core | `branches`, `settings`, `media`, `translations`, `feature_flags` | كل جدول عام فيه `branch_id` اختياري علشان فروع جديدة بعدين |
| identity | `users`, `roles`, `permissions`, `model_has_roles`, `customers` | العميل (`customers`) منفصل عن الموظف (`users`)، وكل واحد له Guard ولوحة |
| catalog | `service_categories`, `services`, `service_features`, `finishing_levels`, `areas`, `area_service`, `materials`, `material_categories`, `brands` | `areas` شجرية (محافظة > مدينة > حي) بـ `parent_id`. الخامات ليها سعر ومستوى جودة وصور. `finishing_levels` هنا بالوصف والمكونات بس، والأسعار في pricing |
| content | `pages`, `posts`, `post_categories`, `tags`, `taggables`, `faqs`, `faqables`, `authors` | الأسئلة الشائعة Polymorphic: تتربط بخدمة أو منطقة أو مقال. `authors` علشان E-E-A-T |
| seo | `seo_meta` (Polymorphic), `landing_pages`, `redirects`, `keyword_clusters`, `internal_links` | كل كيان عام له سجل `seo_meta`. `landing_pages` = خدمة × منطقة بمحتوى خاص |
| portfolio | `projects_showcase`, `showcase_images`, `showcase_service`, `testimonials` | جدول تقييمات واحد: مربوط بمشروع حقيقي وعميل حقيقي، وفيه `rating` اختياري، و`approved` + `consent` إجباريين قبل النشر |
| pricing | `price_rules`, `estimate_templates`, `estimates`, `estimate_items`, `price_index_snapshots` | الحاسبة بتقرا من `price_rules` و`materials` و`finishing_levels` (في catalog). كل تقدير بيتحفظ ويتربط بالعميل |
| crm | `leads`, `lead_sources`, `lead_activities`, `lead_notes`, `appointments`, `engineer_slots`, `referrals` | تتبع UTM وGCLID وأول وآخر مصدر. `appointments` لحجز المعاينات |
| sales | `quotations`, `quotation_sections`, `quotation_items`, `quotation_options`, `contracts`, `contract_signatures` | نسخ متعددة (Versions) لكل عرض سعر، وموافقة وتوقيع أونلاين |
| projects | `projects`, `project_phases`, `phase_tasks`, `daily_reports`, `report_photos`, `change_orders`, `payment_milestones`, `payments`, `invoices` | قلب بوابة العميل. أي زيادة لازم `change_order` بموافقة العميل قبل التنفيذ |
| aftercare | `warranties`, `warranty_items`, `maintenance_requests`, `maintenance_visits` | شهادة الضمان فيها QR بيفتح صفحة تحقق عامة |
| notifications | `notification_templates`, `notification_logs`, `whatsapp_messages` | قوالب الرسائل قابلة للتعديل من لوحة التحكم |
| analytics / ai | `tracking_events`, `conversions`, `ai_conversations`, `ai_messages`, `embeddings` | `embeddings` فيها عمود vector (pgvector) للبحث الدلالي |

**دورة حياة العميل (Enum `LeadStatus` ثم `ProjectStatus`):**

1. `new`: طلب جديد من الموقع أو الحاسبة أو الواتساب.
2. `contacted`: تم التواصل.
3. `qualified`: مناسب للخدمة والميزانية.
4. `site_visit_booked`: معاينة محجوزة.
5. `quotation_sent`: عرض سعر اتبعت.
6. `negotiation`: تفاوض على البنود.
7. `won`: اتعاقد، والـ Lead بيتحول تلقائيًا لـ `customer` و`project`.
8. `lost` أو `invalid`: مع سبب إلزامي، علشان نعرف ليه بنخسر عملاء.

بعد التعاقد يبدأ المشروع بالحالات: `planning` ثم `in_progress` ثم `handover` ثم `under_warranty` ثم `closed`.

**قواعد قاعدة البيانات:**

- Foreign Keys حقيقية وIndexes على كل عمود بيتعمل عليه بحث أو فلترة.
- `slug` فريد لكل لغة، والنصوص القابلة للترجمة بتتخزن JSON (spatie/laravel-translatable).
- أي تغيير حالة أو دفعة أو نشر صفحة بيتعمل جوه Transaction، وبيطلع Event، وبيتسجل في Activity Log.
- الصور في التخزين الخارجي (R2)، وقاعدة البيانات فيها المسار والبيانات الوصفية بس.

## 5. بنية الـ SEO

الـ SEO هنا موديول جوه المنصة، مش إضافة فوقها. كل صفحة بتاخد الـ Meta والـ Schema والروابط الداخلية تلقائيًا، والمحرر يقدر يعدّل أي حاجة من لوحة التحكم. واللوحة نفسها بتمنع نشر أي صفحة ناقصة.

**هيكل الروابط:** العربي هو اللغة الأساسية من غير بادئة، والإنجليزي تحت `/en/`. الـ slugs بحروف إنجليزية، لأن الروابط العربية بتتحول لرموز طويلة لما تتبعت على واتساب. الكلمة المفتاحية بالعربي بتبقى في العنوان والـ H1.

| نوع الصفحة | الرابط | الكلمة المستهدفة (مثال) | Schema |
| --- | --- | --- | --- |
| الرئيسية | `/` | شركة تشطيبات | Organization + HomeAndConstructionBusiness + WebSite |
| تصنيف خدمات | `/services/full-finishing` | تشطيب شقق بالكامل | CollectionPage + BreadcrumbList |
| خدمة | `/services/apartment-finishing` | شركة تشطيب شقق | Service + FAQPage + BreadcrumbList |
| منطقة | `/areas/new-cairo` | شركة تشطيبات في التجمع | Place + Service (areaServed) |
| خدمة × منطقة | `/services/apartment-finishing/new-cairo` | تشطيب شقق بالتجمع الخامس | Service + FAQPage |
| مشروع منفذ | `/projects/villa-sheikh-zayed-250m` | تشطيب فيلا في الشيخ زايد | CreativeWork + ImageGallery + Review |
| الأسعار | `/prices` | سعر متر التشطيب | Dataset + FAQPage |
| الحاسبة | `/cost-calculator` | حاسبة تكلفة التشطيب | WebApplication |
| المدونة | `/blog` | — | Blog + BreadcrumbList |
| تصنيف المدونة | `/blog/category/finishing-guides` | أدلة التشطيب | CollectionPage + BreadcrumbList |
| مقال | `/blog/apartment-finishing-stages` | مراحل تشطيب الشقق | Article + Person (الكاتب) |
| الخامات | `/materials/porcelain-60x120` | سعر بورسلين 60×120 | Product (بدون Offer لو مش بيع مباشر) |
| التحقق من الضمان | `/warranty/{ulid}` | — | `noindex` |

**قواعد صفحات خدمة × منطقة (منع Doorway Pages):** الصفحة دي مش بتتنشر تلقائيًا. لازم يكون فيها محتوى محلي حقيقي: مشروع منفذ في المنطقة على الأقل، ومقدمة مكتوبة خصيصًا ليها (300 كلمة على الأقل)، وأسئلة شائعة محلية. لوحة التحكم بتقيس نسبة التشابه مع الصفحات التانية، وبترفض النشر لو النسبة عالية.

**Keyword Mapping:** جدول `keyword_clusters` بيربط كل مجموعة كلمات بصفحة واحدة بس. لو المحرر حاول يستهدف نفس الكلمة في صفحة تانية، اللوحة بتنبهه (منع Keyword Cannibalization).

**SEO Score داخل اللوحة:** قبل النشر بتظهر قائمة فحص: طول العنوان والوصف، ووجود H1 واحد، وAlt لكل الصور، وعدد الروابط الداخلية، ومعاينة شكل النتيجة في جوجل (SERP Preview).

**الـ SEO التقني:**

- Core Web Vitals بالأهداف اللي جوجل بيعتبرها "جيدة": LCP أقل من 2.5 ثانية، وINP أقل من 200ms، وCLS أقل من 0.1، وده على الموبايل.
- Sitemaps متقسمة حسب النوع (خدمات، مناطق، مشاريع، مقالات، صور)، وبتتحدث مع كل نشر بـ Event.
- Canonical لكل صفحة، وhreflang بين العربي والإنجليزي، و`noindex` للفلاتر والبحث الداخلي وصفحات الشكر.
- مدير Redirects: أي تغيير slug بيعمل 301 تلقائيًا، وصفحات 404 بتتسجل علشان نصلحها.
- روابط داخلية تلقائية: كل خدمة بتربط بالمناطق والمشاريع والمقالات المرتبطة بيها، والعكس.
- الصور: AVIF/WebP، و`srcset`، وأبعاد ثابتة، وLazy Loading لكل صورة ما عدا صورة الـ Hero.

**الـ SEO المحلي:** Google Business Profile موثق، والاسم والعنوان والتليفون (NAP) ثابتين في كل مكان. بعد تسليم كل مشروع المنصة بتبعت للعميل طلب تقييم تلقائي على واتساب برابط جوجل. لو الشركة ملهاش مقر يستقبل عملاء، نستخدم نمط Service Area Business ونخفي العنوان.

**الظهور في أدوات الذكاء الاصطناعي (GEO):** ده اللي معظم المنافسين في مصر مش عاملينه.

- كل صفحة تبدأ بفقرة إجابة مباشرة قصيرة (مثلًا: "سعر متر التشطيب المتوسط في القاهرة من X لـ Y")، لأن دي اللي أدوات الذكاء الاصطناعي بتستشهد بيها.
- بيانات أصلية محدّثة مع تاريخ التحديث (مؤشر الأسعار)، وجداول HTML حقيقية مش صور.
- ملف `llms.txt` بيلخص الشركة والخدمات والمناطق، وبيتولد تلقائيًا من قاعدة البيانات.
- كاتب حقيقي لكل مقال (مهندس باسمه وخبرته)، وصفحة لكل مهندس بترفع مؤشرات الخبرة والمصداقية (E-E-A-T).
- السماح لبوتات البحث بالذكاء الاصطناعي في `robots.txt`، والقرار بيتغيّر من اللوحة.

## 5.5 تصميم الواجهة (UI/UX)

التصميم المعتمد هو [Architectural Modern — Website & Admin](https://claude.ai/artifact/VT6s3wgdXRVgWfzAqLxVxL)، وهو المرجع الوحيد للواجهة. فيه نظام هوية كامل و15 قالب صفحة، وكل صفحة بالعربي والإنجليزي على 5 مقاسات (1440 و1280 و768 و390 و360)، ومعاها حالات الفراغ والتحميل والأخطاء وملاحظات تنفيذ لـ Laravel وFilament.

**ملخص نظام التصميم:**

| العنصر | القيمة |
| --- | --- |
| الألوان | أخضر غابة `#354A40` للأزرار والروابط، وخلفية دافئة `#F5F3EE`، ورملي `#E9E5DC`، وفحمي `#252D29`، وطيني `#A8785E` للخطوط والأرقام بس |
| الخطوط | IBM Plex Sans Arabic للعربي (والبديل Alexandria)، وManrope للإنجليزي |
| الشبكة | 12 عمود على الديسكتوب، و8 على التابلت، و4 على الموبايل. أقصى عرض للمحتوى 1320px |
| الأيقونات | Lucide بسُمك 1.75، والأسهم بتنقلب في RTL |
| المبادئ | خامات مش زخرفة، ودليل حقيقي بدل الوعود، ومفيش أرقام أو تقييمات متألفة |

**القوالب المصممة:** الرئيسية، والخدمات، وتفاصيل الخدمة، والمناطق، وتفاصيل المنطقة، وخدمة × منطقة، والمشاريع، ودراسة حالة المشروع، والمدونة، وتصنيف المدونة، والمقال، وتواصل معنا، وطلب عرض السعر (7 خطوات)، وصفحة الشكر، والبحث.

**لسه محتاج تصميم قبل المرحلة بتاعته:**

| الشاشة | قبل المرحلة |
| --- | --- |
| ثيم لوحة التحكم: الداشبورد، وكانبان العملاء، وصفحة العميل، وتبويب SEO | 6 |
| الحاسبة وصفحة الأسعار | 7 |
| صفحة "عن الشركة"، وصفحة الكاتب، وصفحات 404 و500، والصفحات القانونية | 8 |
| عرض السعر الرقمي وتوقيع العقد | 9 |
| بوابة العميل وتطبيق المشرف | 10 |
| شهادة الضمان وصفحة التحقق | 12 |

**قرار مهم:** مواصفات التصميم بتقترح روابط `/{locale}/` للغتين. هنمشي على اللي في قسم 5: العربي من غير بادئة، والإنجليزي تحت `/en/`، علشان الصفحة الرئيسية متعملش تحويل (redirect) أول ما حد يدخل.

## 6. ملف CLAUDE.md للمشروع

ده أول ملف بيتحط في جذر المشروع. Claude Code بيقراه أوتوماتيك في كل جلسة، فبيفضل ملتزم بنفس القواعد طول عمر المشروع. مكتوب بالإنجليزي عن قصد، لأن المصطلحات البرمجية بتبقى أدق، لكنه بيطلب إن كل نصوص الواجهة تبقى بالعربي.

```markdown
# Finishing Company Platform

SEO-first business platform for an Egyptian finishing & maintenance company
(Cairo, Giza, new cities). Public website + Admin panel + Client portal + Field app.
Primary language: Arabic (RTL, ar-EG) served at the root. English under /en/.

## Stack
- Laravel 13, PHP 8.4, PostgreSQL 17 + pgvector, Redis, Horizon, Reverb
- Filament 5 (Livewire 4): panels /admin (staff), /portal (customers), /field (site supervisors)
- Public site: Blade + Livewire 4 + Alpine + Tailwind 4 + Vite, server-rendered
- Modules via internachi/modular in app-modules/
- spatie: permission, medialibrary, translatable, settings, activitylog, data,
  sitemap, schema-org, pdf, backup. Laravel Pennant for feature flags. Laravel Scout for search.
- Tests: Pest 4. Static analysis: Larastan level 8. Style: Pint. Refactors: Rector.

## Design (UI/UX) — source of truth
- Read docs/design/README.md before any front-end work. It maps every template to its route,
  Blade components, Filament data and schema.
- Tokens live in resources/css/tokens.css (Tailwind 4 @theme). Never hard-code colours, sizes,
  radii or shadows; add a token instead.
- Match the HTML boards in docs/design/pages-desktop-ar and pages-mobile-ar: section order,
  spacing, copy and component names (x-site.*, x-home.*, x-service.*, x-area.*, x-project.*,
  x-blog.*, x-lead.*, x-form.*, x-ui.*). Mobile is its own composition, not scaled desktop.
- Fonts: IBM Plex Sans Arabic + Manrope, self-hosted and subset. Icons: Lucide, stroke 1.75.
- Screens not in the design kit (admin theme, calculator, portal, etc.): build them from the
  same tokens and components, then ask for a design review before polishing.

## Architecture rules
- Business logic lives ONLY in Actions (app-modules/*/src/Actions), one public handle() each.
- Controllers, Livewire components and Filament resources call Actions; no logic inside them.
- Data crosses boundaries as spatie/laravel-data DTOs. Statuses are backed PHP enums.
- Modules never import another module's Models directly. Use Events or a Contract in that module.
- Every state change (lead status, payment, publish) runs in a DB transaction, fires a domain Event
  and is recorded in the activity log.
- Money = integer piasters (EGP x 100). Never floats. Format with a Money value object.
- Dates stored UTC, displayed Africa/Cairo.
- Every table: bigint id + ulid (used in public URLs/APIs), timestamps; soft deletes on business data.
- Translatable text columns are JSON (spatie/laravel-translatable). UI strings in lang/ar.json, lang/en.json.
- Page content uses Filament Builder blocks; templates fix the order, editors fill content;
  empty optional blocks are not rendered.
- Images via medialibrary with AVIF/WebP conversions (400/800/1200/1600); never stored in the DB.
- New features go behind a Pennant flag until approved.

## SEO rules (non-negotiable)
- Every public model implements HasSeo (seo_meta polymorphic): title, description, canonical,
  robots, og image, schema overrides.
- One H1 per page. Server-rendered HTML; core content must not depend on JS.
- JSON-LD generated per page type by the seo module (see docs/blueprint.md section 5).
- Changing a slug auto-creates a 301 redirect.
- Service x Area landing pages publish only when they pass the uniqueness checks.
- noindex: drafts, filtered listings, search, thank-you, unpublished combos.
- Never output fake reviews, fake addresses, fake statistics or invented prices.

## UI rules
- RTL first, mobile first. Sticky Call / WhatsApp / Quote bar below 760px.
- Every CTA fires a tracked dataLayer event; generate_lead only after the lead is saved.
- Core Web Vitals targets on mobile: LCP < 2.5s, INP < 200ms, CLS < 0.1.
- prefers-reduced-motion disables all animation.

## Workflow
- Before coding a phase: read docs/blueprint.md, docs/design/README.md and the phase prompt.
- Plan first, then implement module by module. Write Pest tests for every Action.
- Before finishing: run `composer test`, `composer analyse`, `vendor/bin/pint`.
- Small commits with clear messages. Never commit .env or secrets.
- Update docs/decisions.md (ADR log) when making an architectural choice.
```

حط الوثيقة دي كلها كمان في المشروع كملف `docs/blueprint.md` (من زرار التصدير لـ Markdown)، عشان CLAUDE.md بيحيل عليها.

## 7. خطة التنفيذ خطوة بخطوة مع Claude Code

التنفيذ 15 مرحلة على 3 إصدارات: MVP (المراحل 0 لحد 8) وهو اللي بيجيب عملاء من جوجل، وV2 (9 لحد 13) وهو اللي بيفرقك عن السوق، وV3 (14 و 15) للذكاء الاصطناعي والتوسع.

&#91;embedded content: خريطة الطريق · 15 مرحلة على 3 إصدارات\]

مفيش مرحلة في V2 بتبدأ قبل ما الموقع ينزل لايف ويبدأ يجيب طلبات، وV3 بتبدأ بعد ما بوابة العميل تشتغل مع عملاء حقيقيين.

**إزاي تشتغل مع Claude Code في كل مرحلة:**

1. افتح جلسة جديدة لكل مرحلة، وابدأ في **Plan Mode** (Shift+Tab مرتين).
2. الصق برومبت المرحلة، وراجع الخطة اللي هيطلعها قبل ما توافق.
3. بعد التنفيذ اتأكد من معايير القبول بنفسك، واطلب منه يشغل الاختبارات.
4. اعمل commit واقفل المرحلة قبل ما تفتح اللي بعدها.

البرومبتات بالإنجليزي علشان تبقى دقيقة تقنيًا، وفوق كل واحدة شرح بالعربي.

### المرحلة 0: تجهيز المستودع (يوم واحد)

بنفسك: اعمل repo خاص على GitHub، ونزّل PHP 8.4 وComposer وNode 22 وPostgreSQL وRedis (أو Laravel Herd على ويندوز/ماك). بعد كده فك ضغط **حزمة البداية** (finishing-platform-starter-kit.zip) في جذر المشروع. فيها `CLAUDE.md`، و`docs/design/` (التصميم وملاحظاته)، و`resources/css/tokens.css` (ألوان وخطوط ومسافات التصميم)، و`docs/decisions.md`. وصدّر الوثيقة دي كـ Markdown وحطها في `docs/blueprint.md`.

### المرحلة 1: الأساس (1 لـ 2 أسبوع)

تثبيت Laravel والحزم والموديولات واللوحات التلاتة والصلاحيات وCI.

```
Read CLAUDE.md and docs/blueprint.md (sections 3 and 4). Then set up the foundation:
1. Fresh Laravel 13 app, PostgreSQL + Redis, timezone UTC, locale ar, fallback en.
2. Install internachi/modular and create empty modules: core, identity, catalog, content, seo,
   portfolio, pricing, crm, sales, projects, aftercare, notifications, analytics, ai.
3. Install and configure: Filament 5, spatie permission/medialibrary/translatable/settings/
   activitylog/data/backup, Laravel Pennant, Horizon, Pest 4, Larastan (level 8), Pint, Rector.
4. identity module: users (staff) and customers as separate authenticatables with separate guards.
   Roles: super_admin, admin, seo_manager, content_editor, sales_manager, sales_agent,
   project_manager, site_supervisor, finance. Policies enforced server-side (Filament Shield).
5. Three Filament panels: /admin (users guard), /portal (customers guard, empty for now),
   /field (site_supervisor role, empty for now). Arabic + RTL in all panels.
6. Base traits: HasUlid (ulid column + route key), Money value object (integer piasters).
7. composer scripts: test, analyse, format. GitHub Actions workflow running all three on PRs.
8. Seeder for one super admin from .env values.
Show me the plan first. Done = all panels load in Arabic RTL, CI green, tests pass.
```

**معايير القبول:** اللوحات التلاتة شغالة بالعربي، وموظف المبيعات مايقدرش يفتح شاشة المستخدمين، وGitHub Actions أخضر.

### المرحلة 2: الكتالوج (أسبوع)

الإعدادات والفروع والخدمات والمناطق والخامات، وإدارتهم من اللوحة.

```
Implement the core and catalog modules from docs/blueprint.md section 4.
- core: branches, CompanySettings (name, phones, whatsapp, emails, socials, logo, working hours,
  service-area-business flag) via spatie/laravel-settings with a Filament settings page.
- catalog: service_categories, services (translatable name/slug/summary/body, hero image,
  starting_price nullable, price_unit, status enum, sort), service_features, areas (self-referencing
  tree: governorate > city > district, slug, lat/lng, is_active), area_service pivot,
  material_categories, materials (brand, quality tier enum, unit, price, images), brands.
- Filament resources for all of them, with tree view for areas, drag sort for services,
  media uploads with AVIF/WebP conversions.
- Seeders: Cairo, Giza and the new cities from blueprint section 1 (inactive by default),
  and the five service categories with their services (draft status).
- Actions + Pest tests for create/update/publish. Publishing fires a ContentPublished event.
```

**معايير القبول:** تقدر تضيف خدمة ومنطقة وخامة بالصور من اللوحة، وتغيّر بيانات الشركة من غير ما تلمس الكود.

### المرحلة 3: التصميم والموقع العام (2 لـ 3 أسابيع)

نظام التصميم والصفحات الأساسية، مبنية بالظبط على التصميم المعتمد (قسم 5.5) الموجود في `docs/design/`.

```
Build the public website from the approved design kit (Blade + Livewire 4 + Tailwind 4).
Read docs/design/README.md first, then the boards in docs/design/foundations,
pages-desktop-ar, pages-mobile-ar and specs/HomeSpec, P3Spec, P3Components.
1. Wire resources/css/tokens.css into Tailwind 4. Self-host IBM Plex Sans Arabic + Manrope
   (subset, preload 400/700). Lucide icons, stroke 1.75. No hard-coded colours or sizes.
2. Build the Blade component library with the exact names in the design (x-site.*, x-ui.*,
   x-home.*, x-service.*, x-area.*, x-project.*, x-level.*, x-process.*, x-testimonial.*).
   Each component works in RTL and LTR. Show me the component list before coding.
3. Pages: home, services, service detail, areas, area detail. Match section order,
   spacing and copy of the boards at 1440 and 390. Mobile is its own composition.
4. All content from the catalog module and HomepageSettings; Filament Builder blocks for
   service/area content; empty optional sections are not rendered; stats with no value hide.
5. Header compacts 80->68px; full nav from 1180px, drawer below; sticky Call / WhatsApp /
   Quote bar below 760px. Every CTA dispatches a dataLayer event.
6. No carousel library (CSS scroll-snap), no map API on the homepage, CSS about 30 KB.
7. Lighthouse mobile on home and a service page: Performance >= 90, Accessibility >= 95.
   Compare screenshots at 1440 and 390 against the boards and list any differences.
```

**معايير القبول:** Lighthouse على الموبايل 90 أو أكتر، ومفيش نص مكتوب جوه القوالب، وزرار الواتساب ظاهر في كل صفحة على الموبايل.

### المرحلة 4: محرك الـ SEO (أسبوعين)

```
Implement the seo module per docs/blueprint.md section 5.
- seo_meta polymorphic + HasSeo contract on every public model; Filament SEO tab on each
  resource with SERP preview and a checklist score (title 30-60 chars, description 70-160,
  one H1, alt text coverage, internal links count, keyword cluster assigned).
- JSON-LD builders per page type using spatie/schema-org (table in section 5). Business schema
  from CompanySettings only; never invent reviews, ratings or addresses.
- landing_pages (service x area) with custom intro, local FAQs, linked local projects;
  publish blocked unless: >= 300 unique words, >= 1 local project, similarity to other landing
  pages < 60% (shingle/Jaccard check).
- keyword_clusters with one owning URL each; warn on cannibalization.
- Redirect manager (auto 301 on slug change, 404 log with hit counts).
- Split XML sitemaps (services, areas, landings, projects, posts, images) regenerated on
  ContentPublished; robots.txt and llms.txt generated from the DB and editable in settings.
- Canonical, hreflang (ar default, /en/ prepared), noindex for filters/search/thank-you pages.
- Automatic contextual internal links: service <-> areas <-> projects <-> posts.
Include Pest tests that assert the rendered JSON-LD and meta tags for each page type.
```

**معايير القبول:** أداة Rich Results Test من جوجل بتقبل الـ Schema في كل أنواع الصفحات، ولو غيّرت slug الرابط القديم بيحوّل للجديد.

### المرحلة 5: المحتوى ومعرض الأعمال (أسبوعين)

```
Implement content and portfolio modules, matching docs/design (Projects, ProjectDetail,
Blog, BlogCategory, Article, Search boards + specs/P3*, P4Spec, P4Components).
- content: pages, posts (body = Filament Builder JSON blocks; TOC built server-side from
  h2/h3; reading time; related services/projects), blog_categories, authors (engineer
  profiles), faqs (polymorphic).
- portfolio: showcase projects (area, property type, size m2, finishing level, duration,
  services, materials, optional challenges), images with stage before/during/after and
  alt/caption per locale, testimonials linked to a real project and customer (one table,
  optional rating; approved + consent both required to publish).
- Public pages per the boards: projects listing with Livewire filters in the query string
  (first page server-rendered, filtered URLs noindex, canonical strips filters), case study
  with stage tabs, before/after slider and progressive lightbox; blog, category, article.
- Global search /search with Laravel Scout (database driver now, Meilisearch later) across
  services, projects, posts and areas, per locale, grouped results, noindex.
- CMS states from specs/P3States: draft preview bar for editors, empty stages disabled,
  missing optional sections collapse, related-projects fallback chain.
```

**معايير القبول:** المحرر ينشر مشروع بصور قبل وبعد، ويظهر تلقائيًا في صفحة الخدمة وصفحة المنطقة المرتبطين بيه.

### المرحلة 6: CRM وتحويل الزوار لعملاء (أسبوعين)

```
Implement crm and analytics modules, matching docs/design (Quote, Contact, ThankYou boards,
specs/P4Spec, P4Components, P4Errors).
- Quote wizard (Livewire, 7 steps: Property, Services, Location, Details, Files, Contact,
  Review). Next validates only the current step; state kept server-side per session; data is
  never lost; visited steps clickable. Conditional fields as in the board (Other, area not
  listed, separate WhatsApp number). Governorate -> city cascade with coverage badge.
- QuoteFormSettings in admin: service options, budget ranges, start-time options,
  required-field toggles, upload on/off, max size and mime list.
- Uploads to temporary storage, virus-scanned, attached to the lead on submit. Egyptian
  mobile validation 01[0125]xxxxxxxx. Honeypot + rate limiting. Consent stored with policy
  version. Server 422 errors map to the same fields; error copy per specs/P4Errors.
- Submit returns a reference only after DB commit, then redirects to /thank-you with a
  signed one-time token. Contact form uses the same lead pipeline (source = contact).
- Capture landing URL, referrer, UTM, gclid, locale, first-touch and last-touch source.
- leads with LeadStatus enum, activities timeline, notes, round-robin assignment per area,
  lost reason required. Site-visit booking with engineer_slots and reminders.
- Filament CRM: kanban by status, filters, lead detail timeline; sales_agent sees only
  assigned leads (policy test). Admin theme from tokens.css admin type scale.
- GA4 via GTM: generate_lead fires only after the lead is saved. Dashboard widgets: leads by
  source, service, area, and the funnel.
```

**معايير القبول:** أي طلب من الموقع بيظهر في اللوحة بمصدره الصحيح، وبيتوزع على موظف، وحدث `generate_lead` بيظهر في GA4.

### المرحلة 7: الحاسبة الذكية وصفحة الأسعار (أسبوعين)

```
Implement the pricing module.
- price_rules per service per finishing level (finishing_levels already exists in catalog from
  phase 2) per unit (m2, room, point, linear m), with effective_from dates (keep price history).
- estimate_templates: which items apply per property type (apartment, villa, office, shop, clinic).
- Public calculator (Livewire, 4 steps): property type, area m2, rooms/bathrooms, level, optional
  extras. Shows a range (min-max) per section, never a single fake-precise number.
- To see the detailed breakdown the visitor enters name + phone -> creates a lead (source =
  calculator) and a saved estimate; branded Arabic PDF via spatie/laravel-pdf sent by email.
- /prices page rendered from price_rules with last-updated date; Dataset + FAQ schema.
- All figures editable only by admin/sales_manager; every change logged.
```

**معايير القبول:** لما تغيّر سعر من اللوحة الحاسبة وصفحة الأسعار بيتغيروا فورًا، والـ PDF بيطلع بالعربي مظبوط.

### المرحلة 8: الإطلاق (أسبوع)

```
Prepare production launch.
- Security: security headers, CSP, admin panels behind 2FA, rate limits, upload validation,
  backups (daily DB + media to off-site storage, restore tested), .env audit.
- Performance: route/config/view cache, OPcache, Redis cache for catalog queries with
  tag invalidation on ContentPublished, Cloudflare in front, R2 for media.
- Monitoring: Nightwatch or Sentry, Pulse, Horizon dashboard protected, uptime checks.
- Deployment: Forge (or Laravel Cloud) zero-downtime deploys from main via GitHub Actions.
- Remaining pages, built from the existing tokens and components, then design-reviewed:
  about, author profile, 404, 500, privacy and terms.
- Final SEO audit: crawl the site, fix broken links, verify sitemaps, canonical, schema,
  Core Web Vitals on mobile. Write docs/runbook.md for operations.
```

**معايير القبول:** الموقع شغال على الدومين بـ HTTPS، ومربوط بـ Search Console وGA4، والـ Sitemap متبعت، واسترجاع النسخة الاحتياطية اتجرب. **هنا الـ MVP خلص وبدأ يجيب عملاء.**

### المرحلة 9: عروض الأسعار الرقمية والعقود (V2، أسبوعين)

```
Implement the sales module.
- quotations generated from a site-visit: sections (rooms/areas) > items (service, material,
  qty, unit, unit price, level) with optional alternatives (quotation_options) the customer can
  toggle; totals recalculated live. Versioning: every edit after sending creates a new version.
- Public signed URL /q/{ulid} (noindex, expiring): interactive quotation page, accept/reject with
  reason, request changes, download PDF. Views and time-on-page tracked.
- contracts from an accepted quotation: template with variables, payment milestones table,
  e-signature (typed name + drawn signature + OTP to phone), signed PDF archived.
- Accepting a quotation moves the lead to won and creates customer + project (event driven).
```

**معايير القبول:** العميل يفتح عرض السعر من الموبايل، يغيّر بديل خامة ويشوف الإجمالي اتغيّر، ويوافق ويوقّع، والمشروع يتعمل لوحده.

### المرحلة 10: بوابة العميل وتطبيق الموقع (V2، 3 أسابيع)

```
Implement the projects module, the /portal panel and the /field panel.
- projects with phases (template per property type: demolition, plumbing, electrical, plaster,
  flooring, painting, carpentry, finishing touches, handover), tasks, planned vs actual dates.
- /field (PWA, mobile UI): supervisor checks in on site, posts a daily report with photos,
  progress % per phase, issues and material requests. Works on weak connections (queued upload).
- /portal: customer login by phone OTP; project timeline, daily photo feed, phase progress,
  documents (quotation, contract, invoices), change orders to approve/reject, messages thread
  with the project manager. Real-time updates via Reverb.
- change_orders: any extra work needs customer approval in the portal before execution;
  approved amounts update the contract total and milestones.
```

**معايير القبول:** المشرف يرفع صور من الموقع، والعميل يشوفها في البوابة في نفس اللحظة، وأي زيادة في الشغل مش بتتنفذ من غير موافقته.

### المرحلة 11: الدفعات والفواتير (V2، أسبوع)

```
Implement payments and invoices in the projects module.
- payment_milestones linked to phases; invoice issued when a milestone is due.
- Online payment via a PaymentGateway contract with a Paymob driver first (Fawry later);
  webhooks verified and idempotent; manual payments (cash/transfer) recorded by finance role.
- Customer sees balance, paid, due and receipts in the portal. Overdue reminders.
- Be ready for Egyptian e-invoicing (ETA) later: keep invoice data structured, not just PDFs.
```

### المرحلة 12: الضمان والصيانة (V2، أسبوع)

```
Implement the aftercare module.
- On handover: generate a warranty certificate per project (items, durations per item type),
  PDF with QR code to a public verification page /warranty/{ulid} (noindex).
- Customers open maintenance requests from the portal (category, photos, urgency);
  covered vs paid determined by warranty items; schedule a visit; close with photos.
- Periodic maintenance reminders (e.g. yearly AC/plumbing check) as upsell.
- After handover, send an automatic Google review request with the GBP review link.
```

### المرحلة 13: الإشعارات ومؤشر الأسعار (V2، أسبوع)

```
Implement the notifications module and the price index.
- Channels: mail, database, WhatsApp Business Cloud API (template messages, delivery webhooks),
  SMS fallback. Templates editable in admin with variables. Per-customer channel preferences.
- Wire events: lead created, visit booked/reminder, quotation sent/viewed, contract signed,
  daily report posted, change order pending, invoice due, maintenance updates.
- Price index: monthly job that snapshots average m2 price per level and area from accepted
  quotations (min sample size, outliers removed) into price_index_snapshots; public page with
  a chart and history, Dataset schema, and an embeddable widget other sites can use.
```

### المرحلة 14: الذكاء الاصطناعي (V3، 3 أسابيع)

```
Implement the ai module with the Laravel AI SDK (provider configurable via env).
- Embeddings (pgvector) for services, areas, posts, FAQs, projects; refreshed on publish.
- Website assistant: RAG answers in Egyptian Arabic from our own content only, with links;
  collects lead details conversationally and books a site visit through existing Actions;
  hands off to a human on request. Conversations stored and visible in the CRM.
- AI design preview: customer uploads a room photo + picks a style; generate concept images;
  clearly labelled as illustrative; counts and rate limits per user.
- Lead scoring: score new leads from structured fields + message text; explain the score.
- Admin helpers: draft meta descriptions, FAQ suggestions, alt text; always human-reviewed.
- Behind Pennant flags; cost tracking per feature.
```

### المرحلة 15: التوسع (V3، مستمر)

```
- English version: translate content, /en/ routes, hreflang, separate sitemaps.
- Referral program: referral codes per customer, tracked through leads to won, rewards ledger.
- Public JSON:API (Sanctum) documented with OpenAPI for a future mobile app.
- Multi-branch: branch scoping on leads, projects and staff when a new city office opens.
```

## 8. اللي محتاجينه منك، والتشغيل بعد الإطلاق

المنصة هتبقى قوية بقد البيانات الحقيقية اللي جواها. البنود دي لازم تبقى جاهزة قبل المرحلة اللي مكتوبة قدامها.

- [ ] اسم الشركة واللوجو والهوية (قبل المرحلة 2)
- [ ] أرقام التليفون والواتساب، وعنوان المقر لو موجود (قبل المرحلة 2)
- [ ] المناطق اللي بتشتغل فيها فعليًا، علشان نفعّل بس اللي تقدر تغطيه (قبل المرحلة 2)
- [ ] قائمة الخدمات اللي بتنفذها بفريقك واللي بتنفذها بمقاولين من الباطن (قبل المرحلة 2)
- [ ] صور مشاريع حقيقية قبل وبعد، ومعاها المنطقة والمساحة والمدة (قبل المرحلة 5)
- [ ] أسعار المتر لكل مستوى تشطيب، ومكونات كل مستوى (قبل المرحلة 7)
- [ ] مهندس أو اتنين بأسمائهم وخبرتهم ككتّاب للمحتوى (قبل المرحلة 5)
- [ ] دومين وحساب Google Business Profile وحساب GitHub (قبل المرحلة 8)
- [ ] شروط الضمان ومدده لكل نوع شغل، ونموذج العقد (قبل المرحلة 9)

**التشغيل الشهري بعد الإطلاق:**

| النشاط | الكمية في الشهر | المسؤول |
| --- | --- | --- |
| مقالات مفيدة بتجاوب أسئلة حقيقية | 4 | محرر المحتوى + مهندس للمراجعة |
| مشاريع منفذة جديدة بالصور | كل مشروع يتسلّم | مدير المشاريع |
| صفحات خدمة × منطقة جديدة (بشرط وجود مشروع محلي) | 1 لـ 2 | مدير الـ SEO |
| مراجعة Search Console: صفحات بتظهر ومحدش بيضغط عليها | 1 | مدير الـ SEO |
| تحديث الأسعار | 1 | مدير المبيعات |
| طلب تقييمات من العملاء اللي استلموا | تلقائي | المنصة |
| تحديث الحزم والتحديثات الأمنية | 1 | المطور (أو Claude Code) |

**مؤشرات النجاح (KPIs):** المهم عدد التعاقدات من جوجل، مش عدد الزيارات. اللوحة هتتابع القمع ده لكل خدمة وكل منطقة: ظهور في جوجل، ثم زيارات، ثم طلبات، ثم عملاء مؤهلين، ثم معاينات، ثم تعاقدات، ثم قيمة العقود. نتايج الـ SEO عادةً بتبدأ تظهر بعد 3 لـ 6 شهور من الإطلاق، والـ Local SEO أسرع.

**المدة الإجمالية التقريبية:** الـ MVP حوالي 3 لـ 4 شهور، وV2 حوالي 2 لـ 3 شهور كمان، وV3 مستمر. ده لو شغال بانتظام مع Claude Code وبتراجع كل مرحلة. ممكن تشغّل الموقع بعد المرحلة 8 وتبني الباقي وهو بيجيب عملاء.

## المصادر

- [Laravel 13 Release Notes](https://laravel.com/docs/13.x/releases)
- [Introducing Filament v5](https://filamentphp.com/content/danharrin-filament-v5-blueprint)
