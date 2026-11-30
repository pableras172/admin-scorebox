<x-filament-panels::page>
    <div x-data="qrPosterManager({
        code: '{{ $selectedCode }}',
        qrUrl: '{{ $qrUrl }}',
        partnerName: '{{ addslashes($partner?->name ?? 'ScoreBox Partner') }}',
        partnerLogo: '{{ $partner?->logo_full_url ?? '' }}',
        partnerWeb: '{{ addslashes($partner?->website ?? '') }}',
        partnerInstagram: '{{ addslashes($partner?->instagram ?? '') }}'
    })" x-init="init()" class="qr-page-container">

        {{-- Barra de Herramientas y Controles con componentes nativos de Filament --}}
        <div class="no-print" style="margin-bottom: 1.5rem;">
            <x-filament::section
                icon="heroicon-o-sparkles"
                icon-color="primary"
            >
                <x-slot name="heading">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; width: 100%;">
                        <div>
                            <span style="font-weight: 700; font-size: 1.1rem;">Materiales de Difusión y Código QR</span>
                            <p style="font-size: 0.85rem; color: #6b7280; font-weight: normal; margin-top: 0.2rem;">
                                Genera carteles listos para imprimir en tu mostrador o diseños para compartir en tus redes sociales.
                            </p>
                        </div>

                        {{-- Selector de Código si tiene más de 1 --}}
                        @if($promoCodes->count() > 1)
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #374151;">Código a difundir:</label>
                                <select wire:model.live="selectedPromoCode" style="font-size: 0.85rem; font-family: monospace; font-weight: bold; border-radius: 0.5rem; border: 1px solid #d1d5db; padding: 0.35rem 0.75rem; color: #0288D1;">
                                    @foreach($promoCodes as $code)
                                        <option value="{{ $code->code }}">{{ $code->code }} ({{ $code->is_active ? 'Activo' : 'Inactivo' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                </x-slot>

                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding-top: 0.75rem; border-top: 1px solid rgba(156, 163, 175, 0.2);">
                    {{-- Pestañas de Formato --}}
                    <div style="display: inline-flex; background: #f3f4f6; padding: 4px; border-radius: 10px; gap: 4px;">
                        <button type="button" @click="activeTab = 'poster'" :class="activeTab === 'poster' ? 'tab-btn active' : 'tab-btn'" class="tab-btn">
                            <x-filament::icon icon="heroicon-m-document-text" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;" />
                            Cartel Mostrador (A4 / A5)
                        </button>
                        <button type="button" @click="activeTab = 'social_story'" :class="activeTab === 'social_story' ? 'tab-btn active' : 'tab-btn'" class="tab-btn">
                            <x-filament::icon icon="heroicon-m-device-phone-mobile" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;" />
                            Story / Estado (9:16)
                        </button>
                        <button type="button" @click="activeTab = 'social_square'" :class="activeTab === 'social_square' ? 'tab-btn active' : 'tab-btn'" class="tab-btn">
                            <x-filament::icon icon="heroicon-m-square-2-stack" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;" />
                            Post Cuadrado (1:1)
                        </button>
                    </div>

                    {{-- Botones de Acción --}}
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-m-link"
                            @click="copyLink()"
                        >
                            <span x-text="copiedLink ? '¡Enlace Copiado!' : 'Copiar Enlace'"></span>
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="gray"
                            size="sm"
                            icon="heroicon-m-arrow-down-tray"
                            @click="downloadQrOnly()"
                        >
                            Descargar Solo QR
                        </x-filament::button>

                        <div x-show="activeTab === 'poster'" style="display: inline-block;">
                            <x-filament::button
                                type="button"
                                color="primary"
                                size="sm"
                                icon="heroicon-m-printer"
                                @click="printPoster()"
                            >
                                Imprimir Cartel (A4)
                            </x-filament::button>
                        </div>

                        <div x-show="activeTab !== 'poster'" style="display: inline-block;">
                            <x-filament::button
                                type="button"
                                color="primary"
                                size="sm"
                                icon="heroicon-m-photo"
                                @click="downloadSocialCard()"
                            >
                                Descargar Imagen PNG
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        </div>

        {{-- VISTA 1: CARTEL IMPRIMIBLE (A4 / A5) --}}
        <div x-show="activeTab === 'poster'" class="preview-stage">
            <div id="printable-poster" class="poster-card">
                
                {{-- Header Co-Branding --}}
                <div class="poster-header">
                    {{-- Logo o Nombre de la Entidad --}}
                    <div style="flex: 1; text-align: left;">
                        @if($partner?->logo_full_url)
                            <img src="{{ $partner->logo_full_url }}" alt="{{ $partner->name }}" style="max-height: 52px; max-width: 180px; object-fit: contain;">
                        @else
                            <div style="display: inline-block; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 14px; border-radius: 8px;">
                                <span style="font-weight: 800; font-size: 1.15rem; color: #1e293b;">{{ $partner?->name ?? 'ScoreBox Partner' }}</span>
                            </div>
                        @endif
                    </div>

                    <div style="font-size: 1.25rem; font-weight: 700; color: #cbd5e1; padding: 0 15px;">✕</div>

                    {{-- Logo ScoreBox --}}
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="{{ asset('images/logo.png') }}" alt="ScoreBox Logo" style="width: 42px; height: 42px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.06);">
                        <div style="text-align: right;">
                            <div style="font-weight: 900; font-size: 1.25rem; color: #0288D1; line-height: 1;">ScoreBox</div>
                            <div style="font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px;">Atril Digital</div>
                        </div>
                    </div>
                </div>

                {{-- Titular y Mensaje de Regalo --}}
                <div class="poster-body-top">
                    <div class="poster-badge">
                        🎁 Invitación de Cortesía Exclusiva
                    </div>
                    <h1 class="poster-title">
                        ¡Tu atril digital profesional de regalo!
                    </h1>
                    <p class="poster-subtitle">
                        Por cortesía de <strong style="color: #0f172a;">{{ $partner?->name ?? 'nuestra entidad' }}</strong>, digitaliza, organiza y lee todas tus partituras en tu tablet o smartphone.
                    </p>
                </div>

                {{-- Bloque Central: Código QR + Cupón Promocional --}}
                <div class="poster-qr-section">
                    {{-- Contenedor del QR --}}
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <div class="qr-canvas-box">
                            <div id="posterQrCodeContainer" style="width: 190px; height: 190px; display: flex; align-items: center; justify-content: center;"></div>
                        </div>
                        <p style="font-size: 0.8rem; font-weight: 700; color: #0369a1; margin-top: 10px;">
                            📷 Apunta con la cámara de tu móvil para canjear tu regalo
                        </p>
                    </div>

                    {{-- Caja del Cupón Promocional --}}
                    <div class="coupon-ticket-box">
                        <span style="display: block; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 4px;">
                            Tu Código Promocional:
                        </span>
                        <span class="coupon-code-text">{{ $selectedCode }}</span>
                    </div>

                    <div style="font-size: 12px; color: #94a3b8; margin-top: 8px; font-family: monospace;">
                        scorebox.pro/r/{{ $selectedCode }}
                    </div>
                </div>

                {{-- Instrucciones en 3 Pasos --}}
                <div class="poster-steps-grid">
                    <div class="poster-step-item">
                        <div class="poster-step-num">1</div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; margin-bottom: 2px; color: #0f172a;">Escanea el QR</h4>
                        <p style="font-size: 0.75rem; color: #64748b; line-height: 1.3;">O accede a scorebox.pro/r/{{ $selectedCode }}</p>
                    </div>
                    <div class="poster-step-item">
                        <div class="poster-step-num">2</div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; margin-bottom: 2px; color: #0f172a;">Descarga gratis</h4>
                        <p style="font-size: 0.75rem; color: #64748b; line-height: 1.3;">Disponible en iPad, tablets y móviles</p>
                    </div>
                    <div class="poster-step-item">
                        <div class="poster-step-num">3</div>
                        <h4 style="font-size: 0.85rem; font-weight: 800; margin-bottom: 2px; color: #0f172a;">Canjea en Ajustes</h4>
                        <p style="font-size: 0.75rem; color: #64748b; line-height: 1.3;">Introduce tu código para activar</p>
                    </div>
                </div>

                {{-- Footer del Cartel con Redes y Tienda --}}
                <div class="poster-footer">
                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        @if($partner?->website)
                            <div style="display: flex; align-items: center; gap: 4px; font-weight: 600; color: #334155;">
                                <span>🌐 {{ preg_replace('#^https?://#', '', rtrim($partner->website, '/')) }}</span>
                            </div>
                        @endif

                        @if($partner?->instagram)
                            <div style="display: flex; align-items: center; gap: 4px; font-weight: 600; color: #db2777;">
                                <span>📸 {{ str_starts_with($partner->instagram, '@') ? $partner->instagram : '@' . $partner->instagram }}</span>
                            </div>
                        @endif
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; font-weight: 600; color: #64748b;">
                        <span style="color: #0288D1; font-weight: 700;">@scorebox_partituras</span>
                        <span>·</span>
                        <span>scorebox.pro</span>
                    </div>
                </div>

            </div>
        </div>

        {{-- VISTA 2: STORY / ESTADO 9:16 --}}
        <div x-show="activeTab === 'social_story'" class="preview-stage">
            <div id="social-story-card" class="story-card">
                {{-- Header --}}
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        @if($partner?->logo_full_url)
                            <img src="{{ $partner->logo_full_url }}" style="height: 34px; max-width: 120px; object-fit: contain; background: rgba(255,255,255,0.9); border-radius: 6px; padding: 3px 6px;">
                        @else
                            <span style="font-weight: 800; font-size: 12px; color: #ffffff; text-transform: uppercase; background: rgba(255,255,255,0.2); padding: 4px 8px; border-radius: 6px;">{{ $partner?->name ?? 'ScoreBox' }}</span>
                        @endif
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #bae6fd;">
                        <img src="{{ asset('images/logo.png') }}" style="width: 24px; height: 24px; border-radius: 6px;">
                        <span>ScoreBox</span>
                    </div>
                </div>

                {{-- Centro --}}
                <div style="text-align: center; margin: auto 0;">
                    <div style="display: inline-block; background: #fbbf24; color: #0f172a; font-size: 10px; font-weight: 900; padding: 4px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">
                        🎁 Regalo Exclusivo
                    </div>
                    <h2 style="font-size: 1.35rem; font-weight: 900; line-height: 1.2; margin-bottom: 8px; color: #ffffff;">
                        ¡Tu atril digital para tablet y móvil!
                    </h2>
                    <p style="font-size: 12px; color: #e0f2fe; max-width: 260px; margin: 0 auto 16px;">
                        Escanea el código y canjea tu acceso de cortesía
                    </p>

                    {{-- QR --}}
                    <div style="background: #ffffff; padding: 12px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); display: inline-block; margin-bottom: 16px;">
                        <div id="storyQrContainer" style="width: 140px; height: 140px; display: flex; align-items: center; justify-content: center;"></div>
                    </div>

                    {{-- Código --}}
                    <div style="background: rgba(255, 255, 255, 0.12); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 12px; padding: 10px; max-width: 240px; margin: 0 auto;">
                        <div style="font-size: 10px; text-transform: uppercase; font-weight: 700; color: #bae6fd;">Código promocional</div>
                        <div style="font-size: 1.35rem; font-family: monospace; font-weight: 900; color: #fde047; letter-spacing: 1.5px;">{{ $selectedCode }}</div>
                    </div>
                </div>

                {{-- Footer --}}
                <div style="text-align: center; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 12px; font-size: 11px; color: #bae6fd;">
                    <div style="font-weight: 700; margin-bottom: 2px;">Disponible en App Store y Google Play</div>
                    <div style="opacity: 0.85;">scorebox.pro · @scorebox_partituras</div>
                </div>
            </div>
        </div>

        {{-- VISTA 3: POST CUADRADO 1:1 --}}
        <div x-show="activeTab === 'social_square'" class="preview-stage">
            <div id="social-square-card" class="square-card">
                {{-- Header --}}
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        @if($partner?->logo_full_url)
                            <img src="{{ $partner->logo_full_url }}" style="height: 36px; max-width: 130px; object-fit: contain; background: rgba(255,255,255,0.9); border-radius: 6px; padding: 3px 6px;">
                        @else
                            <span style="font-weight: 800; font-size: 12px; color: #ffffff; text-transform: uppercase; background: rgba(255,255,255,0.2); padding: 4px 8px; border-radius: 6px;">{{ $partner?->name ?? 'ScoreBox' }}</span>
                        @endif
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #bae6fd;">
                        <img src="{{ asset('images/logo.png') }}" style="width: 26px; height: 26px; border-radius: 6px;">
                        <span>ScoreBox Partituras</span>
                    </div>
                </div>

                {{-- Cuerpo --}}
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: center; margin: auto 0;">
                    <div style="text-align: center;">
                        <div style="background: #ffffff; padding: 12px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); display: inline-block;">
                            <div id="squareQrContainer" style="width: 140px; height: 140px; display: flex; align-items: center; justify-content: center;"></div>
                        </div>
                        <div style="font-size: 11px; color: #bae6fd; font-family: monospace; margin-top: 6px;">scorebox.pro/r/{{ $selectedCode }}</div>
                    </div>

                    <div style="text-align: left;">
                        <div style="display: inline-block; background: #fbbf24; color: #0f172a; font-size: 10px; font-weight: 900; padding: 3px 8px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">
                            🎁 Regalo de Cortesía
                        </div>
                        <h3 style="font-size: 1.25rem; font-weight: 900; line-height: 1.2; margin-bottom: 6px; color: #ffffff;">Tu atril digital inteligente</h3>
                        <p style="font-size: 12px; color: #e0f2fe; line-height: 1.35; margin-bottom: 12px;">
                            Digitaliza y organiza tus partituras en tablet y móvil.
                        </p>
                        <div style="background: rgba(255,255,255,0.12); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.3); border-radius: 10px; padding: 8px 12px;">
                            <div style="font-size: 9px; text-transform: uppercase; font-weight: 700; color: #bae6fd;">Código cupón</div>
                            <div style="font-size: 1.3rem; font-family: monospace; font-weight: 900; color: #fde047; letter-spacing: 1px;">{{ $selectedCode }}</div>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 10px; font-size: 11px; color: #bae6fd;">
                    <span>Disponible en iOS y Android</span>
                    <span style="font-weight: 600;">@scorebox_partituras</span>
                </div>
            </div>
        </div>

    </div>

    {{-- Librería QRCode.js --}}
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
                                width: 190,
                                height: 190,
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
                                width: 140,
                                height: 140,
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

    {{-- Estilos encapsulados con CSS nativo puro (cero dependencia de clases purgadas de Tailwind) --}}
    <style>
        .qr-page-container {
            width: 100%;
        }

        .tab-btn {
            border: none;
            background: transparent;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #4b5563;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .tab-btn:hover {
            color: #111827;
        }

        .tab-btn.active {
            background: #ffffff;
            color: #0288D1;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .preview-stage {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            margin-top: 1rem;
        }

        /* Cartel A4 */
        .poster-card {
            width: 100%;
            max-width: 680px;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
            border-radius: 20px;
            padding: 40px;
            position: relative;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 940px;
        }

        .poster-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }

        .poster-body-top {
            text-align: center;
            margin-bottom: 24px;
        }

        .poster-badge {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 11px;
            font-weight: 800;
            padding: 5px 14px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .poster-title {
            font-size: 2rem;
            font-weight: 900;
            color: #0f172a;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin-bottom: 10px;
        }

        .poster-subtitle {
            font-size: 1.05rem;
            color: #475569;
            max-width: 520px;
            margin: 0 auto;
            line-height: 1.5;
        }

        .poster-qr-section {
            background: linear-gradient(180deg, #f0f9ff 0%, #ffffff 100%);
            border: 2px solid #bae6fd;
            border-radius: 20px;
            padding: 28px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }

        .qr-canvas-box {
            background: #ffffff;
            padding: 14px;
            border-radius: 16px;
            border: 2px solid #e2e8f0;
            box-shadow: 0 4px 10px rgba(0,0,0,0.06);
            display: inline-block;
        }

        .coupon-ticket-box {
            background: #ffffff;
            border: 2px dashed #0288D1;
            border-radius: 12px;
            padding: 12px 24px;
            max-width: 360px;
            margin: 16px auto 0;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.02);
        }

        .coupon-code-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 2rem;
            font-weight: 900;
            color: #0288D1;
            letter-spacing: 2px;
            display: block;
        }

        .poster-steps-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
            text-align: center;
            border-top: 1px solid #f1f5f9;
            padding-top: 20px;
            margin-bottom: 24px;
        }

        .poster-step-item {
            padding: 8px;
        }

        .poster-step-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #e0f2fe;
            color: #0288D1;
            font-weight: 800;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 6px;
        }

        .poster-footer {
            border-top: 2px solid #f1f5f9;
            padding-top: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }

        /* Story 9:16 Card */
        .story-card {
            width: 360px;
            height: 640px;
            background: linear-gradient(180deg, #0f172a 0%, #0288D1 50%, #0c4a6e 100%);
            color: #ffffff;
            border-radius: 28px;
            padding: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            box-sizing: border-box;
            overflow: hidden;
        }

        /* Square 1:1 Card */
        .square-card {
            width: 480px;
            height: 480px;
            background: linear-gradient(135deg, #0f172a 0%, #0369a1 60%, #0288D1 100%);
            color: #ffffff;
            border-radius: 28px;
            padding: 28px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            box-sizing: border-box;
            overflow: hidden;
        }

        /* Impresión limpia A4 */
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
            .fi-sidebar, .fi-topbar, .fi-header, .no-print {
                display: none !important;
            }
            @page {
                size: A4 portrait;
                margin: 6mm;
            }
        }
    </style>
</x-filament-panels::page>
