<?php

declare(strict_types=1);

namespace App\Filament\Resources\AppAnnouncements\Schemas;

use App\Models\AppAnnouncement;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class AppAnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Estado y Publicación en la App')
                    ->description('Controla si este banner está visible actualmente en la app ScoreBox y a qué usuarios va dirigido.')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Activar y publicar en la app ScoreBox (enabled: true)')
                            ->helperText('Si se activa, este banner se mostrará en la app y desactivará cualquier otro banner activo.')
                            ->default(false),

                        Select::make('target_platform')
                            ->label('Plataforma de destino')
                            ->options([
                                AppAnnouncement::PLATFORM_ALL => '🌐 Todas las plataformas (Android + iOS)',
                                AppAnnouncement::PLATFORM_ANDROID => '🤖 Solo Android',
                                AppAnnouncement::PLATFORM_IOS => '🍎 Solo iOS',
                            ])
                            ->default(AppAnnouncement::PLATFORM_ALL)
                            ->required()
                            ->native(false)
                            ->helperText('Permite dirigir el aviso únicamente a dispositivos Android o iOS.'),

                        Select::make('type')
                            ->label('Tipo de banner / Estilo visual')
                            ->options([
                                AppAnnouncement::TYPE_INFO => 'ℹ️ Informativo (Azul / Neutro)',
                                AppAnnouncement::TYPE_WARNING => '⚠️ Aviso Importante (Amarillo)',
                                AppAnnouncement::TYPE_SUCCESS => '✨ Novedad / Actualización (Verde)',
                                AppAnnouncement::TYPE_PROMO => '💜 Promoción ScoreBox (Morado)',
                                AppAnnouncement::TYPE_AD => '📢 Anuncio Publicitario / Patrocinado (Oculto a usuarios PRO)',
                            ])
                            ->default(AppAnnouncement::TYPE_INFO)
                            ->required()
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(function (string $state, Set $set): void {
                                if ($state === AppAnnouncement::TYPE_AD) {
                                    $set('hide_for_pro', true);
                                }
                            }),

                        Toggle::make('hide_for_pro')
                            ->label('Ocultar a usuarios PRO (Sin anuncios)')
                            ->helperText('Los usuarios con suscripción Premium o código PRO nunca verán este banner. Se activa automáticamente para Anuncios Publicitarios.')
                            ->default(false),
                    ])
                    ->columns(2),

                Section::make('Acción del Botón y Enlaces (Android vs iOS)')
                    ->description('Configura la llamada a la acción (CTA) y el enlace de destino, unificado o diferenciado por plataforma.')
                    ->schema([
                        Select::make('action_type')
                            ->label('Modo de acción del botón')
                            ->options([
                                AppAnnouncement::ACTION_TYPE_UNIFIED => '🔗 Acción unificada (Mismo enlace y texto para todos)',
                                AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC => '📱 Acciones diferenciadas por plataforma (Android vs iOS)',
                            ])
                            ->default(AppAnnouncement::ACTION_TYPE_UNIFIED)
                            ->required()
                            ->live()
                            ->native(false)
                            ->columnSpanFull()
                            ->helperText('En modo diferenciado, ScoreBox genera un enlace inteligente de redirección automática (/r/{slug}) para dirigir a Google Play en Android o a la App Store en iOS.'),

                        // Campos Unificados
                        TextInput::make('action_text')
                            ->label('Texto del botón (action_text)')
                            ->placeholder('Ej: Valorar ScoreBox / Instalar / Más info')
                            ->maxLength(100)
                            ->visible(fn (Get $get): bool => $get('action_type') !== AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC),

                        TextInput::make('action_url')
                            ->label('Enlace de acción (action_url)')
                            ->placeholder('Ej: market://details?id=... o https://...')
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => $get('action_type') !== AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC),

                        // Campos Específicos para Android
                        TextInput::make('action_text_android')
                            ->label('Texto del botón en Android')
                            ->placeholder('Ej: Valorar en Google Play')
                            ->maxLength(100)
                            ->visible(fn (Get $get): bool => $get('action_type') === AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC),

                        TextInput::make('action_url_android')
                            ->label('Enlace para Android (Google Play)')
                            ->placeholder('market://details?id=com.events.mymusicalscores')
                            ->helperText('Esquema de Google Play Store (market://details?id=...) o URL web.')
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => $get('action_type') === AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC),

                        // Campos Específicos para iOS
                        TextInput::make('action_text_ios')
                            ->label('Texto del botón en iOS')
                            ->placeholder('Ej: Valorar en App Store')
                            ->maxLength(100)
                            ->visible(fn (Get $get): bool => $get('action_type') === AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC),

                        TextInput::make('action_url_ios')
                            ->label('Enlace para iOS (App Store)')
                            ->placeholder('https://apps.apple.com/app/scorebox/id...')
                            ->helperText('URL pública de la App Store de Apple o esquema itms-apps://.')
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => $get('action_type') === AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC),
                    ])
                    ->columns(2),

                Section::make('Contenido del Aviso o Banner (Firestore: announcements)')
                    ->description('Texto e imagen que se muestran dentro de la tarjeta o modal de la app.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Título del aviso o patrocinador')
                            ->placeholder('Ej: ¡Nueva versión disponible! / ¿Te gusta ScoreBox?')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('firestore_id')
                            ->label('ID del Documento en Firestore (Slug)')
                            ->placeholder('Ej: valorar_app_google_play, aviso_actualizacion')
                            ->helperText('Identificador único del documento en la colección announcements. Si se deja en blanco, se genera automáticamente a partir del título.')
                            ->maxLength(100),

                        Textarea::make('message')
                            ->label('Mensaje / Descripción')
                            ->placeholder('Ej: Hemos añadido mejoras en la biblioteca de partituras y nuevas funciones.')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(255),

                        FileUpload::make('image_file')
                            ->label('Subir imagen del banner publicitario (Opcional)')
                            ->disk('public')
                            ->directory('announcements')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->helperText('Sube una imagen o creatividad publicitaria (.jpg, .png, .webp). Se generará automáticamente la URL pública para la app.')
                            ->columnSpanFull(),

                        TextInput::make('image_url')
                            ->label('O URL directa de imagen externa (Opcional)')
                            ->placeholder('https://images.unsplash.com/... o https://tuservidor.com/banner.png')
                            ->url()
                            ->helperText('Si el patrocinador aloja la imagen en Unsplash, su propio servidor web o CDN, puedes pegar la URL aquí.')
                            ->columnSpanFull()
                            ->maxLength(500),
                    ])
                    ->columns(2),
            ]);
    }
}
