<?php

namespace App\Filament\Resources\SchoolCalendars\Schemas;

use App\Models\AcademicYear;
use App\Models\Classroom;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class SchoolCalendarForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran (Aktif)')
                    ->relationship(
                        name: 'academicYear',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)
                    )
                    ->default(fn () => AcademicYear::where('is_active', true)->value('id'))
                    ->disabled()
                    ->dehydrated()
                    ->required(),
                Select::make('type')
                    ->label('Jenis Agenda')
                    ->options([
                        'holiday' => 'Hari Libur (Tidak Ada Absensi)',
                        'non_teaching' => 'Non-Teaching (Classmeeting / Upacara / LDKS)',
                    ])
                    ->default('non_teaching')
                    ->live()
                    ->required(),
                TextInput::make('title')
                    ->label('Nama Agenda / Hari Libur')
                    ->placeholder('Contoh: Classmeeting Akhir Semester / Libur Nasional')
                    ->required()
                    ->columnSpanFull(),
                DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->required(),
                DatePicker::make('end_date')
                    ->label('Tanggal Selesai')
                    ->afterOrEqual('start_date')
                    ->required(),
                Toggle::make('require_gate_attendance')
                    ->label('Tetap Wajib Absensi Gerbang?')
                    ->helperText('Aktifkan untuk kegiatan seperti Classmeeting; matikan untuk Hari Libur.')
                    ->default(fn ($get) => $get('type') === 'non_teaching')
                    ->columnSpanFull(),
                CheckboxList::make('classroom_ids')
                    ->label('Target Kelas (Kosongkan Jika Berlaku Semua Kelas)')
                    ->options(fn () => Classroom::orderBy('name')->pluck('name', 'id'))
                    ->columns(3)
                    ->bulkToggleable()
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Keterangan Tambahan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}