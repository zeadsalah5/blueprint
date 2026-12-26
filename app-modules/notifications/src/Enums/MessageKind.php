<?php

declare(strict_types=1);

namespace Finishing\Notifications\Enums;

use Finishing\Notifications\Data\MessageSource;

/**
 * Every email to a customer whose words the office may change.
 *
 * Sign-in and signing codes are not here: they are never edited, never logged
 * and never sent again.
 */
enum MessageKind: string
{
    case LeadReceived = 'lead_received';
    case EstimateReady = 'estimate_ready';
    case VisitBooked = 'visit_booked';
    case VisitReminder = 'visit_reminder';
    case QuotationSent = 'quotation_sent';
    case ContractSigned = 'contract_signed';
    case SiteReport = 'site_report';
    case ChangeOrder = 'change_order';
    case ProjectMessage = 'project_message';
    case PaymentRequested = 'payment_requested';
    case PaymentReceived = 'payment_received';
    case PaymentRejected = 'payment_rejected';
    case PaymentDue = 'payment_due';
    case PaymentOverdue = 'payment_overdue';
    case WarrantyIssued = 'warranty_issued';
    case MaintenancePriced = 'maintenance_priced';
    case MaintenanceScheduled = 'maintenance_scheduled';
    case MaintenanceMoved = 'maintenance_moved';
    case MaintenanceDone = 'maintenance_done';
    case MaintenanceCancelled = 'maintenance_cancelled';
    case CheckDue = 'check_due';
    case ReviewInvitation = 'review_invitation';

    public function label(): string
    {
        return match ($this) {
            self::LeadReceived => 'استلمنا طلبك',
            self::EstimateReady => 'تقدير الحاسبة',
            self::VisitBooked => 'تأكيد المعاينة',
            self::VisitReminder => 'تذكير بالمعاينة',
            self::QuotationSent => 'عرض السعر',
            self::ContractSigned => 'نسخة العقد',
            self::SiteReport => 'تقرير الموقع اليومي',
            self::ChangeOrder => 'شغل إضافي محتاج موافقة',
            self::ProjectMessage => 'رسالة من مدير المشروع',
            self::PaymentRequested => 'مطالبة بدفعة',
            self::PaymentReceived => 'استلام دفعة',
            self::PaymentRejected => 'صورة تحويل اترفضت',
            self::PaymentDue => 'ميعاد الدفعة النهارده',
            self::PaymentOverdue => 'دفعة متأخرة',
            self::WarrantyIssued => 'صدور شهادة الضمان',
            self::MaintenancePriced => 'تكلفة الصيانة',
            self::MaintenanceScheduled => 'ميعاد زيارة الصيانة',
            self::MaintenanceMoved => 'تغيير ميعاد الصيانة',
            self::MaintenanceDone => 'انتهاء الصيانة',
            self::MaintenanceCancelled => 'إلغاء طلب الصيانة',
            self::CheckDue => 'تذكير بالفحص الدوري',
            self::ReviewInvitation => 'طلب تقييم على جوجل',
        };
    }

    /** What the customer turns this off with, or null when it always goes. */
    public function topic(): ?MessageTopic
    {
        return match ($this) {
            self::SiteReport => MessageTopic::SiteReports,
            self::CheckDue => MessageTopic::Checks,
            default => null,
        };
    }

    /** Whether it opens something in the portal, and so belongs in the portal's list too. */
    public function isAboutProject(): bool
    {
        return ! in_array($this, [self::LeadReceived, self::EstimateReady, self::VisitBooked, self::VisitReminder,
            self::QuotationSent, self::ContractSigned, self::ReviewInvitation], true);
    }

