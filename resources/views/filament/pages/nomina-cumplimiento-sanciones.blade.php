<x-filament-panels::page>
    <form wire:submit="consultarJornada" class="flex flex-wrap items-end gap-3">
    <div>
        <label for="fecha-jornada" class="block text-sm font-medium">
            Fecha de la jornada
        </label>

        <x-filament::input.wrapper>
            <x-filament::input
                id="fecha-jornada"
                type="date"
                wire:model="fechaJornada"
            />
        </x-filament::input.wrapper>

        @error('fechaJornada')
            <p class="text-sm text-danger-600">Seleccioná una fecha válida.</p>
        @enderror
    </div>

    <x-filament::button type="submit">Consultar jornada</x-filament::button>

    <x-filament::button
        type="button"
        color="gray"
        wire:click="verSaldosPendientes"
    >
        Ver saldos pendientes
    </x-filament::button>
</form>
    <x-filament::section>
        <div class="overflow-x-auto">
            @include('filament.disciplina.tabla-nomina-cumplimiento')
        </div>
    </x-filament::section>
</x-filament-panels::page>
