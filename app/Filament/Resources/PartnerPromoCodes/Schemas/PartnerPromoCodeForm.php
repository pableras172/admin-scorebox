<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerPromoCodes\Schemas;

use App\Models\Partner;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PartnerPromoCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Configuración del Cupón Promocional')
                    ->description('Crea o modifica un código de afiliación para conceder periodos de prueba extendidos en ScoreBox.')
                    ->schema([
                        TextInput::make('code')
                            ->label('Código del Cupón')
                            ->placeholder('Ej: HARMONY90, ACADEMIA30, FESTIVAL60...')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->dehydrateStateUsing(fn (?string $state) => strtoupper(trim((string) $state)))
                            ->helperText('Se convertirá automáticamente a mayúsculas sin espacios.'),

                        Select::make('partner_id')
                            ->label('Partner Asignado')
                            ->options(fn () => Partner::where('is_active', true)->pluck('name', 'partner_id'))
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (?string $state, callable $set) {
                                if (filled($state)) {
                                    $partner = Partner::where('partner_id', $state)->first();
                                    if ($partner) {
                                        $set('partner_name', $partner->name);
                                    }
                                }
                            }),

                        TextInput::make('partner_name')
                            ->label('Nombre Visual del Partner')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Nombre que se mostrará al usuario en la app tras canjear el código.'),

                        TextInput::make('trial_days')
                            ->label('Días de Prueba PRO Otorgados')
                            ->numeric()
                            ->default(90)
                            ->minValue(1)
                            ->maxValue(730)
                            ->required()
                            ->suffix('días')
                            ->helperText('Duración de acceso gratuito a ScoreBox PRO (ej. 30, 60, 90 días).'),

                        TextInput::make('max_uses')
                            ->label('Límite Máximo de Usos')
                            ->numeric()
                            ->default(500)
                            ->minValue(0)
                            ->required()
                            ->helperText('Número máximo de canjes permitidos (pon 0 para usos ilimitados).'),

                        TextInput::make('current_uses')
                            ->label('Usos Actuales')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(),

                        DateTimePicker::make('expires_at')
                            ->label('Fecha de Caducidad del Cupón')
                            ->placeholder('Sin caducidad')
                            ->nullable()
                            ->helperText('Fecha y hora límite tras la cual el código no podrá seguir canjeándose.'),

                        Toggle::make('is_active')
                            ->label('Cupón Activo')
                            ->default(true)
                            ->helperText('Permite pausar el canje del código en cualquier momento sin eliminarlo.'),
                    ])
                    ->columns(2),
            ]);
    }
}
