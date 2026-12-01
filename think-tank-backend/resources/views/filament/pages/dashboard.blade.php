<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6">
        <div class="col-span-full">
            <x-filament::section>
                <x-slot name="heading">
                    Bienvenue, {{ auth()->user()?->full_name ?? auth()->user()?->name ?? 'Utilisateur' }} !
                </x-slot>

                <x-slot name="description">
                    Voici un aperçu de votre plateforme Think Tank.
                </x-slot>

                <div class="text-sm text-gray-600 dark:text-gray-400">
                    Dernière activité : {{ auth()->user()?->updated_at?->diffForHumans() ?? 'Jamais connecté' }}
                </div>
            </x-filament::section>
        </div>




    </div>
</x-filament-panels::page>
