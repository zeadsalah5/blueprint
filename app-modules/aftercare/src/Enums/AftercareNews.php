<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Enums;

/** Everything that can happen after a handover, as the activity log names it. */
enum AftercareNews: string
{
    case WarrantyPrepared = 'warranty.prepared';
    case WarrantyEdited = 'warranty.edited';
    case WarrantyIssued = 'warranty.issued';
    case WarrantyCancelled = 'warranty.cancelled';
    case RequestOpened = 'maintenance.opened';
    case CoverageChanged = 'maintenance.coverage_changed';
    case RequestPriced = 'maintenance.priced';
    case PriceApproved = 'maintenance.price_approved';
    case PriceDeclined = 'maintenance.price_declined';
    case VisitScheduled = 'maintenance.visit_scheduled';
    case VisitMoved = 'maintenance.visit_moved';
    case RequestDone = 'maintenance.done';
    case VisitUnsolved = 'maintenance.visit_unsolved';
    case PhotoAdded = 'maintenance.photo_added';
    case RequestCancelled = 'maintenance.cancelled';

    public function label(): string
    {
        return match ($this) {
            self::WarrantyPrepared => 'تجهيز مسودة ضمان',
            self::WarrantyEdited => 'تعديل مسودة ضمان',
            self::WarrantyIssued => 'إصدار شهادة ضمان',
            self::WarrantyCancelled => 'إلغاء شهادة ضمان',
            self::RequestOpened => 'طلب صيانة جديد',
            self::CoverageChanged => 'تغيير قرار الضمان',
            self::RequestPriced => 'تسعير طلب صيانة',
            self::PriceApproved => 'موافقة على سعر الصيانة',
            self::PriceDeclined => 'رفض سعر الصيانة',
            self::VisitScheduled => 'تحديد زيارة صيانة',
            self::VisitMoved => 'تغيير ميعاد زيارة صيانة',
            self::RequestDone => 'انتهاء طلب صيانة',
            self::VisitUnsolved => 'زيارة محتاجة متابعة',
            self::PhotoAdded => 'صورة من زيارة صيانة',
            self::RequestCancelled => 'إلغاء طلب صيانة',
        };
    }

    /** Drafts are the office's own business. */
    public function isPublic(): bool
    {
        return $this !== self::WarrantyPrepared && $this !== self::WarrantyEdited;
    }
}
