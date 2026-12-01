<?php

declare(strict_types=1);

namespace Finishing\Identity\Enums;

/**
 * The nine staff roles (ADR 7). Customers are not staff and hold no role here;
 * they authenticate on their own guard.
 *
 * The enum is the single source of truth: the seeder, the policy tests and the
 * Filament panel gates all read it, so adding a role is one edit.
 */
enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case SeoManager = 'seo_manager';
    case ContentEditor = 'content_editor';
    case SalesManager = 'sales_manager';
    case SalesAgent = 'sales_agent';
    case ProjectManager = 'project_manager';
    case SiteSupervisor = 'site_supervisor';
    case Finance = 'finance';

    /**
     * Arabic label shown in the admin UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'مدير عام',
            self::Admin => 'مدير',
            self::SeoManager => 'مدير تحسين محركات البحث',
            self::ContentEditor => 'محرر محتوى',
            self::SalesManager => 'مدير مبيعات',
            self::SalesAgent => 'مندوب مبيعات',
            self::ProjectManager => 'مدير مشاريع',
            self::SiteSupervisor => 'مشرف موقع',
            self::Finance => 'حسابات',
        };
    }

    /**
     * Roles allowed into the /admin panel. A site supervisor works only from
     * /field, so they are deliberately absent.
     *
     * @return list<self>
     */
    public static function adminPanel(): array
    {
        return [
            self::SuperAdmin,
            self::Admin,
            self::SeoManager,
            self::ContentEditor,
            self::SalesManager,
            self::SalesAgent,
            self::ProjectManager,
            self::Finance,
        ];
    }

    /**
     * Roles allowed into the /field panel.
     *
     * @return list<self>
     */
    public static function fieldPanel(): array
    {
        return [self::SiteSupervisor, self::ProjectManager, self::SuperAdmin];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $r): string => $r->value, self::cases());
    }

    /**
     * @return array<string, string> value => Arabic label, for Filament selects.
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
