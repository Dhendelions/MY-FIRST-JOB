<!-- MOBILE CARD VIEW (< 768px) -->
<div class="md:hidden divide-y divide-slate-100">
    @forelse($users as $u)
        @php
            $isOwner = $u->isOwner();
            $isActive = $u->isActive();
        @endphp
        <div class="p-4 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl {{ $isOwner ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-sky-100 text-sky-800 border border-sky-200' }} flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr($u->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 text-sm leading-tight truncate">{{ $u->name }}</p>
                        <p class="text-[11px] font-mono text-slate-500 truncate mt-0.5">{{ $u->email }}</p>
                        @if($u->whatsapp)
                            <p class="text-[11px] text-slate-400 truncate">{{ $u->whatsapp }}</p>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    @if($isOwner)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">OWNER</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200">ADMIN</span>
                    @endif
                    @if($isActive)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Nonaktif
                        </span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-500 bg-slate-50/80 rounded-xl p-2.5 border border-slate-100">
                <div>
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Terdaftar</span>
                    <span class="font-medium text-slate-700">{{ $u->created_at ? $u->created_at->setTimezone('Asia/Jakarta')->format('d M Y') : '-' }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Terakhir Aktif</span>
                    <span class="font-medium text-slate-700">{{ $u->last_active_at ? $u->last_active_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') : 'Belum pernah' }}</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <button type="button" @click="openEditUser({{ json_encode($u) }})"
                        class="flex-1 min-w-[78px] inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 text-xs font-semibold transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Edit</span>
                </button>
                <button type="button" @click="openChangeRole({{ json_encode($u) }})"
                        class="flex-1 min-w-[78px] inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-amber-50 text-slate-700 hover:text-amber-700 text-xs font-semibold transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    <span>Peran</span>
                </button>
                <button type="button" @click="openResetPassword({{ json_encode($u) }})"
                        class="flex-1 min-w-[88px] inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-purple-50 text-slate-700 hover:text-purple-700 text-xs font-semibold transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                    <span>Password</span>
                </button>
                @if(Auth::id() !== $u->id)
                    <form action="{{ route('company.users.toggle-status', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ $isActive ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' }}')">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center px-2.5 py-2 rounded-xl {{ $isActive ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }} text-xs font-semibold">
                            {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                    <form action="{{ route('company.users.destroy', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}? Tindakan ini hanya menghapus data personal dan relasi akun, tetapi tidak menghapus workspace atau data organisasi yang dibagikan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                title="Hapus Akun"
                                class="inline-flex items-center justify-center p-2 rounded-xl bg-red-50 text-red-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="p-8 text-center text-slate-400 text-xs">
            Tidak ada pengguna ditemukan dengan kriteria pencarian ini.
        </div>
    @endforelse
</div>

<div class="hidden md:block overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm">
        <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 font-semibold text-[11px] uppercase tracking-wider">
                <th class="py-3 px-4">Pengguna</th>
                <th class="py-3 px-4">Kontak</th>
                <th class="py-3 px-4">Peran</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4">Terdaftar</th>
                <th class="py-3 px-4">Terakhir Aktif</th>
                <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($users as $u)
                @php
                    $isOwner = $u->isOwner();
                    $isActive = $u->isActive();
                @endphp
                <tr class="hover:bg-slate-50/60 transition-colors">
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl {{ $isOwner ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-sky-100 text-sky-800 border border-sky-200' }} flex items-center justify-center font-bold text-xs shrink-0">
                                {{ strtoupper(substr($u->name, 0, 2)) }}
                            </div>
                            <div>
                                <p class="font-bold text-slate-900 leading-tight">{{ $u->name }}</p>
                                <p class="text-[11px] text-slate-400">ID: #{{ $u->id }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-slate-600">
                        <p class="font-mono text-xs">{{ $u->email }}</p>
                        @if($u->whatsapp)
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $u->whatsapp }}</p>
                        @endif
                    </td>
                    <td class="py-3.5 px-4">
                        @if($isOwner)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                <svg class="w-3 h-3 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                                OWNER
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800 border border-sky-200">
                                ADMIN
                            </span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4">
                        @if($isActive)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Nonaktif
                            </span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-slate-500 text-xs">
                        {{ $u->created_at ? $u->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') : '-' }}
                    </td>
                    <td class="py-3.5 px-4 text-slate-500 text-xs">
                        {{ $u->last_active_at ? $u->last_active_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') : 'Belum pernah' }}
                    </td>
                    <td class="py-3.5 px-4 text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <button type="button" @click="openEditUser({{ json_encode($u) }})"
                                    title="Edit Informasi"
                                    class="p-1.5 text-slate-400 hover:text-sky-600 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </button>

                            <button type="button" @click="openChangeRole({{ json_encode($u) }})"
                                    title="Ubah Peran"
                                    class="p-1.5 text-slate-400 hover:text-amber-600 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            </button>

                            <button type="button" @click="openResetPassword({{ json_encode($u) }})"
                                    title="Reset Password"
                                    class="p-1.5 text-slate-400 hover:text-purple-600 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                            </button>

                            @if(Auth::id() !== $u->id)
                                <form action="{{ route('company.users.toggle-status', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ $isActive ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' }}')">
                                    @csrf
                                    <button type="submit"
                                            title="{{ $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                            class="p-1.5 text-slate-400 {{ $isActive ? 'hover:text-rose-600' : 'hover:text-emerald-600' }} rounded-lg hover:bg-slate-100 transition-colors cursor-pointer">
                                        @if($isActive)
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        @endif
                                    </button>
                                </form>

                                <form action="{{ route('company.users.destroy', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}? Tindakan ini hanya menghapus data personal dan relasi akun, tetapi tidak menghapus workspace atau data organisasi yang dibagikan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Hapus Akun"
                                            class="p-1.5 text-slate-400 hover:text-red-600 rounded-lg hover:bg-red-50 transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-400 text-xs">
                        Tidak ada pengguna ditemukan dengan kriteria pencarian ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($users->hasPages())
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $users->links() }}
    </div>
@endif
