<?php

declare(strict_types=1);

namespace Finishing\Content\Database\Seeders;

use Finishing\Content\Enums\BlockType;
use Finishing\Content\Enums\PageKey;
use Finishing\Content\Models\Page;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Seeder;

/**
 * Creates the fixed pages as drafts. Safe to run again: a page that exists is
 * left alone.
 *
 * The legal drafts describe what this platform really does with a visitor's
 * data. Whatever only the company can decide is in [brackets], and the publish
 * button refuses a page that still has any. They are a starting point for a
 * lawyer, not legal advice. About is left empty: nobody here can say who the
 * company is.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        $this->page(PageKey::About, ['ar' => 'من نحن', 'en' => 'About us'], []);
        $this->page(PageKey::Privacy, ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy policy'], $this->privacy());
        $this->page(PageKey::Terms, ['ar' => 'الشروط والأحكام', 'en' => 'Terms and conditions'], $this->terms());
    }

    /**
     * @param  array<string, string>  $title
     * @param  list<array<string, mixed>>  $body
     */
    private function page(PageKey $key, array $title, array $body): void
    {
        Page::withTrashed()->firstOrCreate(
            ['key' => $key],
            ['title' => $title, 'body' => $body, 'status' => PublishStatus::Draft],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function p(string $ar, string $en): array
    {
        return ['type' => BlockType::Paragraph->value, 'data' => ['text' => ['ar' => $ar, 'en' => $en]]];
    }

    /**
     * @return array<string, mixed>
     */
    private function h(string $anchor, string $ar, string $en): array
    {
        return ['type' => BlockType::Heading2->value, 'data' => ['anchor' => $anchor, 'text' => ['ar' => $ar, 'en' => $en]]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function privacy(): array
    {
        return [
            $this->p('توضح هذه السياسة البيانات التي نجمعها من خلال الموقع، ولماذا نجمعها، ومن يطّلع عليها، وحقوقك عليها. المسؤول عن البيانات هو [الاسم القانوني للشركة]، وعنوانه [العنوان].',
                'This policy explains what we collect through this website, why, who sees it, and your rights over it. The controller is [legal company name], [address].'),
            $this->h('what-we-collect', 'البيانات التي نجمعها', 'What we collect'),
            $this->p('عند إرسال أي نموذج نحفظ ما تكتبه فيه: الاسم ورقم الهاتف، ورقم واتساب والبريد الإلكتروني والمنطقة إن أدخلتها، وتفاصيل مشروعك مثل نوع الوحدة والمساحة والميزانية والرسالة، وأي صور أو ملفات ترفعها، وحسابات التكلفة التي تطلبها.',
                'When you send a form we keep what you write in it: your name and phone, your WhatsApp number, email and area if you give them, details of your project such as the unit type, size, budget and message, any photos or files you upload, and any cost estimates you ask for.'),
            $this->p('نحفظ أيضًا وقت موافقتك وإصدار هذه السياسة وعنوان الإنترنت (IP) الذي أُرسلت منه، والصفحة أو الإعلان الذي وصلت منه إلينا. وعند رفع صورة نحذف بيانات موقع التصوير المخزنة بداخلها.',
                'We also keep when you agreed, the version of this policy, the IP address it was sent from, and the page or advert that brought you here. When you upload a photo we remove the location stored inside it.'),
            $this->h('why', 'لماذا نستخدمها', 'Why we use it'),
            $this->p('نستخدم بياناتك للرد على طلبك وإعداد التقديرات وعروض الأسعار وتحديد مواعيد المعاينة، ولمعرفة أي صفحاتنا وإعلاناتنا مفيد. الأساس هو موافقتك التي تعطيها عند الإرسال. لا نبيع بياناتك.',
                'We use it to answer your request, prepare estimates and quotations, arrange site visits, and learn which of our pages and adverts are useful. The basis is the consent you give when you send the form. We do not sell your data.'),
            $this->h('cookies', 'ملفات الارتباط والقياس', 'Cookies and measurement'),
            $this->p('نستخدم ملفات ارتباط ضرورية لعمل الموقع، مثل حفظ خطوات النموذج. [اذكر هنا إن كان Google Analytics مفعّلًا، أو احذف هذه الجملة]. لا نرسل اسمك أو هاتفك أو بريدك إلى أدوات القياس.',
                'We use cookies the site needs to work, such as remembering the steps of a form. [State here whether Google Analytics is on, or delete this sentence]. We never send your name, phone or email to measurement tools.'),
            $this->h('who', 'من يطّلع عليها', 'Who sees it'),
            $this->p('يطّلع عليها موظفونا المسؤولون عن طلبك، ومقدم خدمة استضافة الموقع، [ومقدم خدمة البريد الإلكتروني وأي جهة أخرى]. قد تُحفظ البيانات على خوادم خارج مصر [أكّد مكان الخوادم].',
                'It is seen by the staff handling your request, our hosting provider, [and our email provider and anyone else]. It may be stored on servers outside Egypt [confirm where].'),
            $this->h('how-long', 'مدة الاحتفاظ', 'How long we keep it'),
            $this->p('نحذف الملفات المرفوعة في نموذج لم يُرسل خلال يوم تقريبًا. ونحتفظ ببيانات الطلبات لمدة [اكتب المدة].',
                'Files uploaded to a form that was never sent are deleted after about a day. We keep requests for [state the period].'),
            $this->h('your-rights', 'حقوقك', 'Your rights'),
            $this->p('لك أن تطلب الاطلاع على بياناتك أو تصحيحها أو حذفها، وأن تسحب موافقتك في أي وقت، وفقًا لقانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020. راسلنا على [البريد الإلكتروني] ونرد خلال [المدة].',
                'You may ask to see, correct or delete your data, and withdraw your consent at any time, under Egypt’s Personal Data Protection Law No. 151 of 2020. Write to [email] and we will reply within [period].'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function terms(): array
    {
        return [
            $this->p('باستخدامك هذا الموقع فإنك توافق على هذه الشروط. الموقع مملوك ومُدار بواسطة [الاسم القانوني للشركة]، سجل تجاري رقم [الرقم].',
                'By using this website you agree to these terms. It is owned and run by [legal company name], commercial register no. [number].'),
            $this->h('estimates', 'الأسعار والتقديرات', 'Prices and estimates'),
            $this->p('الأسعار المنشورة ونتائج حاسبة التكلفة مدى تقديري للمساعدة في التخطيط، وليست عرض سعر ولا التزامًا بالتنفيذ. السعر النهائي يكون في عرض سعر مكتوب بعد المعاينة وتحديد الخامات.',
                'Published prices and calculator results are ranges to help you plan. They are not a quotation or a commitment to do the work. The final price is in a written quotation, after a site visit and once materials are chosen.'),
            $this->h('requests', 'إرسال الطلبات', 'Sending a request'),
            $this->p('إرسال نموذج لا يُنشئ عقدًا بيننا. يبدأ الالتزام فقط بعقد مكتوب موقّع من الطرفين. أنت مسؤول عن صحة البيانات التي ترسلها، وعن أن يكون لك حق إرسال الصور والملفات المرفقة.',
                'Sending a form does not create a contract. We are committed only by a written contract signed by both of us. You are responsible for the accuracy of what you send, and for having the right to send any photos or files.'),
            $this->h('content', 'محتوى الموقع', 'Content of the site'),
            $this->p('النصوص والصور والتصميمات مملوكة لنا أو مستخدمة بإذن. لا يجوز نسخها لأغراض تجارية دون موافقة مكتوبة. الموقع للمعلومات العامة، وقد نحدّث محتواه في أي وقت.',
                'Text, images and designs belong to us or are used with permission. They may not be copied for commercial use without written consent. The site gives general information and may be updated at any time.'),
            $this->h('law', 'القانون المطبق', 'Governing law'),
            $this->p('تخضع هذه الشروط لقوانين جمهورية مصر العربية، وتختص بنظر أي نزاع محاكم [المدينة].',
                'These terms are governed by the laws of the Arab Republic of Egypt. The courts of [city] have jurisdiction.'),
            $this->h('contact', 'التواصل', 'Contact'),
            $this->p('لأي سؤال عن هذه الشروط راسلنا على [البريد الإلكتروني].', 'For any question about these terms, write to [email].'),
        ];
    }
}
