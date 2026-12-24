<x-ui.card class="max-w-3xl">
    <x-slot:header>
        <h3 class="text-sm font-semibold text-slate-900">{{ $isEditing ? 'Update Ticket Details' : 'Ticket Details' }}</h3>
        <p class="text-xs text-slate-500">
            Include steps to reproduce, expected result, and actual result. Plain text is stored safely (rich-text editor and attachments are deferred per scope).
        </p>
    </x-slot:header>

    <form wire:submit="save" class="space-y-4">
        <x-ui.input
            label="Title"
            id="title"
            type="text"
            wire:model="title"
            maxlength="200"
            placeholder="Concise summary of the defect..."
            required
            :error="$errors->first('title')"
        />

        <x-ui.textarea
            label="Description (Steps to reproduce, Expected vs Actual)"
            id="description"
            wire:model="description"
            rows="6"
            placeholder="1. Go to...&#10;2. Click...&#10;Expected: ...&#10;Actual: ..."
            required
            :error="$errors->first('description')"
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.select label="Severity" id="severityId" wire:model="severityId" required :error="$errors->first('severityId')">
                <option value="">Select severity...</option>
                @foreach ($severities as $severity)
                    <option value="{{ $severity->id }}">{{ $severity->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Priority" id="priorityId" wire:model="priorityId" required :error="$errors->first('priorityId')">
                <option value="">Select priority...</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->id }}">{{ $priority->name }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.select label="Module (optional)" id="moduleId" wire:model="moduleId" :error="$errors->first('moduleId')">
                <option value="">None</option>
                @foreach ($modules as $module)
                    <option value="{{ $module->id }}">{{ $module->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Environment (optional)" id="environmentId" wire:model="environmentId" :error="$errors->first('environmentId')">
                <option value="">None</option>
                @foreach ($environments as $env)
                    <option value="{{ $env->id }}">{{ $env->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input
                label="Build / Version (optional)"
                id="buildVersion"
                type="text"
                wire:model="buildVersion"
                placeholder="e.g. v1.4.2"
                :error="$errors->first('buildVersion')"
            />
        </div>

        @if ($canAssign)
            <x-ui.select
                label="Assign QA Tester (optional)"
                id="assignedTesterId"
                wire:model="assignedTesterId"
                hint="Only active QA Testers in this project are eligible. Test-case assignments remain independent."
                :error="$errors->first('assignedTesterId')"
            >
                <option value="">Unassigned</option>
                @foreach ($testers as $tester)
                    <option value="{{ $tester->id }}">{{ $tester->name }} ({{ $tester->email }})</option>
                @endforeach
            </x-ui.select>
        @endif

        <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
            <x-ui.button variant="secondary" :href="$isEditing ? route('projects.tickets.show', [$project, $ticket]) : route('projects.tickets.index', $project)">
                Cancel
            </x-ui.button>
            <x-ui.button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">{{ $isEditing ? 'Save changes' : 'Create ticket' }}</span>
                <span wire:loading wire:target="save">Saving...</span>
            </x-ui.button>
        </div>
    </form>
</x-ui.card>
