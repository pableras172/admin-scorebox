<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerPromoCodes\Schemas;

use Filament\Forms\Components\DateTimePicker;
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
                Section::make('Configuración del Código Promocional')
                    ->description('Crea o modifica un cupón para obsequiar días de prueba PRO de ScoreBox a tus alumnos o clientes.')
                    ->schema([
                        TextInput::make('code')
                            ->label('Código del Cupón')
                            ->placeholder('Ej: ACADEMIA90, CURSO2026, FESTIVAL60...')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->dehydrateStateUsing(fn (?string $state) => strtoupper(trim((string) $state)))
                            ->helperText('Se convertirá automáticamente a mayúsculas sin espacios.')
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        TextInput::make('trial_days')
                            ->label('Días de Prueba PRO de Regalo')
                            ->numeric()
                            ->default(90)
                            ->minValue(1)
                            ->maxValue(730)
                            ->required()
                            ->suffix('días')
                            ->helperText('Duración de acceso PRO que recibirá el músico tras canjearlo.'),

                        TextInput::make('max_uses')
                            ->label('Límite Máximo de Canjes')
                            ->numeric()
                            ->default(500)
                            ->minValue(0)
                            ->required()
                            ->helperText('Número total de personas que pueden canjear este código (0 = usos ilimitados).'),

                        TextInput::make('current_uses')
                            ->label('Usos Registrados')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn (string $operation): bool => $operation === 'edit'),

                        DateTimePicker::make('expires_at')
                            ->label('Fecha Límite de Canje')
                            ->placeholder('Sin caducidad')
                            ->nullable()
                            ->helperText('Opcional. Fecha y hora a partir de la cual ya no podrá canjearse.'),

                        Toggle::make('is_active')
                            ->label('Código Activo')
                            ->default(true)
                            ->helperText('Permite pausar o reactivar el canje del código en cualquier momento.'),
                    ])
                    ->columns(2),
            ]);
    }
}
