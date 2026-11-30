@extends('layouts.app')

@section('title', 'Jejak Audit Sistem')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Jejak Audit Sistem (Audit Log)</h1>
            <p class="text-xs text-slate-500 mt-1">Pencatatan riwayat perubahan data, jejak aktor pengguna, dan keamanan operasional</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-purple-100 text-purple-800 border border-purple-200">
            Akses Khusus Admin
        </span>
    </div>

    <!-- Tabel Audit -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Aktor Pengguna</th>
                        <th class="py-3 px-4">Aksi</th>
                        <th class="py-3 px-4">Entitas Terkait</th>
                        <th class="py-3 px-4">Perubahan Data</th>
                        <th class="py-3 px-4">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-800">{{ optional($log->user)->name ?? 'Sistem' }}</span>
                                <span class="block text-[10px] text-slate-400">{{ optional($log->user)->role ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono
                                    {{ $log->action === 'CREATE' ? 'bg-emerald-100 text-emerald-800' :
                                       ($log->action === 'STATUS_CHANGE' ? 'bg-blue-100 text-blue-800' :
                                       ($log->action === 'EXCEPTION_RAISED' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700')) }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-medium text-slate-700">
                                {{ $log->entity_type }} #{{ $log->entity_id }}
                            </td>
                            <td class="py-3 px-4 font-mono text-[10px] max-w-sm truncate text-slate-600">
                                @if($log->new_values)
                                    {{ json_encode($log->new_values) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-400 text-[10px]">
                                {{ $log->ip_address }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-400">Tidak ada data audit yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">
            {{ $logs->links() }}
        </div>
    </div>

</div>
@endsection
