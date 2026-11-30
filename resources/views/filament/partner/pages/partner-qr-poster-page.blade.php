<x-filament-panels::page>
    <div x-data="qrPosterManager({
        code: '{{ $selectedCode }}',
        qrUrl: '{{ $qrUrl }}',
        partnerName: '{{ addslashes($partner?->name ?? 'ScoreBox Partner') }}',
        partnerLogo: '{{ $partner?->logo_full_url ?? '' }}',
        partnerWeb: '{{ addslashes($partner?->website ?? '') }}',
        partnerInstagram: '{{ addslashes($partner?->instagram ?? '') }}'
    })" x-init="init()" class="space-y-6">

        {{-- Barra de Herramientas y Controles (No imprimible) --}}
        <div class="print:hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-sparkles" class="w-5 h-5 text-primary-600" />
                        Materiales de Difusión y Código QR
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Genera y descarga carteles listos para imprimir en tu mostrador o diseños para compartir en tus redes sociales.
                    </p>
                </div>

                {{-- Selector de Código si tiene más de 1 --}}
                @if($promoCodes->count() > 1)
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Código a difundir:</label>
                        <select wire:model.live="selectedPromoCode" class="text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-800 rounded-lg shadow-sm font-mono font-bold text-primary-600 focus:ring-primary-500 focus:border-primary-500">
                            @foreach($promoCodes as $code)
                                <option value="{{ $code->code }}">{{ $code->code }} ({{ $code->is_active ? 'Activo' : 'Inactivo' }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                {{-- Selector de Formato / Pestañas --}}
                <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-lg text-sm font-medium">
                    <button type="button" @click="activeTab = 'poster'" :class="activeTab === 'poster' ? 'bg-white dark:bg-gray-700 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'" class="px-3.5 py-1.5 rounded-md transition-all flex items-center gap-1.5">
                        <x-filament::icon icon="heroicon-o-document" class="w-4 h-4" />
                        <span>Cartel Mostrador (A4 / A5)</span>
                    </button>
                    <button type="button" @click="activeTab = 'social_story'" :class="activeTab === 'social_story' ? 'bg-white dark:bg-gray-700 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'" class="px-3.5 py-1.5 rounded-md transition-all flex items-center gap-1.5">
                        <x-filament::icon icon="heroicon-o-device-phone-mobile" class="w-4 h-4" />
                        <span>Story / Estado (9:16)</span>
                    </button>
                    <button type="button" @click="activeTab = 'social_square'" :class="activeTab === 'social_square' ? 'bg-white dark:bg-gray-700 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'" class="px-3.5 py-1.5 rounded-md transition-all flex items-center gap-1.5">
                        <x-filament::icon icon="heroicon-o-square-2-stack" class="w-4 h-4" />
                        <span>Post Cuadrado (1:1)</span>
                    </button>
                </div>

                {{-- Botones de Acción --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="copyLink()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-sm">
                        <x-filament::icon icon="heroicon-o-link" class="w-4 h-4" />
                        <span x-text="copiedLink ? '¡Enlace Copiado!' : 'Copiar Enlace Smart'"></span>
                    </button>

                    <button type="button" @click="downloadQrOnly()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-sm">
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-4 h-4" />
                        <span>Descargar Solo QR (PNG)</span>
                    </button>

                    <button type="button" x-show="activeTab === 'poster'" @click="printPoster()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-lg bg-primary-600 hover:bg-primary-700 text-white shadow-sm transition">
                        <x-filament::icon icon="heroicon-o-printer" class="w-4 h-4" />
                        <span>Imprimir Cartel</span>
                    </button>

                    <button type="button" x-show="activeTab !== 'poster'" @click="downloadSocialCard()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-lg bg-primary-600 hover:bg-primary-700 text-white shadow-sm transition">
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-4 h-4" />
                        <span>Descargar Imagen</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- VISTA 1: CARTEL IMPRIMIBLE (A4 / A5) --}}
        <div x-show="activeTab === 'poster'" class="flex justify-center">
            <div id="printable-poster" class="w-full max-w-[700px] bg-white text-gray-900 border border-gray-200 shadow-xl rounded-2xl p-8 sm:p-12 relative overflow-hidden flex flex-col justify-between" style="min-height: 960px;">
                
                {{-- Decoración sutil de fondo --}}
                <div class="absolute -top-24 -right-24 w-72 h-72 bg-sky-50 rounded-full blur-2xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-72 h-72 bg-sky-50 rounded-full blur-2xl pointer-events-none"></div>

                {{-- Header Co-Branding --}}
                <div class="relative z-10 flex items-center justify-between border-b-2 border-gray-100 pb-6 mb-8">
                    {{-- Logo o Nombre de la Entidad --}}
                    <div class="flex items-center gap-3">
                        @if($partner?->logo_full_url)
                            <img src="{{ $partner->logo_full_url }}" alt="{{ $partner->name }}" class="h-14 max-w-[180px] object-contain">
                        @else
                            <div class="px-4 py-2 bg-gray-100 rounded-xl border border-gray-200">
                                <span class="text-xl font-black text-gray-800 tracking-tight">{{ $partner?->name ?? 'ScoreBox Partner' }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="text-gray-300 font-bold text-xl px-2">✕</div>

                    {{-- Logo ScoreBox --}}
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('images/logo.png') }}" alt="ScoreBox Logo" class="w-10 h-10 rounded-xl shadow-sm">
                        <div class="text-right">
                            <div class="text-xl font-extrabold text-sky-700 leading-tight">ScoreBox</div>
                            <div class="text-[11px] font-bold text-gray-400 uppercase tracking-widest">Atril Digital</div>
                        </div>
                    </div>
                </div>

                {{-- Titular y Mensaje de Regalo --}}
                <div class="relative z-10 text-center mb-8">
                    <span class="inline-block bg-sky-100 text-sky-800 text-xs font-black px-3.5 py-1.5 rounded-full uppercase tracking-wider mb-3">
                        🎁 Invitación de Cortesía Exclusiva
                    </span>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 leading-tight tracking-tight mb-3">
                        ¡Tu atril digital profesional de regalo!
                    </h1>
                    <p class="text-base sm:text-lg text-gray-600 max-w-xl mx-auto leading-relaxed">
                        Por cortesía de <strong class="text-gray-800">{{ $partner?->name ?? 'nuestra entidad' }}</strong>, digitaliza, organiza y lleva todas tus partituras en tu tablet o smartphone.
                    </p>
                </div>

                {{-- Bloque Central: Código QR + Cupón Promocional --}}
                <div class="relative z-10 bg-gradient-to-b from-sky-50 to-white border-2 border-sky-200 rounded-2xl p-6 sm:p-8 text-center shadow-sm mb-8">
                    
                    {{-- Contenedor del QR --}}
                    <div class="flex flex-col items-center justify-center mb-6">
                        <div class="bg-white p-4 rounded-2xl border-2 border-gray-200 shadow-md inline-block">
                            <div id="posterQrCodeContainer" class="w-[200px] h-[200px] flex items-center justify-center"></div>
                        </div>
                        <p class="text-xs font-bold text-sky-800 mt-3 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-sky-600 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                            Apunta con la cámara de tu móvil para canjear tu código
                        </p>
                    </div>

                    {{-- Caja del Cupón Promocional --}}
                    <div class="bg-white border-2 border-dashed border-sky-400 rounded-xl p-4 max-w-md mx-auto shadow-sm">
                        <span class="text-[11px] font-bold text-gray-500 uppercase tracking-widest block mb-1">Tu Código Promocional:</span>
                        <span class="text-3xl sm:text-4xl font-mono font-black text-sky-700 tracking-wider block selection:bg-sky-200">{{ $selectedCode }}</span>
                    </div>

                    <div class="text-xs text-gray-400 mt-2 font-mono">
                        scorebox.pro/r/{{ $selectedCode }}
                    </div>
                </div>

                {{-- Instrucciones en 3 Pasos --}}
                <div class="relative z-10 grid grid-cols-3 gap-4 text-center border-t border-gray-100 pt-6 mb-8">
                    <div class="p-2">
                        <div class="w-7 h-7 rounded-full bg-sky-100 text-sky-700 font-black text-xs flex items-center justify-center mx-auto mb-2">1</div>
                        <h4 class="font-bold text-xs text-gray-800 mb-0.5">Escanea el QR</h4>
                        <p class="text-[11px] text-gray-500">O entra en el enlace indicado</p>
                    </div>
                    <div class="p-2">
                        <div class="w-7 h-7 rounded-full bg-sky-100 text-sky-700 font-black text-xs flex items-center justify-center mx-auto mb-2">2</div>
                        <h4 class="font-bold text-xs text-gray-800 mb-0.5">Descarga gratis</h4>
                        <p class="text-[11px] text-gray-500">Disponible en iOS y Android</p>
                    </div>
                    <div class="p-2">
                        <div class="w-7 h-7 rounded-full bg-sky-100 text-sky-700 font-black text-xs flex items-center justify-center mx-auto mb-2">3</div>
                        <h4 class="font-bold text-xs text-gray-800 mb-0.5">Pega el código</h4>
                        <p class="text-[11px] text-gray-500">En Ajustes > Canjear código</p>
                    </div>
                </div>

                {{-- Footer del Cartel con Redes y Tienda --}}
                <div class="relative z-10 border-t-2 border-gray-100 pt-5 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-600 gap-3">
                    <div class="flex items-center gap-4 flex-wrap justify-center sm:justify-start">
                        @if($partner?->website)
                            <div class="flex items-center gap-1 font-medium text-gray-700">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                                <span>{{ preg_replace('#^https?://#', '', rtrim($partner->website, '/')) }}</span>
                            </div>
                        @endif

                        @if($partner?->instagram)
                            <div class="flex items-center gap-1 font-medium text-pink-600">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                <span>{{ str_starts_with($partner->instagram, '@') ? $partner->instagram : '@' . $partner->instagram }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 text-gray-400 font-medium">
                        <span class="flex items-center gap-1 text-sky-700 font-semibold">
                            @scorebox_partituras
                        </span>
                        <span>·</span>
                        <span>scorebox.pro</span>
                    </div>
                </div>

            </div>
        </div>

        {{-- VISTA 2: STORY / ESTADO 9:16 --}}
        <div x-show="activeTab === 'social_story'" class="flex justify-center">
            <div id="social-story-card" class="w-[360px] h-[640px] bg-gradient-to-b from-[#0f172a] via-[#0288D1] to-[#0c4a6e] text-white rounded-3xl p-6 shadow-2xl relative flex flex-col justify-between overflow-hidden">
                {{-- Efecto luz --}}
                <div class="absolute -top-16 -right-16 w-48 h-48 bg-sky-400 opacity-20 rounded-full blur-xl"></div>
                <div class="absolute -bottom-16 -left-16 w-48 h-48 bg-white opacity-10 rounded-full blur-xl"></div>

                {{-- Header --}}
                <div class="relative z-10 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        @if($partner?->logo_full_url)
                            <img src="{{ $partner->logo_full_url }}" class="h-8 max-w-[100px] object-contain bg-white/90 rounded-md p-1">
                        @else
                            <span class="font-extrabold text-xs text-white uppercase tracking-wider bg-white/20 px-2 py-1 rounded">{{ $partner?->name ?? 'ScoreBox' }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 text-xs font-bold text-sky-200">
                        <img src="{{ asset('images/logo.png') }}" class="w-6 h-6 rounded">
                        <span>ScoreBox</span>
                    </div>
                </div>

                {{-- Centro: Titular + QR + Cupón --}}
                <div class="relative z-10 text-center my-auto">
                    <span class="bg-amber-400 text-gray-900 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider inline-block mb-3">
                        🎁 Regalo Exclusivo
                    </span>
                    <h2 class="text-xl font-black leading-tight mb-2">¡Tu atril digital para tablet y móvil!</h2>
                    <p class="text-xs text-sky-100 max-w-[260px] mx-auto mb-4">
                        Escanea el código y canjea tu acceso de cortesía
                    </p>

                    {{-- QR --}}
                    <div class="bg-white p-3 rounded-2xl shadow-lg inline-block mb-4">
                        <div id="storyQrContainer" class="w-[140px] h-[140px] flex items-center justify-center"></div>
                    </div>

                    {{-- Código --}}
                    <div class="bg-white/10 backdrop-blur-md border border-white/30 rounded-xl p-2.5 max-w-[240px] mx-auto">
                        <div class="text-[10px] uppercase font-bold text-sky-200">Código promocional</div>
                        <div class="text-xl font-mono font-black text-amber-300 tracking-wider">{{ $selectedCode }}</div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="relative z-10 text-center border-t border-white/20 pt-3 text-[11px] text-sky-200 space-y-1">
                    <div class="font-semibold">Disponible en App Store y Google Play</div>
                    <div class="opacity-80">scorebox.pro · @scorebox_partituras</div>
                </div>
            </div>
        </div>

        {{-- VISTA 3: POST CUADRADO 1:1 --}}
        <div x-show="activeTab === 'social_square'" class="flex justify-center">
            <div id="social-square-card" class="w-[480px] h-[480px] bg-gradient-to-br from-[#0f172a] via-[#0369a1] to-[#0288D1] text-white rounded-3xl p-7 shadow-2xl relative flex flex-col justify-between overflow-hidden">
                <div class="absolute -top-16 -left-16 w-48 h-48 bg-sky-300 opacity-20 rounded-full blur-xl"></div>
                <div class="absolute -bottom-16 -right-16 w-48 h-48 bg-amber-400 opacity-15 rounded-full blur-xl"></div>

                {{-- Header --}}
                <div class="relative z-10 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        @if($partner?->logo_full_url)
                            <img src="{{ $partner->logo_full_url }}" class="h-9 max-w-[120px] object-contain bg-white/90 rounded-md p-1">
                        @else
                            <span class="font-black text-sm text-white uppercase tracking-wider bg-white/20 px-2.5 py-1 rounded">{{ $partner?->name ?? 'ScoreBox' }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-sky-200">
                        <img src="{{ asset('images/logo.png') }}" class="w-7 h-7 rounded">
                        <span>ScoreBox Partituras</span>
                    </div>
                </div>

                {{-- Cuerpo en 2 columnas: QR a la izquierda, Texto y código a la derecha --}}
                <div class="relative z-10 grid grid-cols-2 gap-4 items-center my-auto">
                    <div class="flex flex-col items-center">
                        <div class="bg-white p-3 rounded-2xl shadow-xl inline-block">
                            <div id="squareQrContainer" class="w-[145px] h-[145px] flex items-center justify-center"></div>
                        </div>
                        <span class="text-[10px] text-sky-200 mt-2 font-mono">scorebox.pro/r/{{ $selectedCode }}</span>
                    </div>

                    <div class="space-y-3">
                        <span class="bg-amber-400 text-gray-950 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider inline-block">
                            🎁 Regalo de Cortesía
                        </span>
                        <h3 class="text-lg font-black leading-tight">Tu atril digital inteligente</h3>
                        <p class="text-xs text-sky-100 leading-snug">
                            Digitaliza y organiza tus partituras en tablet y móvil.
                        </p>
                        <div class="bg-white/10 backdrop-blur-md border border-white/30 rounded-xl p-2 text-center">
                            <div class="text-[9px] uppercase font-bold text-sky-200">Código cupón</div>
                            <div class="text-xl font-mono font-black text-amber-300 tracking-wider">{{ $selectedCode }}</div>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="relative z-10 flex items-center justify-between border-t border-white/20 pt-3 text-[11px] text-sky-200">
                    <span>iOS y Android</span>
                    <span>@scorebox_partituras</span>
                </div>
            </div>
        </div>

    </div>

    {{-- Script de Generación de Códigos QR (QRCode.js CDN con fallback autónomo) --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        function qrPosterManager(config) {
            return {
                code: config.code,
                qrUrl: config.qrUrl,
                partnerName: config.partnerName,
                partnerLogo: config.partnerLogo,
                activeTab: 'poster',
                copiedLink: false,

                init() {
                    this.$nextTick(() => {
                        this.generateAllQrs();
                    });

                    this.$watch('activeTab', () => {
                        this.$nextTick(() => {
                            this.generateAllQrs();
                        });
                    });
                },

                generateAllQrs() {
                    const qrUrl = 'https://scorebox.pro/r/' + encodeURIComponent(this.code);

                    // 1. Poster QR
                    const posterEl = document.getElementById('posterQrCodeContainer');
                    if (posterEl) {
                        posterEl.innerHTML = '';
                        if (window.QRCode) {
                            new QRCode(posterEl, {
                                text: qrUrl,
                                width: 200,
                                height: 200,
                                colorDark: '#0f172a',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.H
                            });
                        }
                    }

                    // 2. Story QR
                    const storyEl = document.getElementById('storyQrContainer');
                    if (storyEl) {
                        storyEl.innerHTML = '';
                        if (window.QRCode) {
                            new QRCode(storyEl, {
                                text: qrUrl,
                                width: 140,
                                height: 140,
                                colorDark: '#0c4a6e',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.H
                            });
                        }
                    }

                    // 3. Square QR
                    const squareEl = document.getElementById('squareQrContainer');
                    if (squareEl) {
                        squareEl.innerHTML = '';
                        if (window.QRCode) {
                            new QRCode(squareEl, {
                                text: qrUrl,
                                width: 145,
                                height: 145,
                                colorDark: '#0c4a6e',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.H
                            });
                        }
                    }
                },

                printPoster() {
                    this.activeTab = 'poster';
                    this.$nextTick(() => {
                        window.print();
                    });
                },

                copyLink() {
                    const url = 'https://scorebox.pro/r/' + encodeURIComponent(this.code);
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(url);
                    } else {
                        const t = document.createElement('input');
                        t.value = url;
                        document.body.appendChild(t);
                        t.select();
                        document.execCommand('copy');
                        document.body.removeChild(t);
                    }
                    this.copiedLink = true;
                    setTimeout(() => { this.copiedLink = false; }, 2500);
                },

                downloadQrOnly() {
                    const posterEl = document.querySelector('#posterQrCodeContainer img') || document.querySelector('#posterQrCodeContainer canvas');
                    if (!posterEl) return;

                    let imgUrl = '';
                    if (posterEl.tagName.toLowerCase() === 'img') {
                        imgUrl = posterEl.src;
                    } else {
                        imgUrl = posterEl.toDataURL('image/png');
                    }

                    const a = document.createElement('a');
                    a.href = imgUrl;
                    a.download = 'scorebox-qr-' + this.code.toLowerCase() + '.png';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                },

                downloadSocialCard() {
                    const targetId = this.activeTab === 'social_story' ? 'social-story-card' : 'social-square-card';
                    const targetEl = document.getElementById(targetId);
                    if (!targetEl || !window.html2canvas) return;

                    html2canvas(targetEl, {
                        scale: 2,
                        useCORS: true,
                        backgroundColor: null
                    }).then(canvas => {
                        const a = document.createElement('a');
                        a.href = canvas.toDataURL('image/png');
                        a.download = (this.activeTab === 'social_story' ? 'scorebox-story-' : 'scorebox-post-') + this.code.toLowerCase() + '.png';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                    });
                }
            };
        }
    </script>

    {{-- Estilos para Impresión Limpia (Full Bleed A4) --}}
    <style>
        @media print {
            body * {
                visibility: hidden !important;
            }
            #printable-poster, #printable-poster * {
                visibility: visible !important;
            }
            #printable-poster {
                position: fixed !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 100vh !important;
                margin: 0 !important;
                padding: 30px !important;
                border: none !important;
                box-shadow: none !important;
                background: white !important;
                color: black !important;
                z-index: 999999 !important;
            }
            .fi-sidebar, .fi-topbar, .fi-header, .print\\:hidden {
                display: none !important;
            }
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
        }
    </style>
</x-filament-panels::page>
