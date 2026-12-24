<x-ui.card class="max-w-3xl">
    <x-slot:header>
        <h3 class="text-sm font-semibold text-slate-900">{{ $isEditing ? 'Update Release' : 'New Release Milestone' }}</h3>
        <p class="text-xs text-slate-500">Version numbers are unique per project. Released or cancelled releases are locked.</p>
    </x-slot:header>

    <form wire:submit="save" class="space-y-4">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input label="Release name" id="name" wire:model="name" placeholder="Q1 Stability Release" required :error="$errors->first('name')" />
            <x-ui.input label="Version" id="version" wire:model="version" placeholder="v1.4.0" required :error="$errors->first('version')" />
        </div>

        <x-ui.input label="Planned release date (optional)" id="plannedReleaseDate" type="date" wire:model="plannedReleaseDate" :error="$errors->first('plannedReleaseDate')" />

        <x-ui.rich-text
            label="Release notes / description (optional)"
            model="description"
            :initial="$description"
            placeholder="Scope, deployment notes, and QA exit criteria..."
            min-height="120px"
            :error="$errors->first('description')"
        />

        <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
            <x-ui.button variant="secondary" :href="$isEditing ? route('projects.releases.show', [$project, $release]) : route('projects.releases.index', $project)">
                Cancel
            </x-ui.button>
            <x-ui.button type="submit" wire:loading.attr="disabled">
                {{ $isEditing ? 'Save changes' : 'Create release' }}
            </x-ui.button>
        </div>
    </form>
</x-ui.card>