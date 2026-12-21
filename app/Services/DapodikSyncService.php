<?php

namespace App\Services;

use App\Models\{AcademicYear, Classroom, Major, Schedule, Setting, Student, Subject, Teacher, User};
use Illuminate\Http\Client\{ConnectionException, PendingRequest};
use Illuminate\Support\Facades\{DB, Hash, Http, Schema};
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DapodikSyncService
{
    protected string $baseUrl;
    protected string $token;
    protected string $npsn;
    protected int $timeout;

    public function __construct()
    {
        $config = Setting::getGroup('dapodik_config', [
            'base_url' => 'http://localhost:5774',
            'token'    => '',
            'npsn'     => '',
            'timeout'  => 120,
        ]);

        $this->baseUrl = rtrim(trim((string) ($config['base_url'] ?? 'http://localhost:5774')), '/');
        $this->token   = trim((string) ($config['token'] ?? ''));
        $this->npsn    = trim((string) ($config['npsn'] ?? ''));
        $this->timeout = (int) ($config['timeout'] ?? 120);
    }

    protected function client(): PendingRequest
    {
        if ($this->token === '' || $this->npsn === '') {
            throw new RuntimeException('Token Web Service atau NPSN Dapodik belum diisi di Pengaturan.');
        }

        return Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->token,
                'Accept'        => 'application/json',
            ])
            ->timeout($this->timeout);
    }

    protected function fetchEndpoint(string $endpoint): array
    {
        $url = "{$this->baseUrl}/WebService/{$endpoint}";

        try {
            $response = $this->client()->get($url, [
                'npsn' => $this->npsn,
            ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException(
                "Gagal menjangkau server Dapodik ({$url})\n" .
                "Detail Koneksi: {$e->getMessage()}"
            );
        }

        $rawBody = trim($response->body());

        if (! $response->successful()) {
            throw new RuntimeException(
                "HTTP {$response->status()} pada {$endpoint} ({$url})\n" .
                "Detail Respons Server:\n" . mb_substr($rawBody, 0, 800)
            );
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException(
                "Respons {$endpoint} bukan JSON valid (HTTP {$response->status()}):\n" .
                mb_substr($rawBody, 0, 800)
            );
        }

        if (isset($json['success']) && $json['success'] === false) {
            $msg = $json['message'] ?? json_encode($json, JSON_UNESCAPED_UNICODE);
            $code = $json['http_code'] ?? $response->status();
            throw new RuntimeException(
                "Dapodik menolak permintaan {$endpoint} (HTTP {$code}): {$msg}"
            );
        }

        if (isset($json['rows']) && is_array($json['rows'])) {
            return $json['rows'];
        }

        return $json;
    }

    public function testConnection(): array
    {
        $url = "{$this->baseUrl}/WebService/getSekolah";

        try {
            $response = $this->client()->get($url, [
                'npsn' => $this->npsn,
            ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException(
                "Tidak dapat terhubung ke {$url}\n" .
                "Detail Koneksi: {$e->getMessage()}"
            );
        }

        $rawBody = trim($response->body());

        if (! $response->successful()) {
            throw new RuntimeException(
                "HTTP {$response->status()} dari {$url}\n" .
                "Detail Balasan Server:\n" . mb_substr($rawBody, 0, 800)
            );
        }

        $json = $response->json();

        if (is_array($json) && isset($json['success']) && $json['success'] === false) {
            $msg = $json['message'] ?? json_encode($json, JSON_UNESCAPED_UNICODE);
            throw new RuntimeException("Dapodik menolak koneksi: {$msg}");
        }

        $rows = is_array($json) && isset($json['rows']) ? $json['rows'] : $json;
        $sekolah = (is_array($rows) && isset($rows[0]) && is_array($rows[0]))
            ? $rows[0]
            : (is_array($rows) ? $rows : []);

        if (empty($sekolah) || ! isset($sekolah['nama'])) {
            throw new RuntimeException(
                "HTTP {$response->status()}, tetapi data sekolah kosong untuk NPSN '{$this->npsn}'.\n" .
                "Balasan Mentah Server:\n" . mb_substr($rawBody, 0, 800)
            );
        }

        $this->saveSchoolProfile($sekolah);

        return $sekolah;
    }

    public function saveSchoolProfile(array $sekolah): void
    {
        Setting::setGroup('school_profile', [
            'name'        => $sekolah['nama'] ?? null,
            'npsn'        => $sekolah['npsn'] ?? $this->npsn,
            'address'     => $sekolah['alamat_jalan'] ?? null,
            'district'    => $sekolah['kecamatan'] ?? null,
            'city'        => $sekolah['kabupaten_kota'] ?? null,
            'province'    => $sekolah['provinsi'] ?? null,
            'postal_code' => $sekolah['kode_pos'] ?? null,
            'phone'       => $sekolah['nomor_telepon'] ?? null,
            'email'       => $sekolah['email'] ?? null,
            'website'     => $sekolah['website'] ?? null,
            'latitude'    => $sekolah['lintang'] ?? null,
            'longitude'   => $sekolah['bujur'] ?? null,
        ], 'school');
    }

    /**
     * Sinkronisasi penuh via tarik langsung (Pull).
     */
    public function syncAll(): array
    {
        set_time_limit(0);

        $activeYear = AcademicYear::where('is_active', true)->first();
        if (! $activeYear) {
            throw new RuntimeException('Belum ada Tahun Pelajaran aktif. Aktifkan terlebih dahulu di menu Tahun Pelajaran.');
        }

        return [
            'teachers'   => $this->syncTeachers(),
            'classrooms' => $this->syncClassroomsAndSubjects($activeYear),
            'students'   => $this->syncStudents(),
        ];
    }

    /**
     * Sinkronisasi via kiriman JSON dari PC Server Dapodik (Push).
     */
    public function importFromPayload(array $payload): array
    {
        set_time_limit(0);

        $activeYear = AcademicYear::where('is_active', true)->first();
        if (! $activeYear) {
            throw new RuntimeException('Belum ada Tahun Pelajaran aktif di SIMS SMK.');
        }

        if (! empty($payload['sekolah'])) {
            $sekolah = isset($payload['sekolah'][0]) ? $payload['sekolah'][0] : $payload['sekolah'];
            if (is_array($sekolah) && isset($sekolah['nama'])) {
                $this->saveSchoolProfile($sekolah);
            }
        }

        $summary = ['teachers' => 0, 'classrooms' => 0, 'subjects' => 0, 'students' => 0];

        $gtkRows = $payload['gtk'] ?? $payload['ptk'] ?? [];
        if (! empty($gtkRows) && is_array($gtkRows)) {
            $summary['teachers'] = $this->processTeachers($gtkRows);
        }

        if (! empty($payload['rombel']) && is_array($payload['rombel'])) {
            $res = $this->processClassroomsAndSubjects($payload['rombel'], $activeYear);
            $summary['classrooms'] = $res['classrooms'];
            $summary['subjects']   = $res['subjects'];
        }

        if (! empty($payload['siswa']) && is_array($payload['siswa'])) {
            $summary['students'] = $this->processStudents($payload['siswa']);
        }

        return $summary;
    }

    public function syncTeachers(): int
    {
        set_time_limit(0);
        return $this->processTeachers($this->fetchEndpoint('getGtk'));
    }

    public function processTeachers(array $rows): int
    {
        $hasDapodikId = Schema::hasColumn('teachers', 'dapodik_id');
        $count = 0;

        DB::transaction(function () use ($rows, $hasDapodikId, &$count) {
            foreach ($rows as $index => $row) {
                $name = trim((string) ($row['nama'] ?? ''));
                if ($name === '') {
                    continue;
                }

                try {
                    $nuptk = trim((string) ($row['nuptk'] ?? '')) ?: null;
                    $nip   = trim((string) ($row['nip'] ?? '')) ?: null;
                    $nik   = trim((string) ($row['nik'] ?? '')) ?: null;
                    $ptkId = $row['ptk_id'] ?? null;

                    $rawEmail = trim((string) ($row['email'] ?? ''));
                    $fallbackKey = $nuptk ?? $nip ?? $nik ?? Str::slug($name);
                    $email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL)
                        ? strtolower($rawEmail)
                        : "{$fallbackKey}@guru.smk.sch.id";

                    $user = User::firstOrCreate(
                        ['email' => $email],
                        [
                            'name'      => $name,
                            'password'  => Hash::make($nuptk ?? $nip ?? 'guru12345'),
                            'is_active' => true,
                        ]
                    );

                    if (! $user->hasRole('guru')) {
                        $user->assignRole('guru');
                    }

                    $matchKey = $nuptk ? ['nuptk' => $nuptk] : ($nip ? ['nip' => $nip] : ['user_id' => $user->id]);

                    $teacherData = [
                        'user_id'   => $user->id,
                        'full_name' => $name,
                        'nip'       => $nip,
                        'nuptk'     => $nuptk,
                        'nik'       => $nik,
                        'gender'    => ($row['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L',
                        'phone'     => $row['no_hp'] ?? $row['no_telepon'] ?? null,
                        'position'  => $row['jenis_ptk_id_str'] ?? 'Guru Mapel',
                    ];

                    if ($hasDapodikId) {
                        $teacherData['dapodik_id'] = $ptkId;
                    }

                    Teacher::updateOrCreate($matchKey, $teacherData);
                    $count++;
                } catch (Throwable $e) {
                    throw new RuntimeException(
                        "Gagal menyimpan data GTK baris ke-" . ($index + 1) . " ({$name}): {$e->getMessage()}"
                    );
                }
            }
        });

        return $count;
    }

    public function syncClassroomsAndSubjects(AcademicYear $activeYear): array
    {
        set_time_limit(0);
        return $this->processClassroomsAndSubjects($this->fetchEndpoint('getRombonganBelajar'), $activeYear);
    }

    public function processClassroomsAndSubjects(array $rows, AcademicYear $activeYear): array
    {
        $hasDapodikId = Schema::hasColumn('teachers', 'dapodik_id');
        $classCount = 0;
        $subjectCount = 0;
        $defaultMajor = Major::first();

        DB::transaction(function () use ($rows, $activeYear, $defaultMajor, $hasDapodikId, &$classCount, &$subjectCount) {
            foreach ($rows as $index => $row) {
                $className = trim((string) ($row['nama'] ?? ''));
                if ($className === '') {
                    continue;
                }

                try {
                    $jurusanName = trim((string) ($row['jurusan_id_str'] ?? ''));
                    $major = $jurusanName !== ''
                        ? Major::where('name', 'ilike', "%{$jurusanName}%")->first() ?? $defaultMajor
                        : $defaultMajor;

                    $wali = null;
                    if ($hasDapodikId && ! empty($row['ptk_id'])) {
                        $wali = Teacher::where('dapodik_id', $row['ptk_id'])->first();
                    }
                    if (! $wali && ! empty($row['ptk_id_str'])) {
                        $wali = Teacher::where('full_name', $row['ptk_id_str'])->first();
                    }

                    $classroom = Classroom::updateOrCreate(
                        [
                            'academic_year_id' => $activeYear->id,
                            'name'             => $className,
                        ],
                        [
                            'major_id'            => $major?->id,
                            'grade_level'         => (int) preg_replace('/\D/', '', (string) ($row['tingkat_pendidikan_id'] ?? '10')) ?: 10,
                            'homeroom_teacher_id' => $wali?->id,
                        ]
                    );
                    $classCount++;

                    $pembelajaranList = $row['pembelajaran'] ?? [];
                    if (is_array($pembelajaranList)) {
                        foreach ($pembelajaranList as $mapelRow) {
                            $mapelName = trim((string) ($mapelRow['mata_pelajaran_id_str'] ?? $mapelRow['nama_mata_pelajaran'] ?? ''));
                            if ($mapelName === '') {
                                continue;
                            }

                            $mapelCode = trim((string) ($mapelRow['mata_pelajaran_id'] ?? ''))
                                ?: strtoupper(Str::slug($mapelName, '_'));

                            $subject = Subject::firstOrCreate(
                                ['name' => $mapelName],
                                [
                                    'code'     => Str::limit($mapelCode, 20, ''),
                                    'major_id' => $major?->id,
                                ]
                            );
                            $subjectCount++;

                            $pengampu = null;
                            if ($hasDapodikId && ! empty($mapelRow['ptk_id'])) {
                                $pengampu = Teacher::where('dapodik_id', $mapelRow['ptk_id'])->first();
                            }
                            if (! $pengampu && ! empty($mapelRow['ptk_id_str'])) {
                                $pengampu = Teacher::where('full_name', $mapelRow['ptk_id_str'])->first();
                            }

                            if ($pengampu) {
                                Schedule::firstOrCreate(
                                    [
                                        'academic_year_id' => $activeYear->id,
                                        'classroom_id'     => $classroom->id,
                                        'subject_id'       => $subject->id,
                                        'teacher_id'       => $pengampu->id,
                                    ],
                                    [
                                        'day_of_week' => 1,
                                        'start_time'  => '07:30',
                                        'end_time'    => '09:00',
                                    ]
                                );
                            }
                        }
                    }
                } catch (Throwable $e) {
                    throw new RuntimeException(
                        "Gagal menyimpan Rombel baris ke-" . ($index + 1) . " ({$className}): {$e->getMessage()}"
                    );
                }
            }
        });

        return [
            'classrooms' => $classCount,
            'subjects'   => $subjectCount,
        ];
    }

    public function syncStudents(): int
    {
        set_time_limit(0);
        return $this->processStudents($this->fetchEndpoint('getPesertaDidik'));
    }

    public function processStudents(array $rows): int
    {
        $activeYear = AcademicYear::where('is_active', true)->first();
        $defaultMajor = Major::first();
        $count = 0;

        DB::transaction(function () use ($rows, $activeYear, $defaultMajor, &$count) {
            foreach ($rows as $index => $row) {
                $name = trim((string) ($row['nama'] ?? ''));
                $nisn = trim((string) ($row['nisn'] ?? ''));
                if ($name === '' || $nisn === '') {
                    continue;
                }

                try {
                    $nis   = trim((string) ($row['nipd'] ?? $nisn));
                    $email = "{$nisn}@siswa.smk.sch.id";

                    $user = User::firstOrCreate(
                        ['email' => $email],
                        [
                            'name'      => $name,
                            'password'  => Hash::make($nisn),
                            'is_active' => true,
                        ]
                    );

                    if (! $user->hasRole('siswa')) {
                        $user->assignRole('siswa');
                    }

                    $rombelName = trim((string) ($row['nama_rombel'] ?? ''));
                    $classroom = null;

                    if ($rombelName !== '' && $activeYear) {
                        $classroom = Classroom::firstOrCreate(
                            [
                                'academic_year_id' => $activeYear->id,
                                'name'             => $rombelName,
                            ],
                            [
                                'major_id'    => $defaultMajor?->id,
                                'grade_level' => $this->detectGradeLevel($rombelName),
                            ]
                        );
                    }

                    Student::updateOrCreate(
                        ['nisn' => $nisn],
                        [
                            'user_id'      => $user->id,
                            'classroom_id' => $classroom?->id,
                            'major_id'     => $classroom?->major_id,
                            'nis'          => $nis,
                            'nik'          => trim((string) ($row['nik'] ?? '')) ?: null,
                            'full_name'    => $name,
                            'gender'       => ($row['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L',
                            'birth_place'  => $row['tempat_lahir'] ?? null,
                            'birth_date'   => $row['tanggal_lahir'] ?? null,
                            'address'      => $row['alamat_jalan'] ?? null,
                            'phone'        => $row['nomor_telepon_seluler'] ?? null,
                            'father_name'  => $row['nama_ayah'] ?? null,
                            'mother_name'  => $row['nama_ibu'] ?? null,
                            'parent_phone' => $row['nomor_telepon_seluler'] ?? null,
                        ]
                    );

                    $count++;
                } catch (Throwable $e) {
                    throw new RuntimeException(
                        "Gagal menyimpan Siswa baris ke-" . ($index + 1) . " ({$name} / NISN: {$nisn}): {$e->getMessage()}"
                    );
                }
            }
        });

        return $count;
    }

    protected function detectGradeLevel(string $rombelName): int
    {
        $upper = strtoupper(trim($rombelName));

        if (str_starts_with($upper, 'XII') || str_starts_with($upper, '12')) {
            return 12;
        }
        if (str_starts_with($upper, 'XI') || str_starts_with($upper, '11')) {
            return 11;
        }

        return 10;
    }
}