<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Resources;

use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Models\User;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Policies\ContractPolicy;
use Finishing\Sales\Support\ContractFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ContractResource extends Resource
{
    protected static ?string $model = Contract::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getModelLabel(): string
    {
        return 'عقد';
    }

    public static function getPluralModelLabel(): string
    {
        return 'العقود';
    }

    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user instanceof User && ! ContractPolicy::seesAll($user)) {
            $quotations = Quotation::query()->select('id');
            Quotation::narrow($quotations, $user);
            $query->whereIn('quotation_id', $quotations);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('رقم العقد')->searchable()->copyable()->weight('bold'),
                TextColumn::make('customer_name')->label('العميل')->searchable(),
                TextColumn::make('customer_phone')->label('الموبايل')->searchable()->copyable(),
                TextColumn::make('total')->label('القيمة')->formatStateUsing(self::money(...))->sortable(),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(static fn (ContractStatus $state): string => $state->label())
                    ->color(static fn (ContractStatus $state): string => $state->color()),
                TextColumn::make('signed_at')->label('اتوقّع')->dateTime('Y-m-d H:i', 'Africa/Cairo')->placeholder('—')->sortable(),
                TextColumn::make('expires_at')->label('آخر معاد للتوقيع')->date('Y-m-d', 'Africa/Cairo'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([SelectFilter::make('status')->label('الحالة')->options(ContractStatus::options())])
            ->recordActions([ViewAction::make()])
            ->emptyStateHeading('لسه مفيش عقود')
            ->emptyStateDescription('العقد بيتعمل لوحده لما العميل يوافق على عرض السعر.');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('العقد')->columns(4)->schema([
                TextEntry::make('customer_name')->label('العميل'),
                TextEntry::make('customer_phone')->label('الموبايل')->copyable(),
                TextEntry::make('total')->label('القيمة')->formatStateUsing(self::money(...)),
                TextEntry::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(static fn (ContractStatus $state): string => $state->label())
                    ->color(static fn (ContractStatus $state): string => $state->color()),
                TextEntry::make('customer_email')->label('إيميل التوقيع')->columnSpan(2),
                TextEntry::make('expires_at')->label('آخر معاد للتوقيع')->dateTime('Y-m-d', 'Africa/Cairo'),
                TextEntry::make('email_taken')->label('تنبيه')->color('warning')->columnSpanFull()
                    ->visible(static fn (Contract $record): bool => $record->email_taken)
                    ->state('الإيميل ده متسجل لعميل تاني، فالعميل ده اتسجل من غير إيميل. راجع البيانات معاه.'),
            ]),
            Section::make('جدول الدفعات')->schema([
                TextEntry::make('payments')->hiddenLabel()->listWithLineBreaks()
                    ->state(static fn (Contract $record): array => $record->milestones
                        ->map(static fn ($row): string => $row->name.' ('.($row->percent / 100).'%): '.self::money($row->amount))->all()),
            ]),
            Section::make('التوقيع')->columns(3)->visible(static fn (Contract $record): bool => $record->signature !== null)->schema([
                TextEntry::make('signature.name')->label('الاسم المكتوب'),
                TextEntry::make('signed_at')->label('الوقت')->dateTime('Y-m-d H:i:s', 'Africa/Cairo'),
                TextEntry::make('signature.ip')->label('عنوان الإنترنت'),
                ImageEntry::make('drawing')->label('التوقيع')->imageHeight(90)
                    ->state(static function (Contract $record): ?string {
                        $image = $record->signature === null ? null : ContractFiles::read($record->signature->image_path);

                        return $image === null ? null : 'data:image/png;base64,'.base64_encode($image);
                    }),
                TextEntry::make('signature.user_agent')->label('المتصفح')->columnSpan(2),
                TextEntry::make('fingerprint')->label('بصمة نص العقد (SHA-256)')->copyable()->columnSpanFull(),
            ]),
            Section::make('نص العقد')->collapsed()->schema([
                TextEntry::make('body')->hiddenLabel()->extraAttributes(['style' => 'white-space: pre-line']),
            ]),
        ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContracts::route('/'),
            'view' => Pages\ViewContract::route('/{record}'),
        ];
    }

    private static function money(int $state): string
    {
        return Money::fromPiasters($state)->format();
    }
}
