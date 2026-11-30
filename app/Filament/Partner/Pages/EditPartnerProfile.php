<?php

declare(strict_types=1);

namespace App\Filament\Partner\Pages;

use App\Models\PartnerUser;
use BackedEnum;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class EditPartnerProfile extends EditProfile
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Perfil de la Entidad';

    protected static ?string $title = 'Perfil y Datos de la Entidad';

    protected static ?string $slug = 'perfil';

    protected static bool $isDiscovered = false;

    protected static ?int $navigationSort = 10;

    protected Width|string|null $maxWidth = Width::SevenExtraLarge;

    public static function isSimple(): bool
    {
        return false;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->inlineLabel(false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identidad y Logotipo')
                    ->description('Personaliza la imagen y el nombre con el que se identificará tu academia o tienda en ScoreBox.')
                    ->schema([
                        FileUpload::make('logo_url')
                            ->label('Logotipo de la Entidad')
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
                            ->helperText('Sube el logo de tu entidad. Puedes recortarlo y ajustarlo pulsando el icono del editor.')
                            ->columnSpanFull(),

                        TextInput::make('partner_name')
                            ->label('Nombre de la Entidad / Academia')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('website')
                            ->label('Sitio Web')
                            ->url()
                            ->placeholder('https://www.tuweb.com')
                            ->maxLength(255),

                        TextInput::make('instagram')
                            ->label('Perfil de Instagram')
                            ->prefix('@')
                            ->placeholder('tu_tienda')
                            ->maxLength(100)
                            ->helperText('Opcional. Aparecerá en tus carteles y gráficos para redes sociales.'),
                    ])
                    ->columns(2),

                Section::make('Datos de Contacto y Ubicación')
                    ->description('Información de localización y contacto de tu academia o establecimiento.')
                    ->schema([
                        TextInput::make('phone')
                            ->label('Teléfono de Contacto')
                            ->tel()
                            ->maxLength(50)
                            ->placeholder('+34 600 000 000'),

                        TextInput::make('address')
                            ->label('Dirección / Sede')
                            ->maxLength(255)
                            ->placeholder('Calle Principal 10'),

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
                            ->default('España'),
                    ])
                    ->columns(2),

                Section::make('Credenciales de Acceso al Panel')
                    ->description('Tus datos de usuario para iniciar sesión en esta plataforma.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre del Responsable / Contacto')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Correo Electrónico (Login)')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(PartnerUser::class, 'email', fn () => $this->getUser()),

                        TextInput::make('password')
                            ->label('Nueva Contraseña')
                            ->password()
                            ->revealable()
                            ->minLength(6)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Déjalo en blanco si no deseas cambiar tu contraseña actual.'),
                    ])
                    ->columns(2),
            ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var PartnerUser $user */
        $user = $this->getUser();
        $partner = $user->partner;

        if ($partner) {
            $data['partner_name'] = $partner->name;
            $data['logo_url'] = $partner->logo_url;
            $data['phone'] = $partner->phone;
            $data['website'] = $partner->website;
            $data['instagram'] = $partner->instagram;
            $data['address'] = $partner->address;
            $data['city'] = $partner->city;
            $data['postal_code'] = $partner->postal_code;
            $data['country'] = $partner->country;
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var PartnerUser $record */
        $userAttributes = [
            'name' => $data['name'] ?? $record->name,
            'email' => $data['email'] ?? $record->email,
        ];

        if (! empty($data['password'])) {
            $userAttributes['password'] = Hash::make($data['password']);
        }

        $record->update($userAttributes);

        $partner = $record->partner;
        if ($partner) {
            $partner->update([
                'name' => $data['partner_name'] ?? $partner->name,
                'logo_url' => $data['logo_url'] ?? $partner->logo_url,
                'contact_email' => $data['email'] ?? $partner->contact_email,
                'phone' => $data['phone'] ?? null,
                'website' => $data['website'] ?? null,
                'instagram' => $data['instagram'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'country' => $data['country'] ?? null,
            ]);
        }

        return $record;
    }
}
