<x-ui.card class="max-w-3xl">
    <x-slot:header>
        <h3 class="text-sm font-semibold text-slate-900">{{ $isEditing ? 'Update Test Case' : 'Test Case Definition' }}</h3>
        <p class="text-xs text-slate-500">Define preconditions, clear execution steps, and expected results.</p>
    </x-slot:header>

    <form wire:submit="save" class="space-y-4">
        <x-ui.input
            label="Title"
            id="title"
            type="text"
            wire:model="title"
            maxlength="200"
            placeholder="Verify password reset rejects weak passwords"
            required
            :error="$errors->first('title')"
        />

        <x-ui.textarea
            label="Description (optional)"
            id="description"
            wire:model="description"
            rows="2"
            :error="$errors->first('description')"
        />

        <x-ui.textarea
            label="Preconditions (optional)"
            id="preconditions"
            wire:model="preconditions"
            rows="2"
            placeholder="Active test account exists..."
            :error="$errors->first('preconditions')"
        />

        <x-ui.textarea
            label="Test steps"
            id="testSteps"
            wire:model="testSteps"
            rows="4"
            placeholder="1. Open reset link&#10;2. Enter weak password&#10;3. Submit form"
            required
            :error="$errors->first('testSteps')"
        />

        <x-ui.textarea
            label="Expected result"
            id="expectedResult"
            wire:model="expectedResult"
            rows="3"
            placeholder="Validation error explains 12-character minimum requirement."
            required
            :error="$errors->first('expectedResult')"
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.select label="Priority" id="priorityId" wire:model="priorityId" required :error="$errors->first('priorityId')">
                <option value="">Select priority...</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->id }}">{{ $priority->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select
                label="Assign to QA Tester (optional)"
                id="assignedTesterId"
                wire:model="assignedTesterId"
                hint="Active QA Testers in this project. Independent of the ticket's assigned tester."
                :error="$errors->first('assignedTesterId')"
            >
                <option value="">Unassigned (Ready)</option>
                @foreach ($testers as $tester)
                    <option value="{{ $tester->id }}">{{ $tester->name }} ({{ $tester->email }})</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
            <x-ui.button variant="secondary" :href="$isEditing ? route('projects.test-cases.show', [$project, $testCase]) : route('projects.tickets.show', [$project, $ticket])">
                Cancel
            </x-ui.button>
            <x-ui.button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">{{ $isEditing ? 'Save changes' : 'Create test case' }}</span>
                <span wire:loading wire:target="save">Saving...</span>
            </x-ui.button>
        </div>
    </form>
</x-ui.card>
