<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerUsers\Schemas;

use App\Models\Partner;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class PartnerUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Credenciales y Asignación de Partner')
                    ->description('Crea o modifica la cuenta con la que el partner accederá al panel exclusivo /partner.')
                    ->schema([
                        Select::make('partner_id')
                            ->label('Partner / Afiliado Asociado')
                            ->options(fn () => Partner::pluck('name', 'partner_id'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->helperText('Entidad o academia a la que pertenecerá esta cuenta.'),

                        TextInput::make('name')
                            ->label('Nombre del Usuario o Contacto')
                            ->placeholder('Ej: Juan Pérez / Contacto Academia')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Correo Electrónico (Login)')
                            ->placeholder('partner@academia.com')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Email utilizado para iniciar sesión en /partner.'),

                        TextInput::make('password')
                            ->label('Contraseña de Acceso')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(6)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? 'Dejar en blanco para mantener la contraseña actual.'
                                : 'Mínimo 6 caracteres.'),

                        Toggle::make('is_active')
                            ->label('Acceso Habilitado')
                            ->default(true)
                            ->helperText('Permite o bloquea el inicio de sesión de este usuario en el panel /partner.'),
                    ])
                    ->columns(2),
            ]);
    }
}
