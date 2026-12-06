<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChecksAdminPageAccess;
use App\Models\Category;
use App\Services\Catalog\ProductExcelImportService;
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
                        '<li>ردیف‌ها با <strong>code</strong> شناسایی می‌شوند (هر روز می‌توانید همان فایل را آپلود کنید).</li>'.
                        '<li>فقط ستون‌هایی که در <strong>ردیف اول</strong> هستند به‌روز می‌شوند؛ تصاویر، توضیحات و فیلدهای غیرموجود در اکسل دست نخورده می‌مانند.</li>'.
                        '<li>سلول خالی = بدون تغییر برای همان فیلد.</li>'.
                        '<li>ستون <code>?</code> در فایل شما به‌عنوان بارکد در گزینه‌های تنوع ذخیره می‌شود.</li>'.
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
                    ->helperText('ستون‌های پشتیبانی‌شده: price, unit, count, title, ?, code, color, size'),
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
        return $schema->components([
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
        ]);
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
            $result = $importer->import(
                $path,
                (bool) ($state['allow_create'] ?? true),
                filled($state['default_category_id'] ?? null) ? (int) $state['default_category_id'] : null,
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

    /**
     * @param  mixed  $file
     */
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