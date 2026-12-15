<footer class="w-full mt-auto relative bg-[linear-gradient(135deg,#0F2744_0%,#142F5B_50%,#1E3A8A_100%)] text-slate-300 border-t border-white/12 pt-12 pb-6 text-[0.88rem]">
    <div class="w-full max-w-[1280px] mx-auto px-5 max-[480px]:px-3.5">
        <!-- 3-Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-[2fr_1fr_1.15fr] gap-7 lg:gap-10 pb-8">
            <!-- Kolom 1 – Identitas Sistem -->
            <div>
                <a href="{{ route('dashboard.analitik') }}" class="inline-flex items-center gap-2.5 text-white text-[1.25rem] font-extrabold tracking-[-0.5px] no-underline hover:opacity-95 transition-opacity mb-3">
                    <img src="{{ asset('images/logo-ruanglombajti.png') }}"
                         alt="Logo RuangLombaJTI"
                         class="w-8 h-8 object-contain drop-shadow-[0_0_8px_rgba(96,165,250,0.45)]">
                    <span>RuangLomba<span class="text-[#60A5FA]">JTI</span></span>
                </a>
                <p class="text-xs sm:text-sm text-white/80 leading-relaxed max-w-lg mt-2 mb-0">
                    Sistem Informasi Pengelolaan Lomba, Pembentukan Tim, dan Pembimbingan serta Monitoring Progres Lomba Mahasiswa Jurusan Teknologi Informasi Politeknik Negeri Malang.
                </p>
            </div>

            <!-- Kolom 2 – Navigasi Sistem -->
            <div>
                <h4 class="text-[0.82rem] font-bold uppercase tracking-[0.05em] text-white mb-3.5">
                    Navigasi Sistem
                </h4>
                <ul class="flex flex-col gap-2.5 list-none p-0 m-0">
                    <li>
                        <a href="{{ route('dashboard.analitik') }}" class="text-slate-300 hover:text-white hover:translate-x-[3px] inline-flex items-center gap-2 text-[0.86rem] transition-all duration-200 no-underline">
                            <i class="bi bi-chevron-right text-[11px] text-blue-300"></i>
                            <span>Dashboard Analitik</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('login') }}" class="text-slate-300 hover:text-white hover:translate-x-[3px] inline-flex items-center gap-2 text-[0.86rem] transition-all duration-200 no-underline">
                            <i class="bi bi-chevron-right text-[11px] text-blue-300"></i>
                            <span>Masuk Sistem</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('register') }}" class="text-slate-300 hover:text-white hover:translate-x-[3px] inline-flex items-center gap-2 text-[0.86rem] transition-all duration-200 no-underline">
                            <i class="bi bi-chevron-right text-[11px] text-blue-300"></i>
                            <span>Pendaftaran Akun</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Kolom 3 – Informasi -->
            <div>
                <h4 class="text-[0.82rem] font-bold uppercase tracking-[0.05em] text-white mb-3.5">
                    Informasi
                </h4>
                <div class="space-y-1.5 text-[0.86rem] leading-[1.6]">
                    <p class="font-semibold text-white m-0">
                        Jurusan Teknologi Informasi
                    </p>
                    <p class="text-white/85 m-0">
                        Politeknik Negeri Malang
                    </p>
                    <div class="flex items-start gap-2 pt-1 text-xs text-white/80 leading-normal">
                        <i class="bi bi-geo-alt text-blue-400 mt-0.5 shrink-0"></i>
                        <span>Gedung Sipil &amp; JTI Polinema, Jl. Soekarno-Hatta No. 9, Malang.</span>
                    </div>

                    <!-- Tautan Resmi Terverifikasi -->
                    <div class="pt-2 flex flex-col gap-1.5">
                        <a href="https://www.polinema.ac.id" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-slate-300 hover:text-white text-[0.82rem] transition-colors duration-200 no-underline"
                           title="Buka Website Resmi Politeknik Negeri Malang">
                            <i class="bi bi-globe2 text-blue-300 text-[11px]"></i>
                            <span>Website Polinema</span>
                            <i class="bi bi-box-arrow-up-right text-[10px] text-blue-300/80 ml-0.5"></i>
                        </a>
                        <a href="https://jti.polinema.ac.id" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-slate-300 hover:text-white text-[0.82rem] transition-colors duration-200 no-underline"
                           title="Buka Website Resmi Jurusan Teknologi Informasi Polinema">
                            <i class="bi bi-link-45deg text-blue-300 text-[13px]"></i>
                            <span>Website JTI Polinema</span>
                            <i class="bi bi-box-arrow-up-right text-[10px] text-blue-300/80 ml-0.5"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian Copyright -->
        <div class="border-t border-white/10 pt-5 mt-2 flex flex-col min-[481px]:flex-row items-center justify-between gap-2 text-[0.8rem] text-white/70 text-center min-[481px]:text-left">
            <div>
                &copy; 2026 RuangLombaJTI &middot; Politeknik Negeri Malang. All rights reserved.
            </div>
            <div class="text-[11px] text-white/60">
                Jurusan Teknologi Informasi &middot; Polinema
            </div>
        </div>
    </div>
</footer>
