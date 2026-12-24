<div class="space-y-4">
    <x-ui.card :padded="false">
        <x-slot:header>
            <h3 class="text-sm font-semibold text-slate-900">Recorded Events</h3>
            <p class="text-xs text-slate-500 tabular-nums">{{ $logs->total() }} {{ \Illuminate\Support\Str::plural('entry', $logs->total()) }}</p>
        </x-slot:header>
        <x-slot:actions>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search actor, action, IP, request ID..."
                class="w-full rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-64"
            >
            <select
                wire:model.live="actionFilter"
                class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
            >
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}">{{ $action }}</option>
                @endforeach
            </select>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Timestamp (IST)</th>
                        <th class="px-5 py-2.5">Action</th>
                        <th class="px-5 py-2.5">Actor</th>
                        <th class="px-5 py-2.5">Subject</th>
                        <th class="px-5 py-2.5">Details</th>
                        <th class="px-5 py-2.5">IP / Request ID</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/60">
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-600">
                                {{ $log->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, H:i:s') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @php
                                    $variant = str_starts_with($log->action, 'auth.global_bypass')
                                        ? 'warning'
                                        : (str_contains($log->action, 'failed') || str_contains($log->action, 'blocked') || str_contains($log->action, 'deactivated') || str_contains($log->action, 'removed')
                                            ? 'danger'
                                            : 'neutral');
                                @endphp
                                <x-ui.badge :variant="$variant" mono>{{ $log->action }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-700">
                                {{ $log->actor?->email ?? 'System / Anonymous' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600">
                                @if ($log->subject_type)
                                    {{ class_basename($log->subject_type) }} <span class="font-mono text-slate-400">#{{ $log->subject_id }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="max-w-xs px-5 py-3 text-[11px] text-slate-600">
                                @if (! empty($log->new_values))
                                    <div class="truncate font-mono" title="{{ json_encode($log->new_values) }}">
                                        {{ json_encode($log->new_values) }}
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-500">
                                <div>{{ $log->ip_address ?? '—' }}</div>
                                @if ($log->request_id)
                                    <div class="max-w-[160px] truncate text-slate-400" title="{{ $log->request_id }}">{{ $log->request_id }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state
                                    title="No audit events found"
                                    description="Events matching your filter will appear here once recorded."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <x-slot:footer>
                {{ $logs->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>
