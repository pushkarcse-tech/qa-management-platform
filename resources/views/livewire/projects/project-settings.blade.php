<div class="space-y-6">
    @if ($feedbackMessage)
        <x-ui.alert variant="success">{{ $feedbackMessage }}</x-ui.alert>
    @endif

    @if ($errorMessage)
        <x-ui.alert variant="error">{{ $errorMessage }}</x-ui.alert>
    @endif

    <x-ui.card>
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">General Settings</h3>
            <p class="text-xs text-slate-500">Project code <code class="font-mono">{{ $project->code }}</code> is immutable.</p>
        </x-slot:header>

        <form wire:submit="saveSettings" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input
                    label="Project name"
                    id="name"
                    type="text"
                    wire:model="name"
                    required
                    :error="$errors->first('name')"
                />

                <x-ui.input
                    label="Project code (locked)"
                    id="code"
                    type="text"
                    :value="$project->code"
                    disabled
                    class="bg-slate-50 font-mono text-slate-500"
                />
            </div>

            <x-ui.textarea
                label="Description"
                id="description"
                wire:model="description"
                rows="3"
                :error="$errors->first('description')"
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input
                    label="Start date"
                    id="startDate"
                    type="date"
                    wire:model="startDate"
                    :error="$errors->first('startDate')"
                />

                <x-ui.select
                    label="Display timezone"
                    id="timezone"
                    wire:model="timezone"
                    :error="$errors->first('timezone')"
                >
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}">{{ $tz }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="pt-1">
                <x-ui.button type="submit" wire:loading.attr="disabled">Save settings</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        @php
            $taxonomies = [
                ['type' => 'module', 'title' => 'Modules', 'prop' => 'newModuleName', 'items' => $project->modules, 'placeholder' => 'e.g. Billing'],
                ['type' => 'severity', 'title' => 'Severities', 'prop' => 'newSeverityName', 'items' => $project->severities, 'placeholder' => 'e.g. Blocker'],
                ['type' => 'priority', 'title' => 'Priorities', 'prop' => 'newPriorityName', 'items' => $project->priorities, 'placeholder' => 'e.g. P0 Critical'],
                ['type' => 'environment', 'title' => 'Environments', 'prop' => 'newEnvironmentName', 'items' => $project->environments, 'placeholder' => 'e.g. QA'],
            ];
        @endphp

        @foreach ($taxonomies as $tax)
            <x-ui.card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-slate-900">{{ $tax['title'] }}</h3>
                </x-slot:header>

                <div class="space-y-3">
                    <div class="divide-y divide-line rounded-md border border-line">
                        @forelse ($tax['items'] as $item)
                            <div class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                                <div class="min-w-0">
                                    <span class="font-medium {{ $item->is_active ? 'text-slate-900' : 'text-slate-400 line-through' }}">{{ $item->name }}</span>
                                    <span class="ml-1.5 font-mono text-[11px] text-slate-400">{{ $item->code }}</span>
                                </div>
                                <x-ui.button
                                    variant="ghost"
                                    size="xs"
                                    wire:click="toggleTaxonomy('{{ $tax['type'] }}', {{ $item->id }})"
                                >
                                    {{ $item->is_active ? 'Disable' : 'Enable' }}
                                </x-ui.button>
                            </div>
                        @empty
                            <p class="px-3 py-4 text-center text-xs text-slate-400">No items added yet.</p>
                        @endforelse
                    </div>

                    <form wire:submit="addTaxonomy('{{ $tax['type'] }}')" class="flex gap-2">
                        <input
                            type="text"
                            wire:model="{{ $tax['prop'] }}"
                            placeholder="{{ $tax['placeholder'] }}"
                            class="min-w-0 flex-1 rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        >
                        <x-ui.button type="submit" variant="secondary" size="sm">Add</x-ui.button>
                    </form>
                    @error($tax['prop'])
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </x-ui.card>
        @endforeach
    </div>
</div>
