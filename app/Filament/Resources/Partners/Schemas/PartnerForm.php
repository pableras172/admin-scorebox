<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación y Logotipo')
                    ->description('Datos principales de la entidad colaboradora (tienda de música, academia, conservatorio, etc.)')
                    ->schema([
                        FileUpload::make('logo_url')
                            ->label('Logotipo de la Entidad / Academia')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                null,
                                '1:1',
                                '4:3',
                                '16:9',
                            ])
                            ->imageCropAspectRatio('1:1')
                            ->imageResizeMode('cover')
                            ->imageResizeTargetWidth('512')
                            ->imageResizeTargetHeight('512')
                            ->directory('partners/logos')
                            ->disk('public')
                            ->visibility('public')
                            ->maxSize(4096)
                            ->helperText('Sube el logo (PNG, JPG, WEBP). Pulsa el icono de recortar para encuadrar y redimensionar la imagen a las dimensiones óptimas.')
                            ->columnSpanFull(),

                        TextInput::make('name')
                            ->label('Nombre de la Entidad / Partner')
                            ->placeholder('Ej: Instrumentos Harmony Madrid, Conservatorio de Música...')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, callable $set, callable $get): void {
                                if ($operation === 'create' && blank($get('partner_id')) && filled($state)) {
                                    $set('partner_id', Str::slug($state, '_'));
                                }
                            }),

                        TextInput::make('partner_id')
                            ->label('ID de Partner (Firestore)')
                            ->placeholder('Ej: tienda_harmony')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->helperText('Identificador único sin espacios utilizado en Cloud Firestore.'),

                        TextInput::make('contact_email')
                            ->label('Correo Electrónico de Contacto')
                            ->placeholder('contacto@ejemplo.com')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->helperText('Utilizado para comunicación oficial y como usuario inicial de acceso al panel de partner.'),

                        TextInput::make('commission_rate')
                            ->label('Tasa de Comisión')
                            ->placeholder('0.25')
                            ->numeric()
                            ->default(0.25)
                            ->step(0.01)
                            ->minValue(0.0)
                            ->maxValue(1.0)
                            ->required()
                            ->helperText('Porcentaje asignado al partner por cada venta PRO generada (0.25 = 25%).'),

                        Toggle::make('is_active')
                            ->label('Partner Activo')
                            ->default(true)
                            ->helperText('Si se desactiva, sus cupones y el acceso a su panel quedarán bloqueados.'),
                    ])
                    ->columns(2),

                Section::make('Datos de Contacto y Ubicación')
                    ->description('Información de localización y vías de contacto del partner o academia.')
                    ->schema([
                        TextInput::make('phone')
                            ->label('Teléfono de Contacto')
                            ->tel()
                            ->maxLength(50)
                            ->placeholder('+34 600 000 000'),

                        TextInput::make('website')
                            ->label('Sitio Web')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.academia.com'),

                        TextInput::make('address')
                            ->label('Dirección / Sede')
                            ->maxLength(255)
                            ->placeholder('Calle Principal 12, 1º'),

                        TextInput::make('city')
                            ->label('Ciudad / Población')
                            ->maxLength(100)
                            ->placeholder('Madrid'),

                        TextInput::make('postal_code')
                            ->label('Código Postal')
                            ->maxLength(20)
                            ->placeholder('28001'),

                        TextInput::make('country')
                            ->label('País')
                            ->maxLength(100)
                            ->placeholder('España')
                            ->default('España'),
                    ])
                    ->columns(2),

                Section::make('Métricas y Liquidaciones (Sincronizadas con Firestore)')
                    ->description('Estadísticas automáticas calculadas a partir de canjes y ventas registradas.')
                    ->schema([
                        TextInput::make('total_redemptions')
                            ->label('Total de Canjes')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('total_conversions')
                            ->label('Total de Conversiones PRO')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('total_commission_earned_eur')
                            ->label('Comisión Acumulada (€)')
                            ->numeric()
                            ->default(0.0)
                            ->prefix('€')
                            ->disabled()
                            ->dehydrated(),

                        TextInput::make('pending_payout_eur')
                            ->label('Saldo Pendiente de Liquidar (€)')
                            ->numeric()
                            ->default(0.0)
                            ->prefix('€')
                            ->helperText('Puedes actualizar este valor cuando realices una liquidación de pago al partner.'),
                    ])
                    ->columns(2),

                Section::make('Notas Internas')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Observaciones Administrativas')
                            ->rows(3)
                            ->placeholder('Detalles de contacto, IBAN para transferencias de liquidación, acuerdos de colaboración...')
                            ->nullable(),
                    ]),
            ]);
    }
}
