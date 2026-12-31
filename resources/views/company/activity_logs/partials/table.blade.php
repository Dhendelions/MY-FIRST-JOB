<!-- MOBILE CARD VIEW (< 768px) -->
<div class="md:hidden divide-y divide-slate-100" x-data="{ expandedMobileLog: null }">
    @forelse($logs as $log)
        @php
            $badgeStyle = match($log->action) {
                'login' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'logout' => 'bg-slate-100 text-slate-700 border-slate-200',
                'user_created' => 'bg-sky-50 text-sky-700 border-sky-200',
                'user_updated' => 'bg-blue-50 text-blue-700 border-blue-200',
                'role_changed' => 'bg-purple-50 text-purple-700 border-purple-200',
                'user_activated' => 'bg-teal-50 text-teal-700 border-teal-200',
                'user_deactivated' => 'bg-rose-50 text-rose-700 border-rose-200',
                'password_reset' => 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200',
                'year_created' => 'bg-amber-50 text-amber-700 border-amber-200',
                'year_archived' => 'bg-orange-50 text-orange-700 border-orange-200',
                'year_restored' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                default => 'bg-slate-100 text-slate-700 border-slate-200'
            };
        @endphp
        <div class="p-4 space-y-2.5">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-[11px] shrink-0 border border-slate-200">
                        {{ strtoupper(substr($log->user_name ?? 'SYS', 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 text-xs truncate">{{ $log->user_name ?? 'Sistem' }}</p>
                        <p class="font-mono text-[10px] text-slate-400">{{ $log->created_at ? $log->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') : '-' }}</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold border shrink-0 {{ $badgeStyle }}">
                    {{ $log->action }}
                </span>
            </div>

            <p class="text-xs text-slate-700 leading-relaxed">{{ $log->description }}</p>

            <div class="flex items-center justify-between gap-2 text-[11px]">
                <div class="text-slate-500 truncate">
                    @if($log->resource_type)
                        <span class="font-semibold text-slate-700">{{ $log->resource_type }}</span>
                        @if($log->resource_id)
                            <span class="text-slate-400 font-mono">#{{ $log->resource_id }}</span>
                        @endif
                    @endif
                </div>
                @if(!empty($log->properties))
                    <button type="button" @click="expandedMobileLog = (expandedMobileLog === {{ $log->id }} ? null : {{ $log->id }})"
                            class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 font-semibold shrink-0">
                        <span x-text="expandedMobileLog === {{ $log->id }} ? 'Tutup Data' : 'Lihat Data'"></span>
                    </button>
                @endif
            </div>

            @if(!empty($log->properties))
                <div x-show="expandedMobileLog === {{ $log->id }}" x-cloak class="bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                    <pre class="text-[11px] font-mono text-slate-800 overflow-x-auto whitespace-pre-wrap">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            @endif
        </div>
    @empty
        <div class="p-8 text-center text-slate-400 text-xs">
            Belum ada catatan aktivitas log yang sesuai dengan filter ini.
        </div>
    @endforelse
</div>

<div class="hidden md:block overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm">
        <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 font-semibold text-[11px] uppercase tracking-wider">
                <th class="py-3 px-4">Waktu (WIB)</th>
                <th class="py-3 px-4">Aktor</th>
                <th class="py-3 px-4">Tindakan</th>
                <th class="py-3 px-4">Resource</th>
                <th class="py-3 px-4">Deskripsi Aktivitas</th>
                <th class="py-3 px-4 text-right">Detail</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100" x-data="{ expandedRow: null }">
            @forelse($logs as $log)
                @php
                    $badgeStyle = match($log->action) {
                        'login' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'logout' => 'bg-slate-100 text-slate-700 border-slate-200',
                        'user_created' => 'bg-sky-50 text-sky-700 border-sky-200',
                        'user_updated' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'role_changed' => 'bg-purple-50 text-purple-700 border-purple-200',
                        'user_activated' => 'bg-teal-50 text-teal-700 border-teal-200',
                        'user_deactivated' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'password_reset' => 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200',
                        'year_created' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'year_archived' => 'bg-orange-50 text-orange-700 border-orange-200',
                        'year_restored' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200'
                    };
                @endphp
                <tr class="hover:bg-slate-50/60 transition-colors">
                    <td class="py-3.5 px-4 font-mono text-xs text-slate-500 whitespace-nowrap">
                        {{ $log->created_at ? $log->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') : '-' }}
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-[11px] shrink-0 border border-slate-200">
                                {{ strtoupper(substr($log->user_name ?? 'SYS', 0, 2)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-slate-900 text-xs leading-tight">{{ $log->user_name ?? 'Sistem' }}</p>
                                @if($log->actor)
                                    <p class="text-[10px] text-slate-400 uppercase font-mono">{{ $log->actor->role }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold border {{ $badgeStyle }}">
                            {{ $log->action }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                        @if($log->resource_type)
                            <span class="font-semibold text-slate-800">{{ $log->resource_type }}</span>
                            @if($log->resource_id)
                                <span class="text-slate-400 font-mono">#{{ $log->resource_id }}</span>
                            @endif
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-700">
                        {{ $log->description }}
                    </td>
                    <td class="py-3.5 px-4 text-right">
                        @if(!empty($log->properties))
                            <button type="button" @click="expandedRow = (expandedRow === {{ $log->id }} ? null : {{ $log->id }})"
                                    class="text-xs font-semibold text-sky-600 hover:text-sky-800 transition-colors cursor-pointer">
                                <span x-text="expandedRow === {{ $log->id }} ? 'Tutup' : 'Lihat Data'"></span>
                            </button>
                        @else
                            <span class="text-slate-300 text-xs">-</span>
                        @endif
                    </td>
                </tr>
                @if(!empty($log->properties))
                    <tr x-show="expandedRow === {{ $log->id }}" x-cloak class="bg-slate-50/80">
                        <td colspan="6" class="p-4 border-t border-slate-100">
                            <div class="bg-white p-3.5 rounded-xl border border-slate-200">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Metadata Aktivitas (Sanitized / No Secrets)</p>
                                <pre class="text-xs font-mono text-slate-800 bg-slate-50 p-3 rounded-lg overflow-x-auto whitespace-pre-wrap">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-400 text-xs">
                        Belum ada catatan aktivitas log yang sesuai dengan filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($logs->hasPages())
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $logs->links() }}
    </div>
@endif
