<?php

declare(strict_types=1);

namespace App\Filament\Resources\AppAnnouncements\Tables;

use App\Models\AppAnnouncement;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AppAnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ToggleColumn::make('is_active')
                    ->label('En vivo (App)')
                    ->afterStateUpdated(function (AppAnnouncement $record, bool $state): void {
                        if ($state) {
                            $record->activateAndSync();
                            Notification::make()
                                ->title('Aviso activado en la App')
                                ->body("'{$record->title}' ahora está visible en la app móvil (enabled: true).")
                                ->success()
                                ->send();
                        } else {
                            $record->deactivateAndSync();
                            Notification::make()
                                ->title('Aviso desactivado')
                                ->body("'{$record->title}' se ha ocultado en la app móvil (enabled: false).")
                                ->info()
                                ->send();
                        }
                    }),

                ImageColumn::make('image_url')
                    ->label('Banner')
                    ->circular(false)
                    ->square()
                    ->height(40)
                    ->placeholder('-'),

                TextColumn::make('title')
                    ->label('Título / Patrocinador')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (AppAnnouncement $record): ?string => $record->firestore_id ? "Doc: {$record->firestore_id}" : null),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        AppAnnouncement::TYPE_AD => '📢 Anuncio',
                        AppAnnouncement::TYPE_INFO => 'ℹ️ Informativo',
                        AppAnnouncement::TYPE_WARNING => '⚠️ Aviso',
                        AppAnnouncement::TYPE_SUCCESS => '✨ Novedad',
                        AppAnnouncement::TYPE_PROMO => '💜 Promo',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        AppAnnouncement::TYPE_AD => 'warning',
                        AppAnnouncement::TYPE_INFO => 'info',
                        AppAnnouncement::TYPE_WARNING => 'danger',
                        AppAnnouncement::TYPE_SUCCESS => 'success',
                        AppAnnouncement::TYPE_PROMO => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('target_platform')
                    ->label('SO')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        AppAnnouncement::PLATFORM_ANDROID => 'Android',
                        AppAnnouncement::PLATFORM_IOS => 'iOS',
                        default => 'Todas',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        AppAnnouncement::PLATFORM_ANDROID => 'success',
                        AppAnnouncement::PLATFORM_IOS => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('message')
                    ->label('Mensaje')
                    ->limit(45)
                    ->tooltip(fn (AppAnnouncement $record): ?string => $record->message)
                    ->placeholder('-'),

                TextColumn::make('hide_for_pro')
                    ->label('PRO')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Oculto a PRO' : 'Visible a todos')
                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),

                TextColumn::make('action_text')
                    ->label('Botón / Enlace')
                    ->placeholder('-')
                    ->formatStateUsing(function (?string $state, AppAnnouncement $record): string {
                        if ($record->isPlatformSpecific()) {
                            return 'Acciones por SO';
                        }

                        return $state ?: '-';
                    })
                    ->description(function (AppAnnouncement $record): ?string {
                        if ($record->isPlatformSpecific()) {
                            $parts = [];
                            if (filled($record->action_url_android)) {
                                $parts[] = 'Android: '.$record->action_url_android;
                            }
                            if (filled($record->action_url_ios)) {
                                $parts[] = 'iOS: '.$record->action_url_ios;
                            }

                            return empty($parts) ? null : implode(' · ', $parts);
                        }

                        return $record->action_url;
                    }),

                TextColumn::make('synced_to_firestore_at')
                    ->label('Última Sync')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Pendiente')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Modificado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Estado en la App')
                    ->placeholder('Todos')
                    ->trueLabel('Solo los publicados en vivo (enabled: true)')
                    ->falseLabel('Inactivos (enabled: false)'),

                SelectFilter::make('type')
                    ->label('Tipo de banner')
                    ->options([
                        AppAnnouncement::TYPE_AD => '📢 Anuncio Publicitario / Patrocinado',
                        AppAnnouncement::TYPE_INFO => 'ℹ️ Informativo',
                        AppAnnouncement::TYPE_WARNING => '⚠️ Aviso Importante',
                        AppAnnouncement::TYPE_SUCCESS => '✨ Novedad',
                        AppAnnouncement::TYPE_PROMO => '💜 Promoción ScoreBox',
                    ]),

                SelectFilter::make('target_platform')
                    ->label('Plataforma')
                    ->options([
                        AppAnnouncement::PLATFORM_ALL => '🌐 Todas',
                        AppAnnouncement::PLATFORM_ANDROID => '🤖 Android',
                        AppAnnouncement::PLATFORM_IOS => '🍎 iOS',
                    ]),

                TernaryFilter::make('hide_for_pro')
                    ->label('Exclusión de usuarios PRO')
                    ->placeholder('Todos')
                    ->trueLabel('Oculto a PRO')
                    ->falseLabel('Visible para todos'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nuevo Aviso / Banner')
                    ->icon('heroicon-o-plus'),

                Action::make('importFromFirestore')
                    ->label('Sincronizar desde Firestore')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->action(function (): void {
                        $count = AppAnnouncement::importAllFromFirestore();

                        if ($count > 0) {
                            Notification::make()
                                ->title('Avisos sincronizados')
                                ->body("Se han importado/actualizado {$count} avisos de la colección 'announcements' de Firestore.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Sin avisos')
                                ->body("No se encontraron documentos en la colección 'announcements' de Firestore.")
                                ->info()
                                ->send();
                        }
                    }),

                Action::make('deactivateAll')
                    ->label('Apagar todos los avisos')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('¿Apagar todos los avisos en la app?')
                    ->modalDescription('Todos los avisos quedarán marcados como enabled: false en Firestore. Podrás volver a activar cualquiera cuando quieras.')
                    ->action(function (): void {
                        AppAnnouncement::deactivateAllAndSync();

                        Notification::make()
                            ->title('Banners apagados')
                            ->body('Se han desactivado todos los avisos en la aplicación móvil.')
                            ->warning()
                            ->send();
                    }),
            ])
            ->actions([
                Action::make('duplicate')
                    ->label('Duplicar')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->action(function (AppAnnouncement $record): void {
                        /** @var AppAnnouncement $clone */
                        $clone = $record->replicate();
                        $clone->title = "{$record->title} (Copia)";
                        $clone->firestore_id = null;
                        $clone->is_active = false;
                        $clone->synced_to_firestore_at = null;
                        $clone->save();
                        $clone->syncToFirestore();

                        Notification::make()
                            ->title('Aviso duplicado')
                            ->body("Se ha creado una copia: {$clone->title}")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make()
                    ->after(function (AppAnnouncement $record): void {
                        $record->deleteFromFirestore();
                    }),
            ])
            ->defaultSort('is_active', 'desc');
    }
}
