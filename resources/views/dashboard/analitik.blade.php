@extends('layouts.app')

@section('title', 'Dashboard Analitik Prestasi - RuangLombaJTI')

@section('content')

    <!-- Dashboard Hero Header -->
    <div class="relative overflow-hidden rounded-[18px] bg-[linear-gradient(135deg,#0F2744_0%,#1E3A8A_60%,#2563EB_100%)] p-5 sm:p-6 lg:p-9 text-white mb-6 md:mb-[30px] shadow-[0_10px_30px_-10px_rgba(15,39,68,0.4)]">
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-[60px] w-80 h-80 rounded-full bg-[radial-gradient(circle,rgba(255,255,255,0.12)_0%,rgba(255,255,255,0)_70%)]"></div>
        <div class="relative z-10 flex justify-between items-start flex-wrap gap-5">
            <div>
                <div class="inline-flex items-center gap-1.5 bg-white/15 backdrop-blur-[8px] px-3.5 py-1.5 rounded-full text-[0.8rem] font-semibold mb-3.5 border border-solid border-white/20">
                    <i class="bi bi-bar-chart-fill"></i> Sistem Informasi Manajemen Prestasi JTI
                </div>
                <h1 class="text-[1.45rem] md:text-[1.9rem] font-extrabold tracking-[-0.5px] leading-[1.25] mb-2 text-white">
                    Dashboard Analitik &amp; Rekapitulasi Lomba
                </h1>
                <p class="text-[0.86rem] md:text-[0.95rem] text-white/90 max-w-[650px] leading-[1.6]">
                    Pemantauan terpusat keikutsertaan kompetisi, progres pembimbingan babak, serta rekapitulasi capaian prestasi mahasiswa Jurusan Teknologi Informasi Polinema.
                </p>
            </div>
            @php
                $currentUser = auth()->user();
                $sessionUser = session('auth_user');
                $userName = $currentUser->name ?? ($sessionUser['nama'] ?? null);
                $userRoleVal = $currentUser ? ($currentUser->role instanceof \App\Enums\UserRole ? $currentUser->role->value : (string) $currentUser->role) : ($sessionUser['role'] ?? null);
                $userRoleLabel = $currentUser ? ($currentUser->role instanceof \App\Enums\UserRole ? $currentUser->role->label() : ucfirst($userRoleVal ?? '')) : ucfirst($sessionUser['role'] ?? '');
                $userId = $currentUser->nim_nip ?? ($sessionUser['id'] ?? null);
                if ($userRoleVal === 'mahasiswa' && \App\Models\Tim::ketuaDisetujui($userId)) {
                    $userRoleLabel = 'Ketua Tim';
                }
                $roleBadgeClasses = match ($userRoleVal) {
                    'admin' => 'bg-[#FEE2E2] text-[#991B1B]',
                    'dosen' => 'bg-[#FEF3C7] text-[#92400E]',
                    default => 'bg-[#DBEAFE] text-[#1E40AF]',
                };
            @endphp
            @if($userName)
                <div class="bg-white/15 backdrop-blur-[8px] px-4 py-3 md:px-5 md:py-3.5 rounded-[12px] border border-solid border-white/25 text-left lg:text-right w-full lg:w-auto">
                    <div class="text-[0.8rem] text-white/85">Selamat datang kembali,</div>
                    <div class="text-[1.1rem] font-extrabold text-white">{{ $userName }}</div>
                    <div class="mt-1.5 flex gap-2 justify-start lg:justify-end">
                        <span class="inline-flex items-center gap-1 rounded-full font-bold leading-none text-[0.72rem] px-2.5 py-[3px] {{ $roleBadgeClasses }}">
                            {{ $userRoleLabel }} {{ $userId ? '('.$userId.')' : '' }}
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Global Filter Bar -->
    @php
        $isFilterActive = ($tahunFilter ?? 'semua') !== 'semua' || ($prodiFilter ?? 'semua') !== 'semua' || ($tingkatFilter ?? 'semua') !== 'semua';
        $resolveTingkatBadgeClasses = static function (?string $tingkat): string {
            $lower = strtolower(trim((string) $tingkat));

            return match (true) {
                str_contains($lower, 'internasional') => 'bg-[#EDE9FE] text-[#5B21B6] border border-solid border-[#DDD6FE]',
                str_contains($lower, 'nasional') => 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]',
                str_contains($lower, 'regional') => 'bg-[#CCFBF1] text-[#0F766E] border border-solid border-[#99F6E4]',
                default => 'bg-[#F1F5F9] text-[#475569] border border-solid border-[#E2E8F0]',
            };
        };
    @endphp
    <section aria-label="Filter Global Dashboard" class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] px-5 py-4 shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] mb-6">
        <form id="globalFilterForm" method="GET" action="{{ url()->current() }}" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 flex-1">
                <div>
                    <label for="filterTahun" class="block text-[0.76rem] font-semibold text-[#64748B] mb-1">
                        <i class="bi bi-calendar3 text-[#1E40AF] mr-1"></i> Tahun Lomba / Capaian
                    </label>
                    <select id="filterTahun" name="tahun" class="w-full px-3 py-2 text-[0.85rem] font-medium text-[#0F172A] bg-white border border-solid border-[#E2E8F0] rounded-[8px] transition-all duration-200 hover:border-[#94A3B8] focus:outline-none focus:border-[#3B82F6] focus:shadow-[0_0_0_3px_rgba(59,130,246,0.15)]">
                        <option value="semua" @selected(($tahunFilter ?? 'semua') === 'semua')>Semua Tahun</option>
                        @foreach($tahunOptions as $tahunOpt)
                            <option value="{{ $tahunOpt }}" @selected((string) ($tahunFilter ?? 'semua') === (string) $tahunOpt)>{{ $tahunOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filterProdi" class="block text-[0.76rem] font-semibold text-[#64748B] mb-1">
                        <i class="bi bi-mortarboard-fill text-[#0D9488] mr-1"></i> Program Studi
                    </label>
                    <select id="filterProdi" name="prodi" class="w-full px-3 py-2 text-[0.85rem] font-medium text-[#0F172A] bg-white border border-solid border-[#E2E8F0] rounded-[8px] transition-all duration-200 hover:border-[#94A3B8] focus:outline-none focus:border-[#3B82F6] focus:shadow-[0_0_0_3px_rgba(59,130,246,0.15)]">
                        <option value="semua" @selected(($prodiFilter ?? 'semua') === 'semua')>Semua Program Studi</option>
                        @foreach($prodiOptions as $prodiOpt)
                            <option value="{{ $prodiOpt }}" @selected(($prodiFilter ?? 'semua') === $prodiOpt)>{{ $prodiOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filterTingkat" class="block text-[0.76rem] font-semibold text-[#64748B] mb-1">
                        <i class="bi bi-globe2 text-[#D97706] mr-1"></i> Tingkat Kompetisi
                    </label>
                    <select id="filterTingkat" name="tingkat" class="w-full px-3 py-2 text-[0.85rem] font-medium text-[#0F172A] bg-white border border-solid border-[#E2E8F0] rounded-[8px] transition-all duration-200 hover:border-[#94A3B8] focus:outline-none focus:border-[#3B82F6] focus:shadow-[0_0_0_3px_rgba(59,130,246,0.15)]">
                        <option value="semua" @selected(($tingkatFilter ?? 'semua') === 'semua')>Semua Tingkat</option>
                        @foreach($tingkatOptions as $tingkatOpt)
                            <option value="{{ $tingkatOpt }}" @selected(strtolower((string) ($tingkatFilter ?? 'semua')) === strtolower((string) $tingkatOpt))>{{ $tingkatOpt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="submit" id="btnApplyGlobalFilter" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-[8px] border border-solid border-transparent bg-[#1E40AF] text-white text-[0.85rem] font-semibold cursor-pointer shadow-[0_2px_6px_rgba(30,64,175,0.25)] transition-all duration-200 hover:bg-[#1D4ED8] hover:-translate-y-px focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
                    <i class="bi bi-funnel-fill"></i> Terapkan
                </button>
                <a href="{{ url()->current() }}"
                   id="btnResetGlobalFilter"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-[8px] border border-solid {{ $isFilterActive ? 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B] hover:bg-[#FEE2E2]' : 'border-[#E2E8F0] bg-[#F1F5F9] text-[#0F172A] hover:bg-[#E2E8F0]' }} text-[0.85rem] font-semibold no-underline transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset Filter
                </a>
            </div>
        </form>

        <div id="activeFilterBadgesWrap" class="{{ $isFilterActive ? 'flex' : 'hidden' }} mt-3 pt-3 border-0 border-t border-solid border-slate-100 flex-wrap items-center gap-2 text-[0.75rem] text-[#64748B]">
            <span class="font-semibold text-[#0F2744]">Filter aktif:</span>
            <span id="activeFilterBadgesList" class="inline-flex flex-wrap items-center gap-2">
                @if(($tahunFilter ?? 'semua') !== 'semua')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE] font-bold leading-none">Tahun: {{ $tahunFilter }}</span>
                @endif
                @if(($prodiFilter ?? 'semua') !== 'semua')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#CCFBF1] text-[#0F766E] border border-solid border-[#99F6E4] font-bold leading-none">Prodi: {{ $prodiFilter }}</span>
                @endif
                @if(($tingkatFilter ?? 'semua') !== 'semua')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none {{ $resolveTingkatBadgeClasses($tingkatFilter) }}">Tingkat: {{ $tingkatFilter }}</span>
                @endif
            </span>
        </div>
    </section>

    <!-- 1. KPI Cards Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
        <!-- KPI 1: Prestasi Juara -->
        <div class="relative bg-white rounded-[12px] border border-solid border-[#E2E8F0] px-4 py-4 md:px-5 md:py-[18px] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)] hover:border-[#BFDBFE]">
            <button type="button" aria-label="Info Prestasi Juara" aria-describedby="tooltip-kpi-prestasi" class="group absolute top-3 right-3 w-6 h-6 rounded-full border-0 bg-transparent text-[#94A3B8] hover:text-[#1E40AF] hover:bg-[#EFF6FF] flex items-center justify-center cursor-help transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                <i class="bi bi-info-circle text-[0.85rem]"></i>
                <span id="tooltip-kpi-prestasi" role="tooltip" class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 group-focus-visible:opacity-100 group-focus-visible:scale-100 transition-all duration-200 absolute right-0 bottom-full mb-2 w-56 rounded-[8px] bg-[#0F2744] text-white text-[0.72rem] font-medium leading-snug px-3 py-2 text-left shadow-lg z-30">
                    Total capaian juara per mahasiswa dari laporan Final yang telah disetujui dosen pembimbing.
                </span>
            </button>
            <div>
                <div class="w-10 h-10 rounded-[10px] flex items-center justify-center text-[1.2rem] mb-3 bg-[#FEF3C7] text-[#D97706] border border-solid border-[#FDE68A]">
                    <i class="bi bi-trophy-fill"></i>
                </div>
                <div class="kpi-value-wrap text-[1.5rem] md:text-[1.65rem] font-extrabold text-[#0F2744] leading-[1.1]">
                    <span id="kpiTotalPrestasi" class="kpi-countup" data-countup="{{ $totalPrestasi }}">{{ $totalPrestasi }}</span>
                </div>
                <div class="kpi-skeleton hidden animate-pulse h-7 w-14 rounded-md bg-[#E2E8F0] my-0.5" aria-hidden="true"></div>
                <div class="text-[0.82rem] font-semibold text-[#64748B] mt-1">Prestasi Juara</div>
            </div>
            <div class="text-[0.72rem] text-[#64748B] mt-2.5 pt-2 border-0 border-t border-dashed border-[#E2E8F0] flex items-center justify-between gap-1.5 flex-wrap">
                <span>Capaian Final</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold leading-none text-[0.68rem] bg-[#FEF3C7] text-[#92400E]">
                    <i class="bi bi-award-fill"></i> Juara 1–3
                </span>
            </div>
        </div>

        <!-- KPI 2: Total Tim Terdaftar -->
        <div class="relative bg-white rounded-[12px] border border-solid border-[#E2E8F0] px-4 py-4 md:px-5 md:py-[18px] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)] hover:border-[#BFDBFE]">
            <button type="button" aria-label="Info Tim Kompetisi" aria-describedby="tooltip-kpi-tim" class="group absolute top-3 right-3 w-6 h-6 rounded-full border-0 bg-transparent text-[#94A3B8] hover:text-[#1E40AF] hover:bg-[#EFF6FF] flex items-center justify-center cursor-help transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                <i class="bi bi-info-circle text-[0.85rem]"></i>
                <span id="tooltip-kpi-tim" role="tooltip" class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 group-focus-visible:opacity-100 group-focus-visible:scale-100 transition-all duration-200 absolute right-0 bottom-full mb-2 w-56 rounded-[8px] bg-[#0F2744] text-white text-[0.72rem] font-medium leading-snug px-3 py-2 text-left shadow-lg z-30">
                    Jumlah tim mahasiswa yang telah diverifikasi dan disetujui admin untuk mengikuti kompetisi.
                </span>
            </button>
            <div>
                <div class="w-10 h-10 rounded-[10px] flex items-center justify-center text-[1.2rem] mb-3 bg-[#EFF6FF] text-[#2563EB] border border-solid border-[#DBEAFE]">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="kpi-value-wrap text-[1.5rem] md:text-[1.65rem] font-extrabold text-[#0F2744] leading-[1.1]">
                    <span id="kpiTotalTim" class="kpi-countup" data-countup="{{ $totalTim }}">{{ $totalTim }}</span>
                </div>
                <div class="kpi-skeleton hidden animate-pulse h-7 w-14 rounded-md bg-[#E2E8F0] my-0.5" aria-hidden="true"></div>
                <div class="text-[0.82rem] font-semibold text-[#64748B] mt-1">Tim Kompetisi</div>
            </div>
            <div class="text-[0.72rem] text-[#64748B] mt-2.5 pt-2 border-0 border-t border-dashed border-[#E2E8F0] flex items-center justify-between gap-1.5 flex-wrap">
                <span>Status Tim</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold leading-none text-[0.68rem] bg-[#D1FAE5] text-[#065F46]">
                    <i class="bi bi-check-circle-fill"></i> Disetujui
                </span>
            </div>
        </div>

        <!-- KPI 3: Lomba Aktif -->
        <div class="relative bg-white rounded-[12px] border border-solid border-[#E2E8F0] px-4 py-4 md:px-5 md:py-[18px] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)] hover:border-[#BFDBFE]">
            <button type="button" aria-label="Info Lomba Terbuka" aria-describedby="tooltip-kpi-lomba" class="group absolute top-3 right-3 w-6 h-6 rounded-full border-0 bg-transparent text-[#94A3B8] hover:text-[#1E40AF] hover:bg-[#EFF6FF] flex items-center justify-center cursor-help transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                <i class="bi bi-info-circle text-[0.85rem]"></i>
                <span id="tooltip-kpi-lomba" role="tooltip" class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 group-focus-visible:opacity-100 group-focus-visible:scale-100 transition-all duration-200 absolute right-0 bottom-full mb-2 w-56 rounded-[8px] bg-[#0F2744] text-white text-[0.72rem] font-medium leading-snug px-3 py-2 text-left shadow-lg z-30">
                    Perbandingan jumlah lomba terverifikasi yang tenggatnya masih terbuka terhadap total lomba terverifikasi.
                </span>
            </button>
            <div>
                <div class="w-10 h-10 rounded-[10px] flex items-center justify-center text-[1.2rem] mb-3 bg-[#F0FDFA] text-[#0D9488] border border-solid border-[#CCFBF1]">
                    <i class="bi bi-calendar-check-fill"></i>
                </div>
                <div class="kpi-value-wrap text-[1.5rem] md:text-[1.65rem] font-extrabold text-[#0F2744] leading-[1.1]">
                    <span id="kpiLombaAktif" class="kpi-countup" data-countup="{{ $lombaAktif }}">{{ $lombaAktif }}</span>
                    <span class="text-[0.95rem] text-[#64748B] font-semibold">/ <span id="kpiTotalLomba" class="kpi-countup" data-countup="{{ $totalLomba }}">{{ $totalLomba }}</span></span>
                </div>
                <div class="kpi-skeleton hidden animate-pulse h-7 w-20 rounded-md bg-[#E2E8F0] my-0.5" aria-hidden="true"></div>
                <div class="text-[0.82rem] font-semibold text-[#64748B] mt-1">Lomba Terbuka</div>
            </div>
            <div class="text-[0.72rem] text-[#64748B] mt-2.5 pt-2 border-0 border-t border-dashed border-[#E2E8F0] flex items-center justify-between gap-1.5 flex-wrap">
                <span>Katalog Lomba</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold leading-none text-[0.68rem] bg-[#DBEAFE] text-[#1E40AF]">
                    <i class="bi bi-patch-check-fill"></i> Terverifikasi
                </span>
            </div>
        </div>

        <!-- KPI 4: Mahasiswa Aktif -->
        <div class="relative bg-white rounded-[12px] border border-solid border-[#E2E8F0] px-4 py-4 md:px-5 md:py-[18px] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)] hover:border-[#BFDBFE]">
            <button type="button" aria-label="Info Mahasiswa Aktif" aria-describedby="tooltip-kpi-mhs" class="group absolute top-3 right-3 w-6 h-6 rounded-full border-0 bg-transparent text-[#94A3B8] hover:text-[#1E40AF] hover:bg-[#EFF6FF] flex items-center justify-center cursor-help transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                <i class="bi bi-info-circle text-[0.85rem]"></i>
                <span id="tooltip-kpi-mhs" role="tooltip" class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 group-focus-visible:opacity-100 group-focus-visible:scale-100 transition-all duration-200 absolute right-0 bottom-full mb-2 w-56 rounded-[8px] bg-[#0F2744] text-white text-[0.72rem] font-medium leading-snug px-3 py-2 text-left shadow-lg z-30">
                    Jumlah mahasiswa unik JTI yang terdaftar aktif dalam anggota tim lomba yang diterima.
                </span>
            </button>
            <div>
                <div class="w-10 h-10 rounded-[10px] flex items-center justify-center text-[1.2rem] mb-3 bg-[#ECFDF5] text-[#059669] border border-solid border-[#A7F3D0]">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div class="kpi-value-wrap text-[1.5rem] md:text-[1.65rem] font-extrabold text-[#0F2744] leading-[1.1]">
                    <span id="kpiTotalMahasiswa" class="kpi-countup" data-countup="{{ $totalMahasiswaAktif }}">{{ $totalMahasiswaAktif }}</span>
                </div>
                <div class="kpi-skeleton hidden animate-pulse h-7 w-14 rounded-md bg-[#E2E8F0] my-0.5" aria-hidden="true"></div>
                <div class="text-[0.82rem] font-semibold text-[#64748B] mt-1">Mahasiswa Aktif</div>
            </div>
            <div class="text-[0.72rem] text-[#64748B] mt-2.5 pt-2 border-0 border-t border-dashed border-[#E2E8F0] flex items-center justify-between gap-1.5 flex-wrap">
                <span>Partisipan</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold leading-none text-[0.68rem] bg-[#D1FAE5] text-[#065F46]">
                    <i class="bi bi-person-fill"></i> JTI Polinema
                </span>
            </div>
        </div>

        <!-- KPI 5: Dosen Pembimbing Aktif -->
        <div class="relative col-span-2 sm:col-span-1 bg-white rounded-[12px] border border-solid border-[#E2E8F0] px-4 py-4 md:px-5 md:py-[18px] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)] hover:border-[#BFDBFE]">
            <button type="button" aria-label="Info Dosen Pembimbing" aria-describedby="tooltip-kpi-dosen" class="group absolute top-3 right-3 w-6 h-6 rounded-full border-0 bg-transparent text-[#94A3B8] hover:text-[#1E40AF] hover:bg-[#EFF6FF] flex items-center justify-center cursor-help transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                <i class="bi bi-info-circle text-[0.85rem]"></i>
                <span id="tooltip-kpi-dosen" role="tooltip" class="pointer-events-none opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-100 group-focus-visible:opacity-100 group-focus-visible:scale-100 transition-all duration-200 absolute right-0 bottom-full mb-2 w-56 rounded-[8px] bg-[#0F2744] text-white text-[0.72rem] font-medium leading-snug px-3 py-2 text-left shadow-lg z-30">
                    Jumlah dosen pembimbing unik yang sedang membimbing tim lomba dengan pengajuan disetujui.
                </span>
            </button>
            <div>
                <div class="w-10 h-10 rounded-[10px] flex items-center justify-center text-[1.2rem] mb-3 bg-[#EDE9FE] text-[#6D28D9] border border-solid border-[#DDD6FE]">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
                <div class="kpi-value-wrap text-[1.5rem] md:text-[1.65rem] font-extrabold text-[#0F2744] leading-[1.1]">
                    <span id="kpiTotalDosen" class="kpi-countup" data-countup="{{ $totalDosenAktif }}">{{ $totalDosenAktif }}</span>
                </div>
                <div class="kpi-skeleton hidden animate-pulse h-7 w-14 rounded-md bg-[#E2E8F0] my-0.5" aria-hidden="true"></div>
                <div class="text-[0.82rem] font-semibold text-[#64748B] mt-1">Dosen Pembimbing</div>
            </div>
            <div class="text-[0.72rem] text-[#64748B] mt-2.5 pt-2 border-0 border-t border-dashed border-[#E2E8F0] flex items-center justify-between gap-1.5 flex-wrap">
                <span>Pendamping</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-bold leading-none text-[0.68rem] bg-[#EDE9FE] text-[#5B21B6]">
                    <i class="bi bi-journal-check"></i> Aktif
                </span>
            </div>
        </div>
    </div>

    <!-- 2. Charts Section (SIM Analytics Visualization) -->
    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-5 lg:gap-6 mb-6">
        <!-- Chart 1: Perbandingan Program Studi -->
        <div class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden transition-all duration-200">
            <div class="px-5 py-4 md:px-6 md:py-[18px] bg-[linear-gradient(90deg,#F8FAFC_0%,#EFF6FF_100%)] border-0 border-b border-solid border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <div class="flex items-center flex-wrap gap-2 text-[1.05rem] md:text-[1.1rem] font-bold text-[#0F2744]">
                        <span class="inline-flex items-center gap-[5px] px-2 py-[3px] rounded-[6px] text-[0.7rem] font-extrabold uppercase tracking-[0.5px] bg-[#DBEAFE] text-[#1E40AF]">PRODI</span>
                        <span class="inline-flex items-center gap-1.5"><i class="bi bi-bar-chart-line-fill text-[#1E40AF]"></i> Partisipasi &amp; Prestasi per Program Studi</span>
                    </div>
                    <div class="text-[0.78rem] text-[#64748B] mt-0.5">Perbandingan jumlah mahasiswa berkompetisi dan mahasiswa berprestasi antara D-IV SIB vs D-IV TI</div>
                </div>
                <span class="inline-flex items-center gap-1.5 bg-[#EFF6FF] border border-solid border-[#BFDBFE] rounded-full px-3 py-1 text-[0.74rem] font-bold leading-none text-[#1E40AF]">SIM JTI</span>
            </div>
            <div class="p-5 md:p-6">
                @php
                    $hasProdiData = ((int) ($prestasiPerProdi['D-IV Sistem Informasi Bisnis'] ?? 0) + (int) ($prestasiPerProdi['D-IV Teknik Informatika'] ?? 0) + (int) ($prodiStats->firstWhere('prodi', 'D-IV Sistem Informasi Bisnis')->total_mahasiswa ?? 0) + (int) ($prodiStats->firstWhere('prodi', 'D-IV Teknik Informatika')->total_mahasiswa ?? 0)) > 0;
                @endphp
                <div class="relative h-[290px]">
                    <canvas id="chartProdi" class="{{ $hasProdiData ? '' : 'hidden' }}"></canvas>
                    <div id="emptyProdi" class="{{ $hasProdiData ? 'hidden' : 'flex' }} h-full flex-col items-center justify-center text-center text-[#64748B] px-5">
                        <div class="w-14 h-14 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem] mb-3">
                            <i class="bi bi-bar-chart"></i>
                        </div>
                        <p class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini</p>
                        <p class="text-[0.82rem] text-[#64748B] mt-1 max-w-[340px]">Ubah atau reset filter di atas untuk melihat grafik program studi.</p>
                    </div>
                    <div class="chart-skeleton hidden animate-pulse absolute inset-0 bg-white/95 flex items-end justify-around gap-6 p-6 z-10" aria-hidden="true">
                        <div class="w-14 h-3/5 bg-[#E2E8F0] rounded-t-md"></div>
                        <div class="w-14 h-2/5 bg-[#E2E8F0] rounded-t-md"></div>
                        <div class="w-14 h-4/5 bg-[#E2E8F0] rounded-t-md"></div>
                        <div class="w-14 h-1/2 bg-[#E2E8F0] rounded-t-md"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart 2: Distribusi Tingkat Lomba -->
        <div class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden transition-all duration-200">
            <div class="px-5 py-4 md:px-6 md:py-[18px] bg-[linear-gradient(90deg,#F8FAFC_0%,#EFF6FF_100%)] border-0 border-b border-solid border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <div class="flex items-center flex-wrap gap-2 text-[1.05rem] md:text-[1.1rem] font-bold text-[#0F2744]">
                        <span class="inline-flex items-center gap-[5px] px-2 py-[3px] rounded-[6px] text-[0.7rem] font-extrabold uppercase tracking-[0.5px] bg-[#FEF3C7] text-[#92400E]">TINGKAT</span>
                        <span class="inline-flex items-center gap-1.5"><i class="bi bi-pie-chart-fill text-[#D97706]"></i> Distribusi Tingkat Kompetisi</span>
                    </div>
                    <div class="text-[0.78rem] text-[#64748B] mt-0.5">Klik irisan untuk memfilter tabel rekapitulasi</div>
                </div>
                <span class="inline-flex items-center gap-1 bg-[#EFF6FF] border border-solid border-[#BFDBFE] rounded-full px-3 py-1 text-[0.72rem] font-bold leading-none text-[#1E40AF]">
                    <i class="bi bi-hand-index-thumb"></i> Interaktif
                </span>
            </div>
            <div class="p-5 md:p-6">
                @php
                    $hasTingkatData = array_sum($tingkatStats) > 0;
                @endphp
                <div class="relative h-[290px] flex items-center justify-center">
                    <canvas id="chartTingkat" class="{{ $hasTingkatData ? '' : 'hidden' }}"></canvas>
                    <div id="emptyTingkat" class="{{ $hasTingkatData ? 'hidden' : 'flex' }} h-full flex-col items-center justify-center text-center text-[#64748B] px-5">
                        <div class="w-14 h-14 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem] mb-3">
                            <i class="bi bi-pie-chart"></i>
                        </div>
                        <p class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini</p>
                        <p class="text-[0.82rem] text-[#64748B] mt-1 max-w-[320px]">Tidak ada lomba terverifikasi pada kombinasi filter ini.</p>
                    </div>
                    <div class="chart-skeleton hidden animate-pulse absolute inset-0 bg-white/95 flex flex-col items-center justify-center gap-4 z-10" aria-hidden="true">
                        <div class="w-40 h-40 rounded-full border-[18px] border-solid border-[#E2E8F0]"></div>
                        <div class="flex gap-3">
                            <div class="h-3 w-16 bg-[#E2E8F0] rounded"></div>
                            <div class="h-3 w-16 bg-[#E2E8F0] rounded"></div>
                            <div class="h-3 w-16 bg-[#E2E8F0] rounded"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Charts: Tren Angkatan & Kategori Lomba -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 lg:gap-6 mb-6">
        <!-- Chart 3: Paling Sering Juara per Angkatan -->
        <div class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden transition-all duration-200">
            <div class="px-5 py-4 md:px-6 md:py-[18px] bg-[linear-gradient(90deg,#F8FAFC_0%,#EFF6FF_100%)] border-0 border-b border-solid border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <div class="flex items-center flex-wrap gap-2 text-[1.05rem] md:text-[1.1rem] font-bold text-[#0F2744]">
                        <span class="inline-flex items-center gap-[5px] px-2 py-[3px] rounded-[6px] text-[0.7rem] font-extrabold uppercase tracking-[0.5px] bg-[#D1FAE5] text-[#065F46]">ANGKATAN</span>
                        <span class="inline-flex items-center gap-1.5"><i class="bi bi-trophy-fill text-[#059669]"></i> Paling Sering Juara per Angkatan</span>
                    </div>
                    <div class="text-[0.78rem] text-[#64748B] mt-0.5">Perolehan prestasi juara kompetisi berdasarkan 4 angkatan akademik</div>
                </div>
                <span id="angkatanTerbaikBadge" class="{{ isset($angkatanTerbaik) && $angkatanTerbaik->total_juara > 0 ? 'inline-flex' : 'hidden' }} items-center gap-1 rounded-full font-bold leading-none bg-[#D1FAE5] text-[#065F46] border border-solid border-[#A7F3D0] text-[0.72rem] px-2.5 py-1">
                    <i class="bi bi-award-fill"></i>
                    <span id="angkatanTerbaikText">
                        @if(isset($angkatanTerbaik) && $angkatanTerbaik->total_juara > 0)
                            Terbanyak: Angkatan {{ $angkatanTerbaik->angkatan }} ({{ $angkatanTerbaik->total_juara }} Juara)
                        @endif
                    </span>
                </span>
            </div>
            <div class="p-5 md:p-6">
                @php
                    $hasAngkatanData = $angkatanStats->sum('total_juara') > 0;
                @endphp
                <div class="relative h-[250px]">
                    <canvas id="chartAngkatan" class="{{ $hasAngkatanData ? '' : 'hidden' }}"></canvas>
                    <div id="emptyAngkatan" class="{{ $hasAngkatanData ? 'hidden' : 'flex' }} h-full flex-col items-center justify-center text-center text-[#64748B] px-5">
                        <div class="w-14 h-14 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem] mb-3">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <p class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini</p>
                        <p class="text-[0.82rem] text-[#64748B] mt-1 max-w-[320px]">Belum ada prestasi tercatat pada filter yang dipilih.</p>
                    </div>
                    <div class="chart-skeleton hidden animate-pulse absolute inset-0 bg-white/95 flex flex-col justify-center gap-4 p-4 z-10" aria-hidden="true">
                        <div class="h-3 w-full bg-[#E2E8F0] rounded"></div>
                        <div class="h-3 w-5/6 bg-[#E2E8F0] rounded"></div>
                        <div class="h-3 w-4/5 bg-[#E2E8F0] rounded"></div>
                        <div class="h-3 w-full bg-[#E2E8F0] rounded"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart 4: Kategori Lomba -->
        <div class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden transition-all duration-200">
            <div class="px-5 py-4 md:px-6 md:py-[18px] bg-[linear-gradient(90deg,#F8FAFC_0%,#EFF6FF_100%)] border-0 border-b border-solid border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <div class="flex items-center flex-wrap gap-2 text-[1.05rem] md:text-[1.1rem] font-bold text-[#0F2744]">
                        <span class="inline-flex items-center gap-[5px] px-2 py-[3px] rounded-[6px] text-[0.7rem] font-extrabold uppercase tracking-[0.5px] bg-[#EDE9FE] text-[#6D28D9]">KATEGORI</span>
                        <span class="inline-flex items-center gap-1.5"><i class="bi bi-tags-fill text-[#6D28D9]"></i> Kategori Kompetisi Paling Diminati</span>
                    </div>
                    <div class="text-[0.78rem] text-[#64748B] mt-0.5">Klik batang kategori untuk memfilter tabel rekapitulasi</div>
                </div>
                <span class="inline-flex items-center gap-1 bg-[#EFF6FF] border border-solid border-[#BFDBFE] rounded-full px-3 py-1 text-[0.72rem] font-bold leading-none text-[#1E40AF]">
                    <i class="bi bi-funnel"></i> Klik Batang
                </span>
            </div>
            <div class="p-5 md:p-6">
                @php
                    $hasKategoriData = $kategoriStats->sum('count') > 0;
                @endphp
                <div class="relative h-[270px]">
                    <canvas id="chartKategori" class="{{ $hasKategoriData ? '' : 'hidden' }}"></canvas>
                    <div id="emptyKategori" class="{{ $hasKategoriData ? 'hidden' : 'flex' }} h-full flex-col items-center justify-center text-center text-[#64748B] px-5">
                        <div class="w-14 h-14 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem] mb-3">
                            <i class="bi bi-tags"></i>
                        </div>
                        <p class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini</p>
                        <p class="text-[0.82rem] text-[#64748B] mt-1 max-w-[320px]">Tidak ada kategori lomba pada kombinasi filter ini.</p>
                    </div>
                    <div class="chart-skeleton hidden animate-pulse absolute inset-0 bg-white/95 flex flex-col justify-center gap-3 p-4 z-10" aria-hidden="true">
                        <div class="h-4 w-11/12 bg-[#E2E8F0] rounded"></div>
                        <div class="h-4 w-9/12 bg-[#E2E8F0] rounded"></div>
                        <div class="h-4 w-7/12 bg-[#E2E8F0] rounded"></div>
                        <div class="h-4 w-5/12 bg-[#E2E8F0] rounded"></div>
                        <div class="h-4 w-4/12 bg-[#E2E8F0] rounded"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Monitoring & Leaderboard Tables Section -->
    <div class="grid grid-cols-1 lg:grid-cols-[1.4fr_1fr] items-stretch gap-5 lg:gap-6 mb-6">
        <!-- Left: Leaderboard Hall of Fame Prestasi -->
        <div id="rekapitulasiSection" class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden transition-all duration-200 h-full flex flex-col">
            <div class="px-5 py-4 md:px-6 md:py-[18px] bg-[linear-gradient(90deg,#F8FAFC_0%,#EFF6FF_100%)] border-0 border-b border-solid border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <div class="flex items-center flex-wrap gap-2 text-[1.05rem] md:text-[1.1rem] font-bold text-[#0F2744]">
                        <span class="inline-flex items-center gap-[5px] px-2 py-[3px] rounded-[6px] text-[0.7rem] font-extrabold uppercase tracking-[0.5px] bg-[#FEF3C7] text-[#92400E]">PRESTASI</span>
                        <span class="inline-flex items-center gap-1.5"><i class="bi bi-trophy-fill text-[#D97706]"></i> Rekapitulasi Prestasi & Juara Terbaru</span>
                    </div>
                    <div class="text-[0.78rem] text-[#64748B] mt-0.5">Klik baris untuk melihat detail tim, anggota, pembimbing, dan lomba</div>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[0.74rem] font-bold leading-none bg-[#D1FAE5] text-[#065F46] border border-solid border-[#A7F3D0]">
                    <i class="bi bi-check2-circle"></i> Terverifikasi Pembimbing
                </span>
            </div>

            <!-- Active Chart Cross-Filter Badges (hanya tampil saat grafik diklik) -->
            <div id="rekapCrossFilterBar" class="hidden flex-wrap items-center gap-2 px-5 py-2.5 md:px-6 border-0 border-b border-solid border-slate-100 bg-[#F8FAFC] text-[0.75rem]">
                <span class="font-semibold text-[#0F2744]">Filter grafik aktif:</span>
                <span id="rekapCrossFilterPills" class="inline-flex flex-wrap items-center gap-1.5"></span>
                <button type="button" id="btnClearRekapCrossFilter" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border border-solid border-[#FECACA] bg-[#FEF2F2] text-[#991B1B] font-semibold text-[0.72rem] cursor-pointer transition-colors duration-200 hover:bg-[#FEE2E2] focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                    <i class="bi bi-x-circle"></i> Hapus Filter Grafik
                </button>
            </div>

            <div class="p-0 flex-1 flex flex-col">
                <div class="overflow-x-auto">
                    <table id="rekapTable" class="w-full border-collapse border-0 text-[0.82rem] min-[481px]:text-[0.86rem]">
                        <thead>
                            <tr>
                                <th aria-sort="none" class="bg-[#F8FAFC] border-0 border-b border-solid border-[#E2E8F0] px-4 py-3 min-[481px]:px-5 min-[481px]:py-3.5 text-left">
                                    <button type="button" data-sort-col="tim" class="rekap-sort-btn inline-flex items-center gap-1.5 border-0 bg-transparent text-[#64748B] font-bold uppercase text-[0.72rem] tracking-[0.5px] cursor-pointer hover:text-[#0F2744] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded">
                                        <span>Tim &amp; Kompetisi</span>
                                        <i class="bi bi-arrow-down-up text-[0.7rem] text-[#94A3B8]"></i>
                                    </button>
                                </th>
                                <th aria-sort="none" class="bg-[#F8FAFC] border-0 border-b border-solid border-[#E2E8F0] px-4 py-3 min-[481px]:px-5 min-[481px]:py-3.5 text-left">
                                    <button type="button" data-sort-col="hasil" class="rekap-sort-btn inline-flex items-center gap-1.5 border-0 bg-transparent text-[#64748B] font-bold uppercase text-[0.72rem] tracking-[0.5px] cursor-pointer hover:text-[#0F2744] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded">
                                        <span>Hasil Prestasi</span>
                                        <i class="bi bi-arrow-down-up text-[0.7rem] text-[#94A3B8]"></i>
                                    </button>
                                </th>
                                <th aria-sort="none" class="bg-[#F8FAFC] border-0 border-b border-solid border-[#E2E8F0] px-4 py-3 min-[481px]:px-5 min-[481px]:py-3.5 text-left">
                                    <button type="button" data-sort-col="dosen" class="rekap-sort-btn inline-flex items-center gap-1.5 border-0 bg-transparent text-[#64748B] font-bold uppercase text-[0.72rem] tracking-[0.5px] cursor-pointer hover:text-[#0F2744] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded">
                                        <span>Dosen Pembimbing</span>
                                        <i class="bi bi-arrow-down-up text-[0.7rem] text-[#94A3B8]"></i>
                                    </button>
                                </th>
                                <th aria-sort="descending" class="bg-[#F8FAFC] border-0 border-b border-solid border-[#E2E8F0] px-4 py-3 min-[481px]:px-5 min-[481px]:py-3.5 text-left">
                                    <button type="button" data-sort-col="tanggal" class="rekap-sort-btn inline-flex items-center gap-1.5 border-0 bg-transparent text-[#0F2744] font-bold uppercase text-[0.72rem] tracking-[0.5px] cursor-pointer hover:text-[#1E40AF] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded">
                                        <span>Tanggal</span>
                                        <i class="bi bi-sort-down text-[0.75rem] text-[#1E40AF]"></i>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="rekapTableBody">
                            @forelse($daftarJuara as $prestasi)
                                @php
                                    $hasilLower = strtolower((string) ($prestasi->hasil ?? ''));
                                    $hasilRank = match (true) {
                                        str_contains($hasilLower, 'juara 1') => 1,
                                        str_contains($hasilLower, 'juara 2') => 2,
                                        str_contains($hasilLower, 'juara 3') => 3,
                                        str_contains($hasilLower, 'harapan') || str_contains($hasilLower, 'favorit') => 4,
                                        default => 5,
                                    };
                                    $tingkatBadgeClass = $resolveTingkatBadgeClasses($prestasi->tingkat_lomba ?? '');
                                @endphp
                                <tr class="rekap-row group cursor-pointer hover:bg-slate-50 transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-[#2563EB]"
                                    tabindex="0"
                                    role="button"
                                    aria-label="Lihat detail prestasi tim {{ $prestasi->nama_tim ?? '-' }}"
                                    data-rekap-index="{{ $loop->index }}"
                                    data-tingkat="{{ strtolower((string) ($prestasi->tingkat_lomba ?? '')) }}"
                                    data-kategori="{{ strtolower((string) ($prestasi->kategori_lomba ?? '')) }}"
                                    data-sort-tim="{{ strtolower((string) ($prestasi->nama_tim ?? '')) }}"
                                    data-sort-hasil="{{ $hasilRank }}-{{ strtolower((string) ($prestasi->hasil ?? '')) }}"
                                    data-sort-dosen="{{ strtolower((string) ($prestasi->nama_dosen ?? '')) }}"
                                    data-sort-tanggal="{{ $prestasi->tanggal_capaian ? $prestasi->tanggal_capaian->format('Y-m-d') : '0000-00-00' }}">
                                    <td class="px-4 py-3.5 min-[481px]:px-5 min-[481px]:py-4 border-0 border-b border-solid border-slate-100 align-middle group-hover:bg-slate-50 transition-colors duration-200">
                                        <div class="font-bold text-[#0F2744] group-hover:text-[#1E40AF] transition-colors duration-200">
                                            {{ $prestasi->nama_tim ?? '-' }}
                                        </div>
                                        <div class="text-[0.78rem] text-[#64748B] mt-0.5">
                                            {{ $prestasi->nama_lomba ?? '-' }}
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none bg-[#EFF6FF] text-[#1E40AF] border border-solid border-[#DBEAFE] text-[0.68rem]">
                                                {{ $prestasi->prodi_ketua ?? 'JTI Polinema' }}
                                            </span>
                                            @if(!empty($prestasi->tingkat_lomba))
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none text-[0.68rem] {{ $tingkatBadgeClass }}">
                                                    {{ $prestasi->tingkat_lomba }}
                                                </span>
                                            @endif
                                            <span class="text-[0.72rem] text-[#64748B]">
                                                &bull; {{ $prestasi->jumlah_anggota }} anggota
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 min-[481px]:py-4 border-0 border-b border-solid border-slate-100 align-middle group-hover:bg-slate-50 transition-colors duration-200">
                                        <div class="inline-flex items-center gap-1 rounded-full font-bold leading-none bg-[#FEF3C7] text-[#92400E] border border-solid border-[#FDE68A] text-[0.78rem] px-2.5 py-1.5">
                                            <i class="bi bi-award-fill"></i> {{ $prestasi->hasil }}{{ !empty($prestasi->tingkat_lomba) ? ' '.$prestasi->tingkat_lomba : '' }}
                                        </div>
                                        @if(!empty($prestasi->keterangan_hasil))
                                            <div class="text-[0.74rem] text-[#0F2744] font-semibold mt-1">
                                                {{ $prestasi->keterangan_hasil }}
                                            </div>
                                        @endif
                                        <div class="text-[0.72rem] text-[#64748B] mt-[3px]">
                                            Babak: {{ $prestasi->babak }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 min-[481px]:py-4 border-0 border-b border-solid border-slate-100 align-middle group-hover:bg-slate-50 transition-colors duration-200">
                                        <div class="font-semibold text-[0.85rem] text-[#0F172A]">
                                            {{ $prestasi->nama_dosen ?? '-' }}
                                        </div>
                                        <div class="text-[0.72rem] text-[#64748B]">
                                            NIP: {{ $prestasi->nip_dosen ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 min-[481px]:py-4 border-0 border-b border-solid border-slate-100 align-middle group-hover:bg-slate-50 transition-colors duration-200 text-[0.8rem] text-[#64748B] whitespace-nowrap">
                                        <div>{{ $prestasi->tanggal_capaian ? $prestasi->tanggal_capaian->format('d M Y') : '-' }}</div>
                                        <div class="text-[0.72rem] text-[#1E40AF] font-semibold mt-0.5 opacity-85 group-hover:opacity-100">
                                            Detail <i class="bi bi-chevron-right text-[0.65rem]"></i>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr id="rekapServerEmptyRow">
                                    <td colspan="4" class="border-0 border-b border-solid border-slate-100 text-center px-5 py-10 text-[#64748B]">
                                        <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem]">
                                            <i class="bi bi-trophy"></i>
                                        </div>
                                        <div class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini.</div>
                                        <p class="text-[0.82rem] text-[#64748B] mt-1 max-w-[360px] mx-auto">Prestasi mahasiswa yang disetujui dosen pembimbing akan tampil di sini.</p>
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="rekapClientEmptyRow" class="hidden">
                                <td colspan="4" class="border-0 border-b border-solid border-slate-100 text-center px-5 py-10 text-[#64748B]">
                                    <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem]">
                                        <i class="bi bi-funnel"></i>
                                    </div>
                                    <div class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini.</div>
                                    <button type="button" id="btnResetRekapTableFilters" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-[8px] border border-solid border-[#BFDBFE] bg-[#EFF6FF] text-[#1E40AF] text-[0.78rem] font-semibold cursor-pointer hover:bg-[#1E40AF] hover:text-white transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                                        <i class="bi bi-arrow-counterclockwise"></i> Tampilkan Semua Data Tabel
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                        <tbody id="rekapSkeletonBody" class="hidden animate-pulse" aria-hidden="true">
                            @for($sk = 0; $sk < 4; $sk++)
                                <tr>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 border-0 border-b border-solid border-slate-100">
                                        <div class="h-4 w-36 bg-[#E2E8F0] rounded mb-1.5"></div>
                                        <div class="h-3 w-48 bg-[#F1F5F9] rounded mb-1.5"></div>
                                        <div class="h-4 w-24 bg-[#E2E8F0] rounded-full"></div>
                                    </td>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 border-0 border-b border-solid border-slate-100">
                                        <div class="h-6 w-28 bg-[#E2E8F0] rounded-full mb-1.5"></div>
                                        <div class="h-3 w-20 bg-[#F1F5F9] rounded"></div>
                                    </td>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 border-0 border-b border-solid border-slate-100">
                                        <div class="h-4 w-32 bg-[#E2E8F0] rounded mb-1.5"></div>
                                        <div class="h-3 w-24 bg-[#F1F5F9] rounded"></div>
                                    </td>
                                    <td class="px-4 py-3.5 min-[481px]:px-5 border-0 border-b border-solid border-slate-100">
                                        <div class="h-3 w-20 bg-[#E2E8F0] rounded"></div>
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Monitoring Babak Aktif Berjalan -->
        <div class="bg-white rounded-[12px] border border-solid border-[#E2E8F0] shadow-[0_1px_3px_rgba(0,0,0,0.06),0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden transition-all duration-200 h-full flex flex-col">
            <div class="px-5 py-4 md:px-6 md:py-[18px] bg-[linear-gradient(90deg,#F8FAFC_0%,#EFF6FF_100%)] border-0 border-b border-solid border-[#E2E8F0]">
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div>
                        <div class="flex items-center flex-wrap gap-2 text-[1.05rem] md:text-[1.1rem] font-bold text-[#0F2744]">
                            <span class="inline-flex items-center gap-[5px] px-2 py-[3px] rounded-[6px] text-[0.7rem] font-extrabold uppercase tracking-[0.5px] bg-[#DBEAFE] text-[#1E40AF]">PROGRES</span>
                            <span class="inline-flex items-center gap-1.5"><i class="bi bi-activity text-[#1E40AF]"></i> Monitoring Progres Babak</span>
                        </div>
                        <div class="text-[0.78rem] text-[#64748B] mt-0.5">Status tahapan lomba yang sedang berlangsung</div>
                    </div>
                    <span id="monitoringCountBadge" class="inline-flex items-center gap-1 bg-[#EFF6FF] border border-solid border-[#BFDBFE] rounded-full px-3 py-1 text-[0.72rem] font-bold leading-none text-[#1E40AF]">
                        {{ $babakMonitoring->count() }} Laporan
                    </span>
                </div>

                <!-- Quick Stage Filter Pills -->
                <div class="mt-3.5 flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter cepat progres babak">
                    @php
                        $countPenyisihan = $babakMonitoring->filter(fn ($p) => strtolower((string) $p->babak) === 'penyisihan')->count();
                        $countSemifinal = $babakMonitoring->filter(fn ($p) => strtolower((string) $p->babak) === 'semifinal')->count();
                        $countFinal = $babakMonitoring->filter(fn ($p) => strtolower((string) $p->babak) === 'final')->count();
                    @endphp
                    <button type="button" data-babak-filter="semua" aria-pressed="true" class="babak-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-solid border-[#1E40AF] bg-[#1E40AF] text-white text-[0.74rem] font-bold cursor-pointer shadow-[0_2px_6px_rgba(30,64,175,0.2)] transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
                        Semua <span id="babakCountSemua" class="opacity-85">({{ $babakMonitoring->count() }})</span>
                    </button>
                    <button type="button" data-babak-filter="penyisihan" aria-pressed="false" class="babak-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-solid border-[#E2E8F0] bg-white text-[#475569] text-[0.74rem] font-bold cursor-pointer transition-all duration-200 hover:border-[#BFDBFE] hover:bg-[#EFF6FF] hover:text-[#1E40AF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
                        Penyisihan <span id="babakCountPenyisihan" class="opacity-80">({{ $countPenyisihan }})</span>
                    </button>
                    <button type="button" data-babak-filter="semifinal" aria-pressed="false" class="babak-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-solid border-[#E2E8F0] bg-white text-[#475569] text-[0.74rem] font-bold cursor-pointer transition-all duration-200 hover:border-[#BFDBFE] hover:bg-[#EFF6FF] hover:text-[#1E40AF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
                        Semifinal <span id="babakCountSemifinal" class="opacity-80">({{ $countSemifinal }})</span>
                    </button>
                    <button type="button" data-babak-filter="final" aria-pressed="false" class="babak-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-solid border-[#E2E8F0] bg-white text-[#475569] text-[0.74rem] font-bold cursor-pointer transition-all duration-200 hover:border-[#BFDBFE] hover:bg-[#EFF6FF] hover:text-[#1E40AF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
                        Final <span id="babakCountFinal" class="opacity-80">({{ $countFinal }})</span>
                    </button>
                </div>
            </div>
            <div class="p-5 md:p-6 flex-1 flex flex-col min-h-0">
                <div id="babakSkeletonList" class="hidden animate-pulse flex-1 flex-col gap-3" aria-hidden="true">
                    @for($bk = 0; $bk < 3; $bk++)
                        <div class="bg-[#F8FAFC] border border-solid border-[#E2E8F0] border-l-4 border-l-[#CBD5E1] rounded-[10px] px-4 py-3.5 flex items-center justify-between gap-4 shrink-0">
                            <div class="flex-1">
                                <div class="h-4 w-36 bg-[#E2E8F0] rounded mb-2"></div>
                                <div class="h-3 w-48 bg-[#E2E8F0] rounded mb-1.5"></div>
                                <div class="h-3 w-32 bg-[#E2E8F0] rounded"></div>
                            </div>
                            <div class="h-6 w-20 bg-[#E2E8F0] rounded-full shrink-0"></div>
                        </div>
                    @endfor
                </div>
                <div id="babakMonitoringList" class="flex-1 flex flex-col justify-start gap-3 lg:overflow-y-auto">
                    @forelse($babakMonitoring as $progres)
                        @php
                            $babakLower = strtolower(trim((string) $progres->babak));
                            $babakBadgeClass = match ($babakLower) {
                                'penyisihan' => 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]',
                                'semifinal' => 'bg-[#EDE9FE] text-[#5B21B6] border border-solid border-[#DDD6FE]',
                                'final' => 'bg-[#FEF3C7] text-[#92400E] border border-solid border-[#FDE68A]',
                                default => 'bg-[#F1F5F9] text-[#475569] border border-solid border-[#E2E8F0]',
                            };

                            $hasilTeks = (string) ($progres->hasil_akhir ?? 'Berlangsung');
                            $hasilLower = strtolower($hasilTeks);
                            $statusCardClass = match (true) {
                                str_contains($hasilLower, 'juara') || str_contains($hasilLower, 'harapan') || str_contains($hasilLower, 'favorit') || str_contains($hasilLower, 'penghargaan')
                                    => 'bg-[#FFFBEB] border-[#FDE68A] border-l-[#F59E0B]',
                                str_contains($hasilLower, 'tidak lolos') || str_contains($hasilLower, 'gugur')
                                    => 'bg-[#FEF2F2] border-[#FECACA] border-l-[#EF4444]',
                                str_contains($hasilLower, 'lolos') || str_contains($hasilLower, 'disetujui')
                                    => 'bg-[#F0FDF4] border-[#BBF7D0] border-l-[#10B981]',
                                str_contains($hasilLower, 'finalis')
                                    => 'bg-[#EFF6FF] border-[#BFDBFE] border-l-[#1E40AF]',
                                default
                                    => 'bg-[#F8FAFC] border-[#E2E8F0] border-l-[#0D9488]',
                            };
                            $statusBadgeClass = match (true) {
                                str_contains($hasilLower, 'juara') || str_contains($hasilLower, 'harapan') || str_contains($hasilLower, 'favorit') || str_contains($hasilLower, 'penghargaan')
                                    => 'bg-[#FEF3C7] text-[#92400E] border border-solid border-[#FDE68A]',
                                str_contains($hasilLower, 'tidak lolos') || str_contains($hasilLower, 'gugur')
                                    => 'bg-[#FEE2E2] text-[#991B1B] border border-solid border-[#FECACA]',
                                str_contains($hasilLower, 'lolos') || str_contains($hasilLower, 'disetujui')
                                    => 'bg-[#D1FAE5] text-[#065F46] border border-solid border-[#A7F3D0]',
                                str_contains($hasilLower, 'finalis')
                                    => 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]',
                                default
                                    => 'bg-[#CCFBF1] text-[#0F766E] border border-solid border-[#99F6E4]',
                            };
                        @endphp
                        <div data-babak="{{ $babakLower }}" class="babak-item shrink-0 border border-solid border-l-4 {{ $statusCardClass }} rounded-[10px] px-4 py-3.5 flex flex-col min-[481px]:flex-row min-[481px]:items-center justify-between gap-2.5 min-[481px]:gap-[15px] transition-all duration-200 hover:-translate-y-px hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)]">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <strong class="text-[#0F2744] text-[0.9rem]">
                                        {{ $progres->pengajuan->tim->nama_tim ?? '-' }}
                                    </strong>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none text-[0.7rem] {{ $babakBadgeClass }}">
                                        {{ $progres->babak }}
                                    </span>
                                </div>
                                <div class="text-[0.78rem] text-[#64748B] mt-1">
                                    <i class="bi bi-flag-fill text-[#F59E0B]"></i> {{ $progres->pengajuan->tim->lomba->nama_lomba ?? '-' }}
                                </div>
                                <div class="text-[0.75rem] text-[#64748B] mt-0.5">
                                    Pembimbing: {{ $progres->pengajuan->dosen->nama ?? '-' }}
                                </div>
                            </div>
                            <div class="w-full min-[481px]:w-auto flex min-[481px]:block justify-between items-center text-left min-[481px]:text-right shrink-0">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[0.74rem] font-bold leading-none {{ $statusBadgeClass }}">
                                    {{ $hasilTeks }}
                                </span>
                                <div class="text-[0.72rem] text-[#64748B] min-[481px]:mt-1.5">
                                    {{ $progres->tanggal_update ? $progres->tanggal_update->format('d/m/Y') : '-' }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center px-5 py-10 text-[#64748B]">
                            <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem]">
                                <i class="bi bi-activity"></i>
                            </div>
                            <div class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter ini.</div>
                            <p class="text-[0.82rem] text-[#64748B] mt-1">Progres babak tim bimbingan akan tampil di sini.</p>
                        </div>
                    @endforelse

                    <div id="babakClientEmpty" class="hidden text-center px-5 py-10 text-[#64748B]">
                        <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem]">
                            <i class="bi bi-funnel"></i>
                        </div>
                        <div class="text-[0.95rem] font-extrabold text-[#0F2744]">Belum ada data untuk filter babak ini.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Prestasi & Tim -->
    <div id="rekapDetailModal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rekapModalTitle"
         class="hidden fixed inset-0 z-[120] items-center justify-center p-4 bg-[#0F2744]/60 backdrop-blur-[2px] transition-opacity duration-200">
        <div class="bg-white rounded-[16px] border border-solid border-[#E2E8F0] shadow-[0_24px_48px_-12px_rgba(15,39,68,0.3)] w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="px-5 py-4 border-b border-solid border-[#E2E8F0] bg-[linear-gradient(135deg,#0F2744_0%,#1E3A8A_100%)] text-white rounded-t-[16px] flex items-start justify-between gap-3">
                <div>
                    <div class="text-[0.72rem] font-semibold uppercase tracking-[0.6px] text-blue-200">Detail Rekapitulasi Prestasi</div>
                    <h2 id="rekapModalTitle" class="text-[1.15rem] font-extrabold text-white mt-0.5">-</h2>
                </div>
                <button type="button" id="btnCloseRekapModal" aria-label="Tutup modal detail" class="w-8 h-8 rounded-full border-0 bg-white/15 text-white hover:bg-white/25 flex items-center justify-center cursor-pointer transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-white">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <!-- Hasil & Lomba -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="bg-[#FFFBEB] border border-solid border-[#FDE68A] rounded-[10px] p-3.5">
                        <div class="text-[0.7rem] font-bold uppercase tracking-[0.5px] text-[#B45309] mb-1">
                            <i class="bi bi-trophy-fill mr-1"></i> Hasil Prestasi
                        </div>
                        <div id="modalHasilBadge" class="text-[0.95rem] font-extrabold text-[#92400E]">-</div>
                        <div id="modalKeteranganHasil" class="text-[0.78rem] font-semibold text-[#0F2744] mt-1"></div>
                        <div class="text-[0.74rem] text-[#64748B] mt-1">
                            Babak: <span id="modalBabak" class="font-semibold text-[#0F172A]">-</span> &bull;
                            Tanggal: <span id="modalTanggal" class="font-semibold text-[#0F172A]">-</span>
                        </div>
                    </div>

                    <div class="bg-[#F8FAFC] border border-solid border-[#E2E8F0] rounded-[10px] p-3.5">
                        <div class="text-[0.7rem] font-bold uppercase tracking-[0.5px] text-[#64748B] mb-1">
                            <i class="bi bi-flag-fill text-[#1E40AF] mr-1"></i> Informasi Lomba
                        </div>
                        <div id="modalLombaNama" class="text-[0.92rem] font-bold text-[#0F2744]">-</div>
                        <div class="text-[0.76rem] text-[#475569] mt-1">
                            Kategori: <span id="modalLombaKategori" class="font-semibold">-</span>
                        </div>
                        <div class="text-[0.76rem] text-[#475569]">
                            Tingkat: <span id="modalLombaTingkat" class="font-semibold">-</span> &bull;
                            Penyelenggara: <span id="modalLombaPenyelenggara" class="font-semibold">-</span>
                        </div>
                    </div>
                </div>

                <!-- Tim & Dosen Pembimbing -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="bg-[#F8FAFC] border border-solid border-[#E2E8F0] rounded-[10px] p-3.5">
                        <div class="text-[0.7rem] font-bold uppercase tracking-[0.5px] text-[#64748B] mb-1">
                            <i class="bi bi-people-fill text-[#0D9488] mr-1"></i> Informasi Tim
                        </div>
                        <div id="modalTimNama" class="text-[0.92rem] font-bold text-[#0F2744]">-</div>
                        <div class="text-[0.76rem] text-[#475569] mt-1">
                            Prodi Ketua: <span id="modalTimProdi" class="font-semibold">-</span>
                        </div>
                        <div class="text-[0.76rem] text-[#475569]">
                            Jumlah Anggota: <span id="modalTimJumlah" class="font-semibold">-</span>
                        </div>
                    </div>

                    <div class="bg-[#F8FAFC] border border-solid border-[#E2E8F0] rounded-[10px] p-3.5">
                        <div class="text-[0.7rem] font-bold uppercase tracking-[0.5px] text-[#64748B] mb-1">
                            <i class="bi bi-person-badge-fill text-[#6D28D9] mr-1"></i> Dosen Pembimbing
                        </div>
                        <div id="modalDosenNama" class="text-[0.92rem] font-bold text-[#0F2744]">-</div>
                        <div class="text-[0.76rem] text-[#475569] mt-1">
                            NIP: <span id="modalDosenNip" class="font-semibold">-</span>
                        </div>
                    </div>
                </div>

                <!-- Daftar Anggota Tim -->
                <div class="border border-solid border-[#E2E8F0] rounded-[10px] overflow-hidden">
                    <div class="px-3.5 py-2.5 bg-[#F8FAFC] border-b border-solid border-[#E2E8F0] text-[0.74rem] font-bold uppercase tracking-[0.5px] text-[#475569]">
                        <i class="bi bi-person-lines-fill text-[#1E40AF] mr-1"></i> Daftar Anggota Tim
                    </div>
                    <ul id="modalAnggotaList" class="divide-y divide-[#F1F5F9] list-none m-0 p-0"></ul>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-solid border-[#E2E8F0] bg-[#F8FAFC] rounded-b-[16px] flex justify-end">
                <button type="button" id="btnFooterCloseRekapModal" class="px-4 py-2 rounded-[8px] border border-solid border-[#CBD5E1] bg-white text-[#0F172A] text-[0.84rem] font-semibold cursor-pointer hover:bg-[#F1F5F9] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                    Tutup
                </button>
            </div>
        </div>
    </div>

@endsection

@php
    $analitikChartPayload = [
        'prodiJuaraData' => [
            (int) ($prestasiPerProdi['D-IV Sistem Informasi Bisnis'] ?? 0),
            (int) ($prestasiPerProdi['D-IV Teknik Informatika'] ?? 0),
        ],
        'prodiTimData' => [
            (int) ($prodiStats->firstWhere('prodi', 'D-IV Sistem Informasi Bisnis')->total_mahasiswa ?? 0),
            (int) ($prodiStats->firstWhere('prodi', 'D-IV Teknik Informatika')->total_mahasiswa ?? 0),
        ],
        'tingkatLabels' => array_keys($tingkatStats),
        'tingkatData' => array_values($tingkatStats),
        'angkatanLabels' => $angkatanStats->pluck('angkatan')->values(),
        'angkatanData' => $angkatanStats->pluck('total_juara')->values(),
        'katLabels' => $kategoriStats->pluck('kategori')->values(),
        'katData' => $kategoriStats->pluck('count')->values(),
    ];

    $rekapModalPayload = $daftarJuara->map(function ($item) {
        return [
            'nama_tim' => $item->nama_tim ?? '-',
            'prodi_ketua' => $item->prodi_ketua ?? 'JTI Polinema',
            'jumlah_anggota' => (int) ($item->jumlah_anggota ?? 0),
            'nama_lomba' => $item->nama_lomba ?? '-',
            'kategori_lomba' => $item->kategori_lomba ?? '-',
            'tingkat_lomba' => $item->tingkat_lomba ?? '-',
            'penyelenggara' => $item->penyelenggara ?? '-',
            'hasil' => $item->hasil ?? '-',
            'keterangan_hasil' => $item->keterangan_hasil ?? '',
            'babak' => $item->babak ?? '-',
            'tanggal_capaian' => $item->tanggal_capaian ? $item->tanggal_capaian->format('d M Y') : '-',
            'nama_dosen' => $item->nama_dosen ?? '-',
            'nip_dosen' => $item->nip_dosen ?? '-',
            'anggota_tim' => $item->anggota_tim ?? [],
        ];
    })->values()->all();
@endphp

@push('scripts')
<script id="analitik-chart-data" type="application/json">{!! json_encode($analitikChartPayload) !!}</script>
<script id="analitik-rekap-data" type="application/json">{!! json_encode($rekapModalPayload) !!}</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const globalFilterForm = document.getElementById('globalFilterForm');
        const filterTahunEl = document.getElementById('filterTahun');
        const filterProdiEl = document.getElementById('filterProdi');
        const filterTingkatEl = document.getElementById('filterTingkat');
        const btnResetGlobalFilter = document.getElementById('btnResetGlobalFilter');
        const activeFilterBadgesWrap = document.getElementById('activeFilterBadgesWrap');
        const activeFilterBadgesList = document.getElementById('activeFilterBadgesList');

        // 1. KPI Count-Up Animation
        function runCountUpAnimations() {
            document.querySelectorAll('.kpi-countup[data-countup]').forEach(function (el) {
                const target = parseInt(el.dataset.countup || '0', 10);
                if (prefersReducedMotion || isNaN(target) || target <= 0) {
                    el.textContent = isNaN(target) ? '0' : String(target);
                    return;
                }
                const duration = 650;
                const startTime = performance.now();
                function tick(now) {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = String(Math.round(target * eased));
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    } else {
                        el.textContent = String(target);
                    }
                }
                el.textContent = '0';
                requestAnimationFrame(tick);
            });
        }
        runCountUpAnimations();

        // 2. Table State, Cross-Filter, & Modal Controller
        const rekapPayloadEl = document.getElementById('analitik-rekap-data');
        let rekapModalItems = rekapPayloadEl ? JSON.parse(rekapPayloadEl.textContent || '[]') : [];
        const tableBody = document.getElementById('rekapTableBody');
        const skeletonTableBody = document.getElementById('rekapSkeletonBody');
        const crossFilterBar = document.getElementById('rekapCrossFilterBar');
        const crossFilterPills = document.getElementById('rekapCrossFilterPills');
        const btnClearCrossFilter = document.getElementById('btnClearRekapCrossFilter');
        const btnResetTableFilters = document.getElementById('btnResetRekapTableFilters');
        const clientEmptyRow = document.getElementById('rekapClientEmptyRow');
        const rekapSection = document.getElementById('rekapitulasiSection');

        let activeCrossFilters = { tingkat: null, kategori: null };
        let sortState = { col: 'tanggal', dir: 'desc' };

        function getRekapRows() {
            return tableBody ? Array.from(tableBody.querySelectorAll('tr.rekap-row')) : [];
        }

        function resolveTingkatBadgeClass(tingkat) {
            const lower = String(tingkat || '').trim().toLowerCase();
            if (lower.includes('internasional')) {
                return 'bg-[#EDE9FE] text-[#5B21B6] border border-solid border-[#DDD6FE]';
            }
            if (lower.includes('nasional')) {
                return 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]';
            }
            if (lower.includes('regional')) {
                return 'bg-[#CCFBF1] text-[#0F766E] border border-solid border-[#99F6E4]';
            }
            return 'bg-[#F1F5F9] text-[#475569] border border-solid border-[#E2E8F0]';
        }

        function renderCrossFilterBar() {
            if (!crossFilterBar || !crossFilterPills) return;
            const entries = Object.entries(activeCrossFilters).filter(([, val]) => Boolean(val));
            crossFilterPills.replaceChildren();
            if (!entries.length) {
                crossFilterBar.classList.add('hidden');
                crossFilterBar.classList.remove('flex');
                return;
            }
            crossFilterBar.classList.remove('hidden');
            crossFilterBar.classList.add('flex');
            entries.forEach(function ([key, val]) {
                const label = key === 'tingkat' ? 'Tingkat' : 'Kategori';
                const colorCls = key === 'tingkat'
                    ? resolveTingkatBadgeClass(val)
                    : 'bg-[#EDE9FE] text-[#5B21B6] border border-solid border-[#DDD6FE]';
                const pillBtn = document.createElement('button');
                pillBtn.type = 'button';
                pillBtn.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full ' + colorCls + ' font-bold text-[0.72rem] cursor-pointer hover:opacity-80 focus-visible:outline-2 focus-visible:outline-[#2563EB]';
                pillBtn.textContent = label + ': ' + val + ' ';
                const closeIcon = document.createElement('i');
                closeIcon.className = 'bi bi-x';
                pillBtn.appendChild(closeIcon);
                pillBtn.addEventListener('click', function () {
                    activeCrossFilters[key] = null;
                    applyRekapTableState();
                });
                crossFilterPills.appendChild(pillBtn);
            });
        }

        function applyRekapTableState() {
            const rows = getRekapRows();
            if (!tableBody) return;

            const tingkatFilterVal = activeCrossFilters.tingkat ? activeCrossFilters.tingkat.toLowerCase() : null;
            const kategoriFilterVal = activeCrossFilters.kategori ? activeCrossFilters.kategori.toLowerCase() : null;

            const sortedRows = rows.slice().sort(function (a, b) {
                const col = sortState.col;
                const key = 'sort' + col.charAt(0).toUpperCase() + col.slice(1);
                const valA = a.dataset[key] || '';
                const valB = b.dataset[key] || '';
                const cmp = valA.localeCompare(valB, 'id', { numeric: true });
                return sortState.dir === 'asc' ? cmp : -cmp;
            });
            sortedRows.forEach(function (row) {
                tableBody.insertBefore(row, clientEmptyRow || null);
            });

            let visibleCount = 0;
            sortedRows.forEach(function (row) {
                const matchTingkat = !tingkatFilterVal || (row.dataset.tingkat || '') === tingkatFilterVal;
                const matchKategori = !kategoriFilterVal || (row.dataset.kategori || '') === kategoriFilterVal;
                const isMatch = matchTingkat && matchKategori;
                row.classList.toggle('hidden', !isMatch);
                if (isMatch) visibleCount++;
            });

            if (clientEmptyRow) {
                if (rows.length > 0 && visibleCount === 0) {
                    clientEmptyRow.classList.remove('hidden');
                } else {
                    clientEmptyRow.classList.add('hidden');
                }
            }

            renderCrossFilterBar();
        }

        function toggleTableCrossFilter(type, value) {
            if (!value) return;
            activeCrossFilters[type] = (activeCrossFilters[type] === value) ? null : value;
            applyRekapTableState();
            if (rekapSection && activeCrossFilters[type]) {
                rekapSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function resetRekapClientFilters() {
            activeCrossFilters = { tingkat: null, kategori: null };
            applyRekapTableState();
        }

        if (btnClearCrossFilter) btnClearCrossFilter.addEventListener('click', resetRekapClientFilters);
        if (btnResetTableFilters) btnResetTableFilters.addEventListener('click', resetRekapClientFilters);

        document.querySelectorAll('.rekap-sort-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const col = btn.dataset.sortCol;
                if (sortState.col === col) {
                    sortState.dir = sortState.dir === 'asc' ? 'desc' : 'asc';
                } else {
                    sortState.col = col;
                    sortState.dir = col === 'tanggal' ? 'desc' : 'asc';
                }

                document.querySelectorAll('.rekap-sort-btn').forEach(function (otherBtn) {
                    const th = otherBtn.closest('th');
                    const icon = otherBtn.querySelector('i');
                    if (otherBtn === btn) {
                        otherBtn.classList.remove('text-[#64748B]');
                        otherBtn.classList.add('text-[#0F2744]');
                        if (th) th.setAttribute('aria-sort', sortState.dir === 'asc' ? 'ascending' : 'descending');
                        if (icon) {
                            icon.className = sortState.dir === 'asc'
                                ? 'bi bi-sort-up text-[0.75rem] text-[#1E40AF]'
                                : 'bi bi-sort-down text-[0.75rem] text-[#1E40AF]';
                        }
                    } else {
                        otherBtn.classList.remove('text-[#0F2744]');
                        otherBtn.classList.add('text-[#64748B]');
                        if (th) th.setAttribute('aria-sort', 'none');
                        if (icon) icon.className = 'bi bi-arrow-down-up text-[0.7rem] text-[#94A3B8]';
                    }
                });

                applyRekapTableState();
            });
        });

        // 3. Detail Modal for Rekap Table Rows
        const modal = document.getElementById('rekapDetailModal');
        const btnCloseModal = document.getElementById('btnCloseRekapModal');
        const btnFooterCloseModal = document.getElementById('btnFooterCloseRekapModal');
        let lastFocusedRow = null;

        function openRekapModal(index, triggerEl) {
            const item = rekapModalItems[index];
            if (!modal || !item) return;

            lastFocusedRow = triggerEl || document.activeElement;
            document.getElementById('rekapModalTitle').textContent = item.nama_tim || '-';
            document.getElementById('modalHasilBadge').textContent =
                item.hasil + (item.tingkat_lomba && item.tingkat_lomba !== '-' ? ' (' + item.tingkat_lomba + ')' : '');
            const ketEl = document.getElementById('modalKeteranganHasil');
            ketEl.textContent = item.keterangan_hasil || '';
            ketEl.classList.toggle('hidden', !item.keterangan_hasil);

            document.getElementById('modalBabak').textContent = item.babak || '-';
            document.getElementById('modalTanggal').textContent = item.tanggal_capaian || '-';
            document.getElementById('modalLombaNama').textContent = item.nama_lomba || '-';
            document.getElementById('modalLombaKategori').textContent = item.kategori_lomba || '-';
            document.getElementById('modalLombaTingkat').textContent = item.tingkat_lomba || '-';
            document.getElementById('modalLombaPenyelenggara').textContent = item.penyelenggara || '-';
            document.getElementById('modalTimNama').textContent = item.nama_tim || '-';
            document.getElementById('modalTimProdi').textContent = item.prodi_ketua || '-';
            document.getElementById('modalTimJumlah').textContent = (item.jumlah_anggota || 0) + ' mahasiswa';
            document.getElementById('modalDosenNama').textContent = item.nama_dosen || '-';
            document.getElementById('modalDosenNip').textContent = item.nip_dosen || '-';

            const anggotaListEl = document.getElementById('modalAnggotaList');
            const anggotaArr = Array.isArray(item.anggota_tim) ? item.anggota_tim : [];
            anggotaListEl.replaceChildren();
            if (anggotaArr.length === 0) {
                const emptyLi = document.createElement('li');
                emptyLi.className = 'px-3.5 py-3 text-[0.8rem] text-[#64748B]';
                emptyLi.textContent = 'Data detail anggota tidak tersedia.';
                anggotaListEl.appendChild(emptyLi);
            } else {
                anggotaArr.forEach(function (mhs) {
                    const isKetua = (mhs.peran || '').toLowerCase().includes('ketua');
                    const badgeCls = isKetua ? 'bg-[#DBEAFE] text-[#1E40AF]' : 'bg-[#F1F5F9] text-[#475569]';
                    const li = document.createElement('li');
                    li.className = 'px-3.5 py-2.5 flex items-center justify-between gap-2 text-[0.82rem]';

                    const left = document.createElement('div');
                    const nameDiv = document.createElement('div');
                    nameDiv.className = 'font-bold text-[#0F2744]';
                    nameDiv.textContent = mhs.nama || '-';
                    const metaDiv = document.createElement('div');
                    metaDiv.className = 'text-[0.74rem] text-[#64748B]';
                    metaDiv.textContent = (mhs.nim || '-') + ' \u2022 ' + (mhs.prodi || '-') + (mhs.angkatan ? ' (' + mhs.angkatan + ')' : '');
                    left.appendChild(nameDiv);
                    left.appendChild(metaDiv);

                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center px-2.5 py-1 rounded-full font-bold text-[0.7rem] shrink-0 ' + badgeCls;
                    badge.textContent = mhs.peran || 'Anggota';

                    li.appendChild(left);
                    li.appendChild(badge);
                    anggotaListEl.appendChild(li);
                });
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            if (btnCloseModal) btnCloseModal.focus();
        }

        function closeRekapModal() {
            if (!modal || modal.classList.contains('hidden')) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            if (lastFocusedRow && typeof lastFocusedRow.focus === 'function') {
                lastFocusedRow.focus();
            }
        }

        function bindRekapRowEvents() {
            getRekapRows().forEach(function (row) {
                row.addEventListener('click', function () {
                    openRekapModal(parseInt(row.dataset.rekapIndex || '-1', 10), row);
                });
                row.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openRekapModal(parseInt(row.dataset.rekapIndex || '-1', 10), row);
                    }
                });
            });
        }

        function computeHasilRank(hasil) {
            const lower = (hasil || '').toLowerCase();
            if (lower.includes('juara 1')) return 1;
            if (lower.includes('juara 2')) return 2;
            if (lower.includes('juara 3')) return 3;
            if (lower.includes('harapan') || lower.includes('favorit')) return 4;
            return 5;
        }

        function renderRekapTableRows(items) {
            if (!tableBody) return;
            rekapModalItems = Array.isArray(items) ? items : [];

            tableBody.querySelectorAll('tr.rekap-row, #rekapServerEmptyRow').forEach(function (el) {
                el.remove();
            });

            if (rekapModalItems.length === 0) {
                const emptyTr = document.createElement('tr');
                emptyTr.id = 'rekapServerEmptyRow';
                const emptyTd = document.createElement('td');
                emptyTd.colSpan = 4;
                emptyTd.className = 'border-0 border-b border-solid border-slate-100 text-center px-5 py-10 text-[#64748B]';
                const iconWrap = document.createElement('div');
                iconWrap.className = 'w-14 h-14 mx-auto mb-3 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem]';
                const icon = document.createElement('i');
                icon.className = 'bi bi-trophy';
                iconWrap.appendChild(icon);
                const titleDiv = document.createElement('div');
                titleDiv.className = 'text-[0.95rem] font-extrabold text-[#0F2744]';
                titleDiv.textContent = 'Belum ada data untuk filter ini.';
                const subP = document.createElement('p');
                subP.className = 'text-[0.82rem] text-[#64748B] mt-1 max-w-[360px] mx-auto';
                subP.textContent = 'Prestasi mahasiswa yang disetujui dosen pembimbing akan tampil di sini.';
                emptyTd.appendChild(iconWrap);
                emptyTd.appendChild(titleDiv);
                emptyTd.appendChild(subP);
                emptyTr.appendChild(emptyTd);
                tableBody.insertBefore(emptyTr, clientEmptyRow || null);
            } else {
                rekapModalItems.forEach(function (item, index) {
                    const tr = document.createElement('tr');
                    tr.className = 'rekap-row group cursor-pointer hover:bg-slate-50 transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-[#2563EB]';
                    tr.tabIndex = 0;
                    tr.setAttribute('role', 'button');
                    tr.setAttribute('aria-label', 'Lihat detail prestasi tim ' + (item.nama_tim || '-'));
                    tr.dataset.rekapIndex = String(index);
                    tr.dataset.tingkat = (item.tingkat_lomba || '').toLowerCase();
                    tr.dataset.kategori = (item.kategori_lomba || '').toLowerCase();
                    tr.dataset.sortTim = (item.nama_tim || '').toLowerCase();
                    tr.dataset.sortHasil = computeHasilRank(item.hasil) + '-' + (item.hasil || '').toLowerCase();
                    tr.dataset.sortDosen = (item.nama_dosen || '').toLowerCase();
                    tr.dataset.sortTanggal = item.tanggal_iso || '0000-00-00';

                    const tdCellClass = 'px-4 py-3.5 min-[481px]:px-5 min-[481px]:py-4 border-0 border-b border-solid border-slate-100 align-middle group-hover:bg-slate-50 transition-colors duration-200';

                    // Col 1: Tim & Kompetisi
                    const td1 = document.createElement('td');
                    td1.className = tdCellClass;
                    const timDiv = document.createElement('div');
                    timDiv.className = 'font-bold text-[#0F2744] group-hover:text-[#1E40AF] transition-colors duration-200';
                    timDiv.textContent = item.nama_tim || '-';
                    const lombaDiv = document.createElement('div');
                    lombaDiv.className = 'text-[0.78rem] text-[#64748B] mt-0.5';
                    lombaDiv.textContent = item.nama_lomba || '-';
                    const metaWrap = document.createElement('div');
                    metaWrap.className = 'flex items-center gap-1.5 flex-wrap mt-1.5';
                    const prodiBadge = document.createElement('span');
                    prodiBadge.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none bg-[#EFF6FF] text-[#1E40AF] border border-solid border-[#DBEAFE] text-[0.68rem]';
                    prodiBadge.textContent = item.prodi_ketua || 'JTI Polinema';
                    metaWrap.appendChild(prodiBadge);
                    if (item.tingkat_lomba && item.tingkat_lomba !== '-') {
                        const tingkatBadge = document.createElement('span');
                        tingkatBadge.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none text-[0.68rem] ' + resolveTingkatBadgeClass(item.tingkat_lomba);
                        tingkatBadge.textContent = item.tingkat_lomba;
                        metaWrap.appendChild(tingkatBadge);
                    }
                    const anggotaSpan = document.createElement('span');
                    anggotaSpan.className = 'text-[0.72rem] text-[#64748B]';
                    anggotaSpan.textContent = '\u2022 ' + (item.jumlah_anggota || 0) + ' anggota';
                    metaWrap.appendChild(anggotaSpan);
                    td1.appendChild(timDiv);
                    td1.appendChild(lombaDiv);
                    td1.appendChild(metaWrap);

                    // Col 2: Hasil Prestasi
                    const td2 = document.createElement('td');
                    td2.className = tdCellClass;
                    const hasilBadge = document.createElement('div');
                    hasilBadge.className = 'inline-flex items-center gap-1 rounded-full font-bold leading-none bg-[#FEF3C7] text-[#92400E] border border-solid border-[#FDE68A] text-[0.78rem] px-2.5 py-1.5';
                    const awardIcon = document.createElement('i');
                    awardIcon.className = 'bi bi-award-fill';
                    hasilBadge.appendChild(awardIcon);
                    hasilBadge.appendChild(document.createTextNode(' ' + (item.hasil || '-') + (item.tingkat_lomba ? ' ' + item.tingkat_lomba : '')));
                    td2.appendChild(hasilBadge);
                    if (item.keterangan_hasil) {
                        const ketDiv = document.createElement('div');
                        ketDiv.className = 'text-[0.74rem] text-[#0F2744] font-semibold mt-1';
                        ketDiv.textContent = item.keterangan_hasil;
                        td2.appendChild(ketDiv);
                    }
                    const babakDiv = document.createElement('div');
                    babakDiv.className = 'text-[0.72rem] text-[#64748B] mt-[3px]';
                    babakDiv.textContent = 'Babak: ' + (item.babak || '-');
                    td2.appendChild(babakDiv);

                    // Col 3: Dosen Pembimbing
                    const td3 = document.createElement('td');
                    td3.className = tdCellClass;
                    const dosenDiv = document.createElement('div');
                    dosenDiv.className = 'font-semibold text-[0.85rem] text-[#0F172A]';
                    dosenDiv.textContent = item.nama_dosen || '-';
                    const nipDiv = document.createElement('div');
                    nipDiv.className = 'text-[0.72rem] text-[#64748B]';
                    nipDiv.textContent = 'NIP: ' + (item.nip_dosen || '-');
                    td3.appendChild(dosenDiv);
                    td3.appendChild(nipDiv);

                    // Col 4: Tanggal
                    const td4 = document.createElement('td');
                    td4.className = tdCellClass + ' text-[0.8rem] text-[#64748B] whitespace-nowrap';
                    const tglDiv = document.createElement('div');
                    tglDiv.textContent = item.tanggal_capaian || '-';
                    const detailDiv = document.createElement('div');
                    detailDiv.className = 'text-[0.72rem] text-[#1E40AF] font-semibold mt-0.5 opacity-85 group-hover:opacity-100';
                    detailDiv.textContent = 'Detail ';
                    const chevronIcon = document.createElement('i');
                    chevronIcon.className = 'bi bi-chevron-right text-[0.65rem]';
                    detailDiv.appendChild(chevronIcon);
                    td4.appendChild(tglDiv);
                    td4.appendChild(detailDiv);

                    tr.appendChild(td1);
                    tr.appendChild(td2);
                    tr.appendChild(td3);
                    tr.appendChild(td4);
                    tableBody.insertBefore(tr, clientEmptyRow || null);
                });
            }

            bindRekapRowEvents();
            activeCrossFilters = { tingkat: null, kategori: null };
            applyRekapTableState();
        }

        bindRekapRowEvents();
        applyRekapTableState();

        if (btnCloseModal) btnCloseModal.addEventListener('click', closeRekapModal);
        if (btnFooterCloseModal) btnFooterCloseModal.addEventListener('click', closeRekapModal);
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeRekapModal();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeRekapModal();
        });

        // 4. Quick Filter Monitoring Progres Babak
        const babakButtons = document.querySelectorAll('.babak-filter-btn');
        const babakMonitoringList = document.getElementById('babakMonitoringList');
        const babakSkeletonList = document.getElementById('babakSkeletonList');
        const babakEmptyEl = document.getElementById('babakClientEmpty');
        let activeBabakFilter = 'semua';

        function applyBabakQuickFilter(targetBabak) {
            activeBabakFilter = targetBabak || 'semua';
            babakButtons.forEach(function (b) {
                const active = (b.dataset.babakFilter || 'semua') === activeBabakFilter;
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.className = active
                    ? 'babak-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-solid border-[#1E40AF] bg-[#1E40AF] text-white text-[0.74rem] font-bold cursor-pointer shadow-[0_2px_6px_rgba(30,64,175,0.2)] transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]'
                    : 'babak-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-solid border-[#E2E8F0] bg-white text-[#475569] text-[0.74rem] font-bold cursor-pointer transition-all duration-200 hover:border-[#BFDBFE] hover:bg-[#EFF6FF] hover:text-[#1E40AF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]';
            });

            const items = babakMonitoringList ? babakMonitoringList.querySelectorAll('.babak-item') : [];
            let visibleCount = 0;
            items.forEach(function (item) {
                const match = activeBabakFilter === 'semua' || (item.dataset.babak || '') === activeBabakFilter;
                item.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });

            if (babakEmptyEl && items.length > 0) {
                babakEmptyEl.classList.toggle('hidden', visibleCount > 0);
            }
        }

        function getBabakBadgeClass(babakLower) {
            if (babakLower === 'penyisihan') return 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]';
            if (babakLower === 'semifinal') return 'bg-[#EDE9FE] text-[#5B21B6] border border-solid border-[#DDD6FE]';
            if (babakLower === 'final') return 'bg-[#FEF3C7] text-[#92400E] border border-solid border-[#FDE68A]';
            return 'bg-[#F1F5F9] text-[#475569] border border-solid border-[#E2E8F0]';
        }

        function getBabakItemContainerClass(hasilTeks) {
            const lower = (hasilTeks || '').toLowerCase();
            if (lower.includes('juara') || lower.includes('harapan') || lower.includes('favorit') || lower.includes('penghargaan')) {
                return 'bg-[#FFFBEB] border-[#FDE68A] border-l-[#F59E0B]';
            }
            if (lower.includes('tidak lolos') || lower.includes('gugur')) {
                return 'bg-[#FEF2F2] border-[#FECACA] border-l-[#EF4444]';
            }
            if (lower.includes('lolos') || lower.includes('disetujui')) {
                return 'bg-[#F0FDF4] border-[#BBF7D0] border-l-[#10B981]';
            }
            if (lower.includes('finalis')) {
                return 'bg-[#EFF6FF] border-[#BFDBFE] border-l-[#1E40AF]';
            }
            return 'bg-[#F8FAFC] border-[#E2E8F0] border-l-[#0D9488]';
        }

        function getStatusBadgeClass(hasilTeks) {
            const lower = (hasilTeks || '').toLowerCase();
            if (lower.includes('juara') || lower.includes('harapan') || lower.includes('favorit') || lower.includes('penghargaan')) {
                return 'bg-[#FEF3C7] text-[#92400E] border border-solid border-[#FDE68A]';
            }
            if (lower.includes('tidak lolos') || lower.includes('gugur')) {
                return 'bg-[#FEE2E2] text-[#991B1B] border border-solid border-[#FECACA]';
            }
            if (lower.includes('lolos') || lower.includes('disetujui')) {
                return 'bg-[#D1FAE5] text-[#065F46] border border-solid border-[#A7F3D0]';
            }
            if (lower.includes('finalis')) {
                return 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]';
            }
            return 'bg-[#CCFBF1] text-[#0F766E] border border-solid border-[#99F6E4]';
        }

        function renderBabakMonitoring(items) {
            if (!babakMonitoringList) return;
            const list = Array.isArray(items) ? items : [];

            const countBadge = document.getElementById('monitoringCountBadge');
            if (countBadge) countBadge.textContent = list.length + ' Laporan';

            const cSemua = document.getElementById('babakCountSemua');
            const cPeny = document.getElementById('babakCountPenyisihan');
            const cSemi = document.getElementById('babakCountSemifinal');
            const cFin = document.getElementById('babakCountFinal');
            if (cSemua) cSemua.textContent = '(' + list.length + ')';
            if (cPeny) cPeny.textContent = '(' + list.filter(i => (i.babak || '').toLowerCase() === 'penyisihan').length + ')';
            if (cSemi) cSemi.textContent = '(' + list.filter(i => (i.babak || '').toLowerCase() === 'semifinal').length + ')';
            if (cFin) cFin.textContent = '(' + list.filter(i => (i.babak || '').toLowerCase() === 'final').length + ')';

            Array.from(babakMonitoringList.children).forEach(function (child) {
                if (child.id !== 'babakClientEmpty') child.remove();
            });

            if (list.length === 0) {
                const emptyBox = document.createElement('div');
                emptyBox.className = 'text-center px-5 py-10 text-[#64748B]';
                const iconWrap = document.createElement('div');
                iconWrap.className = 'w-14 h-14 mx-auto mb-3 rounded-full bg-[#F1F5F9] text-[#64748B] flex items-center justify-center text-[1.45rem]';
                const icon = document.createElement('i');
                icon.className = 'bi bi-activity';
                iconWrap.appendChild(icon);
                const titleDiv = document.createElement('div');
                titleDiv.className = 'text-[0.95rem] font-extrabold text-[#0F2744]';
                titleDiv.textContent = 'Belum ada data untuk filter ini.';
                const subP = document.createElement('p');
                subP.className = 'text-[0.82rem] text-[#64748B] mt-1';
                subP.textContent = 'Progres babak tim bimbingan akan tampil di sini.';
                emptyBox.appendChild(iconWrap);
                emptyBox.appendChild(titleDiv);
                emptyBox.appendChild(subP);
                babakMonitoringList.insertBefore(emptyBox, babakEmptyEl || null);
                if (babakEmptyEl) babakEmptyEl.classList.add('hidden');
            } else {
                list.forEach(function (prog) {
                    const babakLower = (prog.babak || '').trim().toLowerCase();
                    const itemEl = document.createElement('div');
                    itemEl.dataset.babak = babakLower;
                    itemEl.className = 'babak-item shrink-0 border border-solid border-l-4 ' + getBabakItemContainerClass(prog.hasil_akhir) + ' rounded-[10px] px-4 py-3.5 flex flex-col min-[481px]:flex-row min-[481px]:items-center justify-between gap-2.5 min-[481px]:gap-[15px] transition-all duration-200 hover:-translate-y-px hover:shadow-[0_4px_6px_-1px_rgba(0,0,0,0.07),0_2px_4px_-1px_rgba(0,0,0,0.04)]';

                    const leftDiv = document.createElement('div');
                    const topRow = document.createElement('div');
                    topRow.className = 'flex items-center gap-2 flex-wrap';
                    const timStrong = document.createElement('strong');
                    timStrong.className = 'text-[#0F2744] text-[0.9rem]';
                    timStrong.textContent = prog.nama_tim || '-';
                    const babakBadge = document.createElement('span');
                    babakBadge.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none text-[0.7rem] ' + getBabakBadgeClass(babakLower);
                    babakBadge.textContent = prog.babak || '-';
                    topRow.appendChild(timStrong);
                    topRow.appendChild(babakBadge);

                    const lombaRow = document.createElement('div');
                    lombaRow.className = 'text-[0.78rem] text-[#64748B] mt-1';
                    const flagIcon = document.createElement('i');
                    flagIcon.className = 'bi bi-flag-fill text-[#F59E0B]';
                    lombaRow.appendChild(flagIcon);
                    lombaRow.appendChild(document.createTextNode(' ' + (prog.nama_lomba || '-')));

                    const dosenRow = document.createElement('div');
                    dosenRow.className = 'text-[0.75rem] text-[#64748B] mt-0.5';
                    dosenRow.textContent = 'Pembimbing: ' + (prog.nama_dosen || '-');

                    leftDiv.appendChild(topRow);
                    leftDiv.appendChild(lombaRow);
                    leftDiv.appendChild(dosenRow);

                    const rightDiv = document.createElement('div');
                    rightDiv.className = 'w-full min-[481px]:w-auto flex min-[481px]:block justify-between items-center text-left min-[481px]:text-right shrink-0';
                    const statusBadge = document.createElement('span');
                    statusBadge.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[0.74rem] font-bold leading-none ' + getStatusBadgeClass(prog.hasil_akhir);
                    statusBadge.textContent = prog.hasil_akhir || 'Berlangsung';
                    const tglDiv = document.createElement('div');
                    tglDiv.className = 'text-[0.72rem] text-[#64748B] min-[481px]:mt-1.5';
                    tglDiv.textContent = prog.tanggal_update || '-';

                    rightDiv.appendChild(statusBadge);
                    rightDiv.appendChild(tglDiv);

                    itemEl.appendChild(leftDiv);
                    itemEl.appendChild(rightDiv);
                    babakMonitoringList.insertBefore(itemEl, babakEmptyEl || null);
                });
            }

            applyBabakQuickFilter(activeBabakFilter);
        }

        babakButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyBabakQuickFilter(btn.dataset.babakFilter);
            });
        });

        // 5. Chart.js Instances & Dynamic Rendering
        const chartPayloadEl = document.getElementById('analitik-chart-data');
        const initialChartPayload = chartPayloadEl ? JSON.parse(chartPayloadEl.textContent || '{}') : {};
        const chartInstances = { prodi: null, tingkat: null, angkatan: null, kategori: null };

        function formatPct(value, total) {
            if (!total || total <= 0) return '0%';
            return ((value / total) * 100).toFixed(1).replace(/\.0$/, '') + '%';
        }

        function toggleChartEmptyState(canvasId, emptyId, hasData) {
            const canvas = document.getElementById(canvasId);
            const empty = document.getElementById(emptyId);
            if (canvas) canvas.classList.toggle('hidden', !hasData);
            if (empty) {
                empty.classList.toggle('hidden', hasData);
                empty.classList.toggle('flex', !hasData);
            }
            return hasData ? canvas : null;
        }

        function renderAllCharts(payload) {
            const baseAnimation = prefersReducedMotion ? { duration: 0 } : { duration: 750, easing: 'easeOutQuart' };

            // Destroy existing instances cleanly
            Object.keys(chartInstances).forEach(function (key) {
                if (chartInstances[key]) {
                    chartInstances[key].destroy();
                    chartInstances[key] = null;
                }
            });

            // Chart 1: Prodi
            const prodiLabels = ['D-IV Sistem Informasi Bisnis', 'D-IV Teknik Informatika'];
            const prodiJuaraData = payload.prodiJuaraData || [0, 0];
            const prodiTimData = payload.prodiTimData || [0, 0];
            const hasProdiData = prodiJuaraData.concat(prodiTimData).reduce((a, b) => a + Number(b || 0), 0) > 0;
            const prodiCanvas = toggleChartEmptyState('chartProdi', 'emptyProdi', hasProdiData);
            if (prodiCanvas) {
                chartInstances.prodi = new Chart(prodiCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: prodiLabels,
                        datasets: [
                            { label: 'Mahasiswa Berkompetisi', data: prodiTimData, backgroundColor: '#3B82F6', borderRadius: 6 },
                            { label: 'Mahasiswa Berprestasi', data: prodiJuaraData, backgroundColor: '#F59E0B', borderRadius: 6 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: baseAnimation,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                onHover: function (e) { e.native.target.style.cursor = 'pointer'; },
                                onLeave: function (e) { e.native.target.style.cursor = 'default'; },
                                labels: { font: { family: 'Plus Jakarta Sans', weight: '600', size: 12 }, usePointStyle: true }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        const dsTotal = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const val = context.parsed.y || 0;
                                        return ' ' + context.dataset.label + ': ' + val + ' mhs (' + formatPct(val, dsTotal) + ')';
                                    }
                                }
                            }
                        },
                        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                    }
                });
            }

            // Chart 2: Tingkat Lomba (Doughnut - Click Slice Filters Table)
            const tingkatLabels = payload.tingkatLabels || [];
            const tingkatData = payload.tingkatData || [];
            const hasTingkatData = tingkatData.reduce((a, b) => a + Number(b || 0), 0) > 0;
            const tingkatCanvas = toggleChartEmptyState('chartTingkat', 'emptyTingkat', hasTingkatData);
            if (tingkatCanvas) {
                chartInstances.tingkat = new Chart(tingkatCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: tingkatLabels,
                        datasets: [{
                            data: tingkatData,
                            backgroundColor: ['#1E40AF', '#10B981', '#F59E0B', '#6366F1', '#0D9488'],
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: baseAnimation,
                        onHover: function (event, elements) {
                            event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                        },
                        onClick: function (event, elements) {
                            if (!elements.length) return;
                            const idx = elements[0].index;
                            toggleTableCrossFilter('tingkat', tingkatLabels[idx]);
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom',
                                onHover: function (e) { e.native.target.style.cursor = 'pointer'; },
                                onLeave: function (e) { e.native.target.style.cursor = 'default'; },
                                labels: { font: { family: 'Plus Jakarta Sans', weight: '600' }, usePointStyle: true }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const val = context.parsed || 0;
                                        return ' ' + context.label + ': ' + val + ' lomba (' + formatPct(val, total) + ')';
                                    }
                                }
                            }
                        },
                        cutout: '65%'
                    }
                });
            }

            // Chart 3: Angkatan - Paling Sering Juara
            const angkatanLabels = payload.angkatanLabels || [];
            const angkatanData = payload.angkatanData || [];
            const hasAngkatanData = angkatanData.reduce((a, b) => a + Number(b || 0), 0) > 0;
            const angkatanCanvas = toggleChartEmptyState('chartAngkatan', 'emptyAngkatan', hasAngkatanData);
            if (angkatanCanvas) {
                chartInstances.angkatan = new Chart(angkatanCanvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: angkatanLabels,
                        datasets: [{
                            label: 'Prestasi Juara Diraih',
                            data: angkatanData,
                            borderColor: '#10B981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            tension: 0.38,
                            fill: true,
                            pointRadius: 6,
                            pointHoverRadius: 8,
                            pointBackgroundColor: '#10B981',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: baseAnimation,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                onHover: function (e) { e.native.target.style.cursor = 'pointer'; },
                                onLeave: function (e) { e.native.target.style.cursor = 'default'; },
                                labels: { font: { family: 'Plus Jakarta Sans', weight: '600', size: 12 }, usePointStyle: true }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const val = context.parsed.y || 0;
                                        return ' ' + val + ' Prestasi Juara (' + formatPct(val, total) + ')';
                                    }
                                }
                            }
                        },
                        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                    }
                });
            }

            // Chart 4: Kategori Lomba
            const katLabels = payload.katLabels || [];
            const katData = payload.katData || [];
            const hasKatData = katData.reduce((a, b) => a + Number(b || 0), 0) > 0;
            const katPalette = ['#1E40AF', '#0D9488', '#F59E0B', '#6D28D9', '#2563EB', '#10B981', '#D97706', '#4F46E5', '#0F766E', '#3B82F6'];
            const katColors = katLabels.map((_, idx) => katPalette[idx % katPalette.length]);
            const katCanvas = toggleChartEmptyState('chartKategori', 'emptyKategori', hasKatData);
            if (katCanvas) {
                chartInstances.kategori = new Chart(katCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: katLabels,
                        datasets: [{
                            label: 'Jumlah Kompetisi',
                            data: katData,
                            backgroundColor: katColors,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: baseAnimation,
                        onHover: function (event, elements) {
                            event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                        },
                        onClick: function (event, elements) {
                            if (!elements.length) return;
                            const idx = elements[0].index;
                            toggleTableCrossFilter('kategori', katLabels[idx]);
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom',
                                onHover: function (e) { e.native.target.style.cursor = 'pointer'; },
                                onLeave: function (e) { e.native.target.style.cursor = 'default'; },
                                onClick: function (e, legendItem, legend) {
                                    legend.chart.toggleDataVisibility(legendItem.index);
                                    legend.chart.update();
                                },
                                labels: {
                                    font: { family: 'Plus Jakarta Sans', weight: '600', size: 11 },
                                    boxWidth: 10,
                                    usePointStyle: true,
                                    generateLabels: function (chart) {
                                        return (chart.data.labels || []).map(function (label, idx) {
                                            return {
                                                text: label,
                                                fillStyle: katColors[idx],
                                                strokeStyle: katColors[idx],
                                                hidden: !chart.getDataVisibility(idx),
                                                index: idx
                                            };
                                        });
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const val = context.parsed.x || 0;
                                        return ' ' + context.label + ': ' + val + ' lomba (' + formatPct(val, total) + ')';
                                    }
                                }
                            }
                        },
                        scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
                    }
                });
            }
        }

        renderAllCharts(initialChartPayload);

        // 6. AJAX Global Filtering + Skeleton Loading
        let activeFetchController = null;

        function setSkeletonLoading(isLoading) {
            document.querySelectorAll('.kpi-value-wrap').forEach(function (el) {
                el.classList.toggle('hidden', isLoading);
            });
            document.querySelectorAll('.kpi-skeleton').forEach(function (el) {
                el.classList.toggle('hidden', !isLoading);
            });
            document.querySelectorAll('.chart-skeleton').forEach(function (el) {
                el.classList.toggle('hidden', !isLoading);
                el.classList.toggle('flex', isLoading);
            });
            if (tableBody) tableBody.classList.toggle('hidden', isLoading);
            if (skeletonTableBody) skeletonTableBody.classList.toggle('hidden', !isLoading);
            if (babakMonitoringList) babakMonitoringList.classList.toggle('hidden', isLoading);
            if (babakSkeletonList) {
                babakSkeletonList.classList.toggle('hidden', !isLoading);
                babakSkeletonList.classList.toggle('flex', isLoading);
            }
            if (globalFilterForm) {
                globalFilterForm.setAttribute('aria-busy', isLoading ? 'true' : 'false');
            }
        }

        function updateActiveFilterBadges(filters) {
            const tahun = (filters && filters.tahun) || 'semua';
            const prodi = (filters && filters.prodi) || 'semua';
            const tingkat = (filters && filters.tingkat) || 'semua';
            const isActive = tahun !== 'semua' || prodi !== 'semua' || tingkat !== 'semua';

            if (btnResetGlobalFilter) {
                btnResetGlobalFilter.classList.toggle('border-[#FECACA]', isActive);
                btnResetGlobalFilter.classList.toggle('bg-[#FEF2F2]', isActive);
                btnResetGlobalFilter.classList.toggle('text-[#991B1B]', isActive);
                btnResetGlobalFilter.classList.toggle('hover:bg-[#FEE2E2]', isActive);
                btnResetGlobalFilter.classList.toggle('border-[#E2E8F0]', !isActive);
                btnResetGlobalFilter.classList.toggle('bg-[#F1F5F9]', !isActive);
                btnResetGlobalFilter.classList.toggle('text-[#0F172A]', !isActive);
                btnResetGlobalFilter.classList.toggle('hover:bg-[#E2E8F0]', !isActive);
            }

            if (!activeFilterBadgesWrap || !activeFilterBadgesList) return;
            activeFilterBadgesList.replaceChildren();
            if (!isActive) {
                activeFilterBadgesWrap.classList.add('hidden');
                activeFilterBadgesWrap.classList.remove('flex');
                return;
            }

            activeFilterBadgesWrap.classList.remove('hidden');
            activeFilterBadgesWrap.classList.add('flex');

            const badgeDefs = [
                { key: 'tahun', val: tahun, label: 'Tahun: ' + tahun, cls: 'bg-[#DBEAFE] text-[#1E40AF] border border-solid border-[#BFDBFE]' },
                { key: 'prodi', val: prodi, label: 'Prodi: ' + prodi, cls: 'bg-[#CCFBF1] text-[#0F766E] border border-solid border-[#99F6E4]' },
                { key: 'tingkat', val: tingkat, label: 'Tingkat: ' + tingkat, cls: resolveTingkatBadgeClass(tingkat) },
            ];
            badgeDefs.forEach(function (def) {
                if (def.val === 'semua') return;
                const span = document.createElement('span');
                span.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold leading-none ' + def.cls;
                span.textContent = def.label;
                activeFilterBadgesList.appendChild(span);
            });
        }

        function applyDashboardJson(data) {
            if (!data) return;

            // Update KPIs
            const kpi = data.kpi || {};
            const kpiMap = [
                ['kpiTotalPrestasi', kpi.totalPrestasi],
                ['kpiTotalTim', kpi.totalTim],
                ['kpiLombaAktif', kpi.lombaAktif],
                ['kpiTotalLomba', kpi.totalLomba],
                ['kpiTotalMahasiswa', kpi.totalMahasiswaAktif],
                ['kpiTotalDosen', kpi.totalDosenAktif],
            ];
            kpiMap.forEach(function ([id, val]) {
                const el = document.getElementById(id);
                if (el) {
                    const num = Number(val || 0);
                    el.dataset.countup = String(num);
                    el.textContent = String(num);
                }
            });

            // Update Angkatan Terbaik badge
            const badgeWrap = document.getElementById('angkatanTerbaikBadge');
            const badgeText = document.getElementById('angkatanTerbaikText');
            const terbaik = data.charts ? data.charts.angkatanTerbaik : null;
            if (badgeWrap && badgeText) {
                if (terbaik && terbaik.total_juara > 0) {
                    badgeText.textContent = 'Terbanyak: Angkatan ' + terbaik.angkatan + ' (' + terbaik.total_juara + ' Juara)';
                    badgeWrap.classList.remove('hidden');
                    badgeWrap.classList.add('inline-flex');
                } else {
                    badgeWrap.classList.add('hidden');
                    badgeWrap.classList.remove('inline-flex');
                }
            }

            updateActiveFilterBadges(data.filters);
            renderAllCharts(data.charts || {});
            renderRekapTableRows(data.daftarJuara || []);
            renderBabakMonitoring(data.babakMonitoring || []);
        }

        function buildFilterUrl(tahun, prodi, tingkat) {
            const baseUrl = new URL(globalFilterForm ? globalFilterForm.action : window.location.pathname, window.location.origin);
            if (tahun && tahun !== 'semua') baseUrl.searchParams.set('tahun', tahun);
            if (prodi && prodi !== 'semua') baseUrl.searchParams.set('prodi', prodi);
            if (tingkat && tingkat !== 'semua') baseUrl.searchParams.set('tingkat', tingkat);
            return baseUrl;
        }

        function fetchFilteredDashboard(tahun, prodi, tingkat, pushHistory) {
            const targetUrl = buildFilterUrl(tahun, prodi, tingkat);
            const fetchUrl = new URL(targetUrl.toString());
            fetchUrl.searchParams.set('format', 'json');

            if (activeFetchController) {
                activeFetchController.abort();
            }
            activeFetchController = new AbortController();

            setSkeletonLoading(true);

            fetch(fetchUrl.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: activeFetchController.signal
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    if (pushHistory) {
                        window.history.pushState({ tahun, prodi, tingkat }, '', targetUrl.toString());
                    }
                    setSkeletonLoading(false);
                    applyDashboardJson(data);
                    runCountUpAnimations();
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.href = targetUrl.toString();
                });
        }

        if (globalFilterForm) {
            globalFilterForm.addEventListener('submit', function (e) {
                e.preventDefault();
                fetchFilteredDashboard(
                    filterTahunEl ? filterTahunEl.value : 'semua',
                    filterProdiEl ? filterProdiEl.value : 'semua',
                    filterTingkatEl ? filterTingkatEl.value : 'semua',
                    true
                );
            });

            globalFilterForm.querySelectorAll('select').forEach(function (selectEl) {
                selectEl.addEventListener('change', function () {
                    fetchFilteredDashboard(
                        filterTahunEl ? filterTahunEl.value : 'semua',
                        filterProdiEl ? filterProdiEl.value : 'semua',
                        filterTingkatEl ? filterTingkatEl.value : 'semua',
                        true
                    );
                });
            });
        }

        if (btnResetGlobalFilter) {
            btnResetGlobalFilter.addEventListener('click', function (e) {
                e.preventDefault();
                if (filterTahunEl) filterTahunEl.value = 'semua';
                if (filterProdiEl) filterProdiEl.value = 'semua';
                if (filterTingkatEl) filterTingkatEl.value = 'semua';
                fetchFilteredDashboard('semua', 'semua', 'semua', true);
            });
        }

        window.addEventListener('popstate', function () {
            const params = new URLSearchParams(window.location.search);
            const t = params.get('tahun') || 'semua';
            const p = params.get('prodi') || 'semua';
            const g = params.get('tingkat') || 'semua';
            if (filterTahunEl) filterTahunEl.value = t;
            if (filterProdiEl) filterProdiEl.value = p;
            if (filterTingkatEl) filterTingkatEl.value = g;
            fetchFilteredDashboard(t, p, g, false);
        });
    });
</script>
@endpush
