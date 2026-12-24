<x-ui.card class="max-w-2xl">
    <x-slot:header>
        <h3 class="text-sm font-semibold text-slate-900">Project Details</h3>
        <p class="text-xs text-slate-500">
            Default D-18 severities (Critical, High, Medium, Low), priorities (P1–P4), and starter environments are created automatically.
        </p>
    </x-slot:header>

    <x-ui.alert variant="info" class="mb-5">
        Per <strong>D-05</strong>, creating a project does not automatically add you as a project member or grant content access. Assign members explicitly after creation.
    </x-ui.alert>

    <form wire:submit="save" class="space-y-4">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input
                label="Project name"
                id="name"
                type="text"
                wire:model="name"
                placeholder="Customer Portal"
                required
                :error="$errors->first('name')"
            />

            <x-ui.input
                label="Project code"
                id="code"
                type="text"
                wire:model="code"
                placeholder="PRJ"
                hint="2–16 uppercase letters/digits. Immutable after creation."
                required
                class="uppercase font-mono"
                :error="$errors->first('code')"
            />
        </div>

        <x-ui.textarea
            label="Description (optional)"
            id="description"
            wire:model="description"
            rows="3"
            placeholder="Brief scope or product overview..."
            :error="$errors->first('description')"
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input
                label="Start date (optional)"
                id="startDate"
                type="date"
                wire:model="startDate"
                :error="$errors->first('startDate')"
            />

            <x-ui.select
                label="Display timezone"
                id="timezone"
                wire:model="timezone"
                hint="Database timestamps are always stored in UTC."
                :error="$errors->first('timezone')"
            >
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}">{{ $tz }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
            <x-ui.button variant="secondary" :href="route('projects.index')">Cancel</x-ui.button>
            <x-ui.button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">Create project</span>
                <span wire:loading wire:target="save">Creating...</span>
            </x-ui.button>
        </div>
    </form>
</x-ui.card>
