@php
    $tasks = $this->getPendingTasks();
@endphp

@if (!empty($tasks))
<x-filament-widgets::widget>
    <x-filament::section
        icon="heroicon-o-clipboard-document-check"
        icon-color="warning"
    >
        <x-slot name="heading">
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                <span style="font-weight: 700;">Tareas pendientes de configuración</span>
                <x-filament::badge color="warning" size="sm">
                    {{ count($tasks) }} {{ count($tasks) === 1 ? 'pendiente' : 'pendientes' }}
                </x-filament::badge>
            </div>
        </x-slot>

        <x-slot name="description">
            Completa la información básica de tu entidad para tener tu ficha de partner lista y personalizada.
        </x-slot>

        <x-slot name="afterHeader">
            <x-filament::button
                :href="route('filament.partner.auth.profile')"
                tag="a"
                color="gray"
                size="xs"
                icon="heroicon-m-user"
            >
                Abrir perfil
            </x-filament::button>
        </x-slot>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-top: 0.5rem;">
            @foreach ($tasks as $task)
                <div style="display: flex; flex-direction: column; justify-content: space-between; border-radius: 0.75rem; border: 1px solid rgba(156, 163, 175, 0.25); background: rgba(243, 244, 246, 0.45); padding: 1.15rem; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.03);">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.6rem;">
                            <div style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; background: rgba(245, 158, 11, 0.15); color: #d97706; flex-shrink: 0;">
                                <x-filament::icon
                                    :icon="$task['icon']"
                                    style="width: 20px; height: 20px;"
                                />
                            </div>
                            <h4 style="font-size: 0.9rem; font-weight: 700; line-height: 1.25; margin: 0; color: inherit;">
                                {{ $task['title'] }}
                            </h4>
                        </div>
                        <p style="font-size: 0.82rem; color: #6b7280; line-height: 1.45; margin: 0;">
                            {{ $task['description'] }}
                        </p>
                    </div>

                    <div style="margin-top: 1.2rem; padding-top: 0.8rem; border-top: 1px solid rgba(156, 163, 175, 0.2);">
                        <x-filament::button
                            :href="$task['action_url']"
                            tag="a"
                            color="primary"
                            size="sm"
                            icon="heroicon-m-arrow-right"
                            icon-position="after"
                            style="width: 100%; justify-content: center;"
                        >
                            {{ $task['action_label'] }}
                        </x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
@endif
