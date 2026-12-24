<div class="space-y-4">
    <div class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Search actor, action, IP, request ID..."
            class="flex-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
        >
        <select
            wire:model.live="actionFilter"
            class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
        >
            <option value="">All actions</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}">{{ $action }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Time (IST)</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Actor</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">IP / Request ID</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                {{ $log->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, H:i:s') }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs font-medium text-slate-900">
                                {{ $log->action }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $log->actor?->email ?? 'System / Anonymous' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if ($log->subject_type)
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">
                                <div>{{ $log->ip_address ?? '—' }}</div>
                                @if ($log->request_id)
                                    <div class="truncate max-w-[180px]" title="{{ $log->request_id }}">{{ $log->request_id }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                No audit events recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-4 py-3">
            {{ $logs->links() }}
        </div>
    </div>
</div>
