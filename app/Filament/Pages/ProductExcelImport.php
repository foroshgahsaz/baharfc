<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChecksAdminPageAccess;
use App\Models\Category;
use App\Models\ProductExcelImportLog;
use App\Services\Catalog\ProductExcelImportService;
use App\Support\SchemaGuard;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use UnitEnum;

class ProductExcelImport extends Page implements HasSchemas
{
    use ChecksAdminPageAccess;
    use InteractsWithSchemas;

    protected static function adminPagePermission(): string
    {
        return 'products.update';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'ورود اکسل محصولات';

    protected static ?string $title = 'ورود و به‌روزرسانی محصولات با اکسل';

    protected static string|UnitEnum|null $navigationGroup = 'فروشگاه';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'product-excel-import';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'allow_create' => true,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_sample')
                ->label('دانلود فایل نمونه')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action('downloadSample'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->statePath('data')
            ->components([
                Placeholder::make('guide')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        '<ul style="margin:0;padding-inline-start:1.1rem;line-height:1.8;font-size:0.9rem;">'.
                        '<li><strong>code</strong> = کد محصول (یکسان برای همه تنوع‌ها)؛ هر ردیف با <strong>color + size</strong> یک تنوع است.</li>'.
                        '<li>ستون‌ها: price, unit, count, title, code, color, size, category</li>'.
                        '<li>فقط ستون‌های موجود در ردیف اول فایل به‌روز می‌شوند؛ تصویر و توضیحات محصول دست‌نخورده می‌ماند.</li>'.
                        '<li>دسته (<strong>category</strong>) فقط هنگام <em>ایجاد</em> محصول جدید از اکسل اعمال می‌شود.</li>'.
                        '</ul>'
                    )),
                FileUpload::make('file')
                    ->label('فایل اکسل (.xlsx)')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                    ])
                    ->required()
                    ->maxSize(10240)
                    ->disk('local')
                    ->directory('imports/products')
                    ->visibility('private')
                    ->helperText('ستون‌ها: price, unit, count, title, code, color, size, category'),
                Select::make('default_category_id')
                    ->label('دسته پیش‌فرض (فقط محصول جدید)')
                    ->options(fn () => Category::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->preload()
                    ->native(false),
                Toggle::make('allow_create')
                    ->label('ایجاد محصول/تنوع جدید در صورت نبودن code')
                    ->default(true),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        $components = [
            Section::make('ورود اکسل')
                ->schema([
                    Form::make([EmbeddedSchema::make('form')])
                        ->id('product-excel-import-form')
                        ->livewireSubmitHandler('runImport')
                        ->footer([
                            Actions::make([
                                Action::make('run')
                                    ->label('اجرای ورود / به‌روزرسانی')
                                    ->icon(Heroicon::OutlinedArrowUpTray)
                                    ->submit('runImport'),
                            ]),
                        ]),
                ]),
        ];

        if (SchemaGuard::hasTable('product_excel_import_logs')) {
            $components[] = Section::make('سابقه بارگذاری‌ها')
                ->schema([
                    Placeholder::make('import_logs')
                        ->hiddenLabel()
                        ->content(fn () => new HtmlString($this->importLogsTableHtml())),
                ])
                ->collapsed();
        }

        return $schema->components($components);
    }

    private function importLogsTableHtml(): string
    {
        $logs = ProductExcelImportLog::query()
            ->with('user:id,name')
            ->latest()
            ->limit(15)
            ->get();

        if ($logs->isEmpty()) {
            return '<p style="color:#64748b;font-size:0.9rem;">هنوز بارگذاری ثبت نشده است.</p>';
        }

        $rows = $logs->map(function (ProductExcelImportLog $log) {
            $when = $log->created_at?->timezone(config('app.timezone'))->format('Y/m/d H:i') ?? '—';
            $who = e($log->user?->name ?? 'سیستم');
            $file = e($log->file_name ?? '—');

            return '<tr>'.
                '<td style="padding:6px 8px;border-bottom:1px solid #eee;">'.$when.'</td>'.
                '<td style="padding:6px 8px;border-bottom:1px solid #eee;">'.$who.'</td>'.
                '<td style="padding:6px 8px;border-bottom:1px solid #eee;">'.$file.'</td>'.
                '<td style="padding:6px 8px;border-bottom:1px solid #eee;">به‌روز: '.(int) $log->variants_updated.' | جدید: '.(int) $log->variants_created.' | محصول: '.(int) $log->products_created.' | رد: '.(int) $log->skipped.'</td>'.
                '</tr>';
        })->implode('');

        return '<div style="overflow:auto;"><table style="width:100%;font-size:0.85rem;border-collapse:collapse;text-align:right;">'.
            '<thead><tr>'.
            '<th style="padding:6px 8px;text-align:right;">زمان</th>'.
            '<th style="padding:6px 8px;text-align:right;">کاربر</th>'.
            '<th style="padding:6px 8px;text-align:right;">فایل</th>'.
            '<th style="padding:6px 8px;text-align:right;">خلاصه</th>'.
            '</tr></thead><tbody>'.$rows.'</tbody></table></div>';
    }

    public function runImport(ProductExcelImportService $importer): void
    {
        @set_time_limit(300);

        $state = $this->form->getState();
        $path = $this->resolveUploadedPath($state['file'] ?? null);

        if ($path === null) {
            Notification::make()->title('فایل اکسل انتخاب نشده است.')->danger()->send();

            return;
        }

        try {
            $fileLabel = is_string($state['file'] ?? null)
                ? basename(is_array($state['file']) ? (string) reset($state['file']) : $state['file'])
                : 'import.xlsx';

            $result = $importer->import(
                $path,
                (bool) ($state['allow_create'] ?? true),
                filled($state['default_category_id'] ?? null) ? (int) $state['default_category_id'] : null,
                Auth::id(),
                $fileLabel,
            );

            $body = sprintf(
                'ردیف: %d | تنوع به‌روز: %d | تنوع جدید: %d | محصول جدید: %d | رد شده: %d',
                $result['rows_total'],
                $result['variants_updated'],
                $result['variants_created'],
                $result['products_created'],
                $result['skipped'],
            );

            $notification = Notification::make()
                ->title('ورود اکسل انجام شد')
                ->body($body)
                ->success();

            if ($result['errors'] !== []) {
                $notification->body($body."\n".implode("\n", array_slice($result['errors'], 0, 8)));
            }

            $notification->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('خطا در ورود اکسل')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    public function downloadSample(): BinaryFileResponse
    {
        $path = resource_path('import-templates/product-import-sample.xlsx');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'product-import-sample.xlsx');
    }

    private function resolveUploadedPath(mixed $file): ?string
    {
        if (is_array($file)) {
            $file = $file[array_key_first($file)] ?? null;
        }

        if (! is_string($file) || $file === '') {
            return null;
        }

        if (is_file($file)) {
            return $file;
        }

        $localPath = Storage::disk('local')->path($file);
        if (is_file($localPath)) {
            return $localPath;
        }

        return null;
    }
}
