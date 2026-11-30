<?php

declare(strict_types=1);

namespace App\Filament\Partner\Widgets;

use App\Models\Partner;
use App\Models\PartnerUser;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class PartnerPendingTasksWidget extends Widget
{
    protected string $view = 'filament.partner.widgets.pending-tasks-widget';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        /** @var PartnerUser|null $user */
        $user = Auth::guard('partner')->user();
        $partner = $user?->partner;

        if (! $partner) {
            return false;
        }

        return count(static::getTasksForPartner($partner)) > 0;
    }

    /**
     * @return array<int, array{id: string, title: string, description: string, icon: string, action_label: string, action_url: string}>
     */
    public static function getTasksForPartner(?Partner $partner): array
    {
        if (! $partner) {
            return [];
        }

        $tasks = [];
        $profileUrl = route('filament.partner.auth.profile');

        // 1. Indicar el sitio web o URL de perfil
        if (blank($partner->website)) {
            $tasks[] = [
                'id' => 'website',
                'title' => 'Indicar el sitio web o URL de perfil',
                'description' => 'Añade la dirección de tu página web, tienda online o perfil social para que tus clientes y alumnos te identifiquen.',
                'icon' => 'heroicon-m-globe-alt',
                'action_label' => 'Añadir web',
                'action_url' => $profileUrl,
            ];
        }

        // 2. Subir el logo
        if (blank($partner->logo_url)) {
            $tasks[] = [
                'id' => 'logo',
                'title' => 'Subir el logo de tu entidad',
                'description' => 'Sube el logotipo oficial de tu tienda o academia para personalizar tu panel y los materiales descargables de ScoreBox.',
                'icon' => 'heroicon-m-photo',
                'action_label' => 'Subir logo',
                'action_url' => $profileUrl,
            ];
        }

        // 3. Completar Datos de Contacto y Ubicación
        $isContactLocationIncomplete = blank($partner->phone)
            || blank($partner->address)
            || blank($partner->city)
            || blank($partner->postal_code);

        if ($isContactLocationIncomplete) {
            $missing = [];
            if (blank($partner->phone)) {
                $missing[] = 'teléfono';
            }
            if (blank($partner->address)) {
                $missing[] = 'dirección';
            }
            if (blank($partner->city)) {
                $missing[] = 'ciudad';
            }
            if (blank($partner->postal_code)) {
                $missing[] = 'código postal';
            }

            $missingText = ! empty($missing) ? 'Campos pendientes: ' . implode(', ', $missing) . '.' : '';

            $tasks[] = [
                'id' => 'contact_location',
                'title' => 'Completar Datos de Contacto y Ubicación',
                'description' => 'Introduce los datos completos de localización y contacto de tu establecimiento para liquidaciones y facturación. ' . $missingText,
                'icon' => 'heroicon-m-map-pin',
                'action_label' => 'Completar datos',
                'action_url' => $profileUrl,
            ];
        }

        return $tasks;
    }

    /**
     * @return array<int, array{id: string, title: string, description: string, icon: string, action_label: string, action_url: string}>
     */
    public function getPendingTasks(): array
    {
        /** @var PartnerUser|null $user */
        $user = Auth::guard('partner')->user();

        return static::getTasksForPartner($user?->partner);
    }
}