    /**
     * The words that may appear in the template, with an example of each.
     *
     * @return array<string, array{string, string}> name => [what it is, example]
     */
    public function words(): array
    {
        $name = ['name' => ['اسم العميل', 'منى أحمد']];
        $visit = $name + ['date' => ['يوم المعاينة', 'الأحد 4 يناير 2026'], 'time' => ['الساعة', '11:00 ص'], 'reference' => ['رقم الطلب', 'L-000123']];
        $payment = ['reference' => ['رقم المطالبة', 'PR-000123'], 'project' => ['رقم المشروع', 'P-000123']];
        $request = ['reference' => ['رقم الطلب', 'M-000123']];

        return match ($this) {
            self::LeadReceived => $name + ['reference' => ['رقم الطلب', 'L-000123']],
            self::EstimateReady => $name + ['range' => ['مدى التكلفة', '000 – 000 جنيه'], 'reference' => ['رقم الطلب', 'L-000123']],
            self::VisitBooked, self::VisitReminder => $visit,
            self::QuotationSent => $name + ['reference' => ['رقم العرض', 'Q-000123'], 'date' => ['آخر يوم في العرض', '18 يناير 2026']],
            self::ContractSigned => $name + ['reference' => ['رقم العقد', 'C-000123']],
            self::SiteReport => ['reference' => ['رقم المشروع', 'P-000123'], 'date' => ['اليوم', 'الأحد 4 يناير']],
            self::ChangeOrder => ['reference' => ['رقم أمر التغيير', 'CO-000123'], 'title' => ['العمل الإضافي', 'تغيير باب المطبخ']],
            self::ProjectMessage => ['reference' => ['رقم المشروع', 'P-000123']],
            self::PaymentRequested, self::PaymentReceived, self::PaymentRejected, self::PaymentDue, self::PaymentOverdue => $payment,
            self::WarrantyIssued => ['reference' => ['رقم الشهادة', 'W-000123']],
            self::MaintenanceScheduled, self::MaintenanceMoved => $request + ['when' => ['ميعاد الزيارة', 'الأحد 4 يناير، 11:00 ص']],
            self::MaintenancePriced, self::MaintenanceDone, self::MaintenanceCancelled => $request,
            self::CheckDue => ['checks' => ['الفحوصات المطلوبة', "• فحص العزل\n• فحص السباكة"]],
            self::ReviewInvitation => $name + ['brand' => ['اسم الشركة', (string) __('brand')]],
        };
    }

    /** The original words: where they live in lang/. */
    public function source(): MessageSource
    {
        $pay = static fn (string $news): MessageSource => new MessageSource('portal.mail.pay.'.$news.'.subject', ['portal.mail.pay.'.$news.'.body'], ['portal.mail.pay.safety'], 'portal.mail.pay.button');
        $after = static fn (string $news): MessageSource => new MessageSource('aftercare.mail.'.$news.'.subject', ['aftercare.mail.'.$news.'.body'], [], 'aftercare.mail.button');

        return match ($this) {
            self::LeadReceived => new MessageSource('crm.received.subject', ['crm.visit.greeting', 'crm.received.body', 'crm.visit.reference']),
            self::EstimateReady => new MessageSource('calc.mail.subject', ['calc.mail.hello', 'calc.mail.body', 'calc.rangeNote', 'calc.reference']),
            self::VisitBooked => new MessageSource('crm.visit.confirm_subject', ['crm.visit.greeting', 'crm.visit.confirm_body', 'crm.visit.reference']),
            self::VisitReminder => new MessageSource('crm.visit.remind_subject', ['crm.visit.greeting', 'crm.visit.remind_body', 'crm.visit.reference']),
            self::QuotationSent => new MessageSource('quotation.mail.subject', ['calc.mail.hello', 'quotation.mail.body'], ['quotation.validUntil', 'quotation.mail.private'], 'quotation.mail.open'),
            self::ContractSigned => new MessageSource('contract.mail.copySubject', ['calc.mail.hello', 'contract.mail.copyBody']),
            self::SiteReport => new MessageSource('portal.mail.reportSubject', ['portal.mail.reportBody'], [], 'portal.mail.orderButton'),
            self::ChangeOrder => new MessageSource('portal.mail.orderSubject', ['portal.mail.orderBody'], [], 'portal.mail.orderButton'),
            self::ProjectMessage => new MessageSource('portal.mail.messageSubject', ['portal.mail.messageBody'], [], 'portal.mail.orderButton'),
            self::PaymentRequested => $pay('requested'),
            self::PaymentReceived => $pay('received'),
            self::PaymentRejected => $pay('rejected'),
            self::PaymentDue => $pay('due'),
            self::PaymentOverdue => $pay('overdue'),
            self::WarrantyIssued => $after('warranty'),
            self::MaintenancePriced => $after('priced'),
            self::MaintenanceScheduled => $after('scheduled'),
            self::MaintenanceMoved => $after('moved'),
            self::MaintenanceDone => $after('done'),
            self::MaintenanceCancelled => $after('cancelled'),
            self::CheckDue => new MessageSource('aftercare.mail.check.subject', ['aftercare.mail.check.body', '{checks}', 'aftercare.mail.check.how'], [], 'aftercare.mail.check.button'),
            self::ReviewInvitation => new MessageSource('aftercare.mail.review.subject', ['aftercare.mail.review.body'], ['aftercare.mail.review.end'], 'aftercare.mail.review.button'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $kind): array => [$kind->value, $kind->label()], self::cases()), 1, 0);
    }
}
