<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Tables;

use App\Models\Partner;
use App\Models\PartnerUser;
use App\Services\Firestore\FirestorePartnerGateway;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('partner_id')
                    ->label('ID Partner')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('contact_email')
                    ->label('Email de Contacto')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email copiado'),

                TextColumn::make('commission_percent')
                    ->label('Comisión')
                    ->badge()
                    ->color('success')
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('commission_rate', $direction)),

                TextColumn::make('total_redemptions')
                    ->label('Canjes')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('total_conversions')
                    ->label('Ventas PRO')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('pending_payout_eur')
                    ->label('Pendiente de Pago')
                    ->money('EUR')
                    ->badge()
                    ->color(fn (float $state): string => $state > 0 ? 'warning' : 'gray')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
            ])
            ->actions([
                Action::make('manageAccount')
                    ->label('Acceso Panel')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->form(function (Partner $record): array {
                        $existingUser = PartnerUser::where('partner_id', $record->partner_id)->first();

                        return [
                            TextInput::make('email')
                                ->label('Email de Login para el Partner')
                                ->email()
                                ->required()
                                ->default($existingUser?->email ?? $record->contact_email),

                            TextInput::make('password')
                                ->label($existingUser ? 'Nueva Contraseña (dejar en blanco para conservar)' : 'Contraseña de Acceso')
                                ->password()
                                ->revealable()
                                ->required(fn (): bool => ! $existingUser)
                                ->minLength(6),
                        ];
                    })
                    ->modalHeading(fn (Partner $record): string => "Gestionar Acceso al Panel para: {$record->name}")
                    ->modalDescription('Crea o actualiza las credenciales con las que el partner iniciará sesión en su panel (/partner).')
                    ->modalSubmitActionLabel('Guardar Credenciales')
                    ->action(function (Partner $record, array $data): void {
                        $user = PartnerUser::where('partner_id', $record->partner_id)->first();

                        if ($user) {
                            $user->email = strtolower(trim((string) $data['email']));
                            if (! empty($data['password'])) {
                                $user->password = Hash::make((string) $data['password']);
                            }
                            $user->save();
                            $msg = "Credenciales del partner {$record->name} actualizadas correctamente.";
                        } else {
                            PartnerUser::create([
                                'partner_id' => $record->partner_id,
                                'name' => $record->name,
                                'email' => strtolower(trim((string) $data['email'])),
                                'password' => Hash::make((string) $data['password']),
                                'is_active' => true,
                            ]);
                            $msg = "Usuario de acceso para {$record->name} creado exitosamente.";
                        }

                        Notification::make()
                            ->title('Acceso configurado')
                            ->body($msg)
                            ->success()
                            ->send();
                    }),

                Action::make('refreshFromFirestore')
                    ->label('Sincronizar')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(function (Partner $record): void {
                        app(FirestorePartnerGateway::class)->refreshPartnerAggregates($record);

                        Notification::make()
                            ->title('Métricas actualizadas')
                            ->body("Se han recalculado los canjes y ventas desde Cloud Firestore para {$record->name}.")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
