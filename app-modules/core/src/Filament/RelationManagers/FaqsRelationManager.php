<?php

declare(strict_types=1);

namespace Finishing\Core\Filament\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Finishing\Core\Filament\Support\LocaleTabs;
use Finishing\Core\Models\Faq;
use Illuminate\Database\Eloquent\Builder;

/**
 * Attach shared questions to a service, an area, a landing page or an article.
 *
 * One manager for every owner, because an FAQ is one table: the editor either
 * attaches a question that already exists — which is the point of the shared
 * table — or writes a new one here and it is attached on save.
 *
 * Ordering is on the pivot, so the same question can sit third on a service
 * and first on an article.
 */
class FaqsRelationManager extends RelationManager
{
    protected static string $relationship = 'faqs';

    protected static ?string $title = 'الأسئلة الشائعة';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("question.{$locale}")
                    ->label('السؤال')
                    ->required(LocaleTabs::isRequired($locale))
                    ->maxLength(200),

                // Plain text, not a rich editor: the same answer becomes
                // FAQPage JSON-LD, which may carry no markup, and an answer
                // that reads differently to a crawler than to a visitor is
                // exactly what the SEO rules forbid.
                Textarea::make("answer.{$locale}")
                    ->label('الإجابة')
                    ->rows(4)
                    ->required(LocaleTabs::isRequired($locale)),
            ], 'faq-locales'),

            Toggle::make('is_active')
                ->label('ظاهر')
                ->default(true)
                ->helperText('إخفاؤه هنا يخفيه في كل صفحة مرتبط بها.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('question')
                    ->label('السؤال')
                    ->wrap()
                    ->limit(90),

                IconColumn::make('is_active')
                    ->label('ظاهر')
                    ->boolean(),

                TextColumn::make('attachments_count')
                    ->label('مستخدم في')
                    ->counts('faqables')
                    ->badge()
                    ->tooltip('عدد الصفحات المرتبط بها هذا السؤال'),
            ])
            ->headerActions([
                // Reuse before rewrite: the list offers every question not
                // already on this record.
                AttachAction::make()
                    ->label('اربط سؤالًا موجودًا')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['question'])
                    ->modalHeading('اربط سؤالًا موجودًا'),

                CreateAction::make()->label('سؤال جديد'),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make()->label('فك الربط'),
                DeleteAction::make()
                    ->label('حذف نهائي')
                    ->modalDescription('سيُحذف السؤال من كل الصفحات المرتبط بها، وليس من هذه الصفحة فقط.'),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->withCount('faqables'));
    }

    /**
     * @return class-string<Faq>
     */
    protected function getModel(): string
    {
        return Faq::class;
    }
}
