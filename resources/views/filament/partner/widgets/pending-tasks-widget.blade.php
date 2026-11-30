@php
    $tasks = $this->getPendingTasks();
@endphp

@if (!empty($tasks))
<x-filament-widgets::widget>
    <div class="rounded-xl border border-amber-300/60 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent p-5 shadow-sm dark:border-amber-500/30 dark:from-amber-500/15">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-amber-200/50 dark:border-amber-800/40">
            <div class="flex items-start gap-3">
                <div class="rounded-lg bg-amber-500/20 p-2 text-amber-600 dark:text-amber-400">
                    <x-filament::icon
                        icon="heroicon-o-clipboard-document-list"
                        class="h-6 w-6"
                    />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">
                            Tareas pendientes de configuración
                        </h3>
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">
                            {{ count($tasks) }} {{ count($tasks) === 1 ? 'pendiente' : 'pendientes' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">
                        Completa la información básica de tu entidad para tener tu ficha de partner lista y personalizada.
                    </p>
                </div>
            </div>

            <x-filament::button
                :href="route('filament.partner.auth.profile')"
                tag="a"
                color="gray"
                size="xs"
                icon="heroicon-m-cog-6-tooth"
            >
                Abrir perfil completo
            </x-filament::button>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-{{ count($tasks) > 2 ? '3' : count($tasks) }}">
            @foreach ($tasks as $task)
                <div class="flex flex-col justify-between rounded-lg border border-gray-200/80 bg-white/80 p-4 shadow-sm backdrop-blur transition hover:border-amber-400 dark:border-gray-800 dark:bg-gray-900/80">
                    <div>
                        <div class="flex items-center gap-2.5 mb-2">
                            <div class="rounded-md bg-amber-500/15 p-1.5 text-amber-600 dark:text-amber-400">
                                <x-filament::icon
                                    :icon="$task['icon']"
                                    class="h-4 w-4"
                                />
                            </div>
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 leading-snug">
                                {{ $task['title'] }}
                            </h4>
                        </div>
                        <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                            {{ $task['description'] }}
                        </p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <x-filament::button
                            :href="$task['action_url']"
                            tag="a"
                            color="warning"
                            size="sm"
                            class="w-full justify-center"
                            icon="heroicon-m-arrow-right"
                            icon-position="after"
                        >
                            {{ $task['action_label'] }}
                        </x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
@endif
