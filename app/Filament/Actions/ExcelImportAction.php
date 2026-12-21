<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Csv\Reader as CsvReader;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class ExcelImportAction extends ImportAction
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tombol unduh template Excel (.xlsx) langsung di header modal
        $this->modalActions(fn (): array => [
            Action::make('downloadExampleXlsx')
                ->label('Unduh Template Excel (.xlsx)')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('gray')
                ->action(function () {
                    $importerClass = $this->getImporter();
                    $columns = $importerClass::getColumns();

                    $headers = [];
                    $examples = [];

                    foreach ($columns as $column) {
                        $headers[] = $column->getName();
                        $columnExamples = $column->getExamples();
                        $examples[] = is_array($columnExamples) ? ($columnExamples[0] ?? '') : '';
                    }

                    $tempPath = storage_path('app/temp_template_' . Str::random(8) . '.xlsx');

                    $writer = new XlsxWriter();
                    $writer->openToFile($tempPath);
                    $writer->addRow(Row::fromValues($headers));
                    $writer->addRow(Row::fromValues($examples));
                    $writer->close();

                    $filename = Str::kebab(class_basename($importerClass)) . '-template.xlsx';

                    return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
                }),
        ]);
    }

    public function getDefaultFormSchema(): array
    {
        return [
            FileUpload::make('file')
                ->label('File Excel (.xlsx) atau CSV (.csv)')
                ->placeholder('Seret file Excel (.xlsx) atau CSV ke sini')
                ->acceptedFileTypes([
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/vnd.ms-excel',
                    'text/csv',
                    'text/plain',
                    '.xlsx',
                    '.xls',
                    '.csv',
                ])
                ->rules($this->getFileValidationRules())
                ->afterStateUpdated(function (FileUpload $component, Set $set, $state): void {
                    if (! $state instanceof TemporaryUploadedFile) {
                        return;
                    }

                    $extension = strtolower($state->getClientOriginalExtension());

                    // Jika unggahan berupa .xlsx / .xls, konversi otomatis ke file sementara .csv
                    if (in_array($extension, ['xlsx', 'xls'])) {
                        $csvPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'import_' . Str::random(12) . '.csv';
                        $csvHandle = fopen($csvPath, 'w');

                        $reader = new XlsxReader();
                        $reader->open($state->getRealPath());

                        foreach ($reader->getSheetIterator() as $sheet) {
                            foreach ($sheet->getRowIterator() as $row) {
                                $values = array_map(function ($cell) {
                                    $val = $cell->getValue();
                                    if ($val instanceof \DateTimeInterface) {
                                        return $val->format('Y-m-d');
                                    }
                                    return (string) $val;
                                }, $row->getCells());

                                fputcsv($csvHandle, $values);
                            }
                            break; // Baca sheet pertama saja
                        }

                        $reader->close();
                        fclose($csvHandle);

                        $state = new UploadedFile(
                            $csvPath,
                            pathinfo($state->getClientOriginalName(), PATHINFO_FILENAME) . '.csv',
                            'text/csv',
                            null,
                            true
                        );

                        $set('file', $state);
                    }

                    try {
                        $csvStream = $this->getUploadedFileStream($state);

                        if (! $csvStream) {
                            return;
                        }

                        $csvReader = CsvReader::createFromStream($csvStream);
                        $csvReader->setDelimiter($this->guessCsvDelimiter($csvReader));
                        $csvReader->setHeaderOffset($this->getHeaderOffset() ?? 0);

                        $csvColumns = $csvReader->getHeader();
                        $lowercaseCsvColumnValues = array_map('strtolower', $csvColumns);
                        $lowercaseCsvColumnKeys = array_combine($lowercaseCsvColumnValues, $csvColumns);

                        $set('columnMap', array_reduce($this->getImporter()::getColumns(), function (array $carry, $column) use ($lowercaseCsvColumnKeys, $lowercaseCsvColumnValues) {
                            $carry[$column->getName()] = $lowercaseCsvColumnKeys[
                                Arr::first(
                                    array_intersect(
                                        $lowercaseCsvColumnValues,
                                        $column->getGuesses(),
                                    ),
                                )
                            ] ?? null;

                            return $carry;
                        }, []));
                    } catch (ValidationException $exception) {
                        $component->state([]);
                        throw $exception;
                    }
                })
                ->storeFiles(false)
                ->visibility('private')
                ->required(),

            Fieldset::make('Pemetaan Kolom')
                ->schema(fn (Get $get): array => $this->getColumnMapFormSchema($get))
                ->statePath('columnMap')
                ->visible(fn (Get $get): bool => $get('file') instanceof UploadedFile || $get('file') instanceof TemporaryUploadedFile),
        ];
    }
}