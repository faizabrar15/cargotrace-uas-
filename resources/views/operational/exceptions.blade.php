@extends('layouts.app')

@section('title', 'Pusat Kendala Operasional')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pusat Manajemen Kendala (Exceptions)</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau, investigasi, dan selesaikan kendala pengiriman logistik</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('operational.exceptions') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Status Kendala</label>
                <select name="status" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    <option value="">Semua Status</option>
                    <option value="OPEN" {{ request('status') === 'OPEN' ? 'selected' : '' }}>Terbuka (OPEN)</option>
                    <option value="INVESTIGATING" {{ request('status') === 'INVESTIGATING' ? 'selected' : '' }}>Sedang Diselidiki (INVESTIGATING)</option>
                    <option value="RESOLVED" {{ request('status') === 'RESOLVED' ? 'selected' : '' }}>Telah Selesai (RESOLVED)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Kategori Kendala</label>
                <select name="type" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    <option value="">Semua Kategori</option>
                    <option value="CUSTOMS_HOLD">Tertahan Bea Cukai (CUSTOMS_HOLD)</option>
                    <option value="WEATHER_DELAY">Gangguan Cuaca (WEATHER_DELAY)</option>
                    <option value="PORT_CONGESTION">Kepadatan Pelabuhan (PORT_CONGESTION)</option>
                    <option value="DAMAGED">Kargo Rusak (DAMAGED)</option>
                    <option value="MISROUTED">Salah Rute (MISROUTED)</option>
                    <option value="DOCUMENTATION_ISSUE">Masalah Berkas (DOCUMENTATION_ISSUE)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Tingkat Keparahan</label>
                <select name="severity" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    <option value="">Semua Tingkatan</option>
                    <option value="LOW">Rendah (LOW)</option>
                    <option value="MEDIUM">Sedang (MEDIUM)</option>
                    <option value="HIGH">Tinggi (HIGH)</option>
                    <option value="CRITICAL">Kritis (CRITICAL)</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow">Filter</button>
                <a href="{{ route('operational.exceptions') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Kendala -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">No. Resi Kargo</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Keparahan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Uraian Kendala</th>
                        <th class="py-3 px-4">Waktu Terdeteksi</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($exceptions as $exc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-bold text-blue-600">
                                <a href="{{ route('shipments.show', $exc->shipment_id) }}">{{ $exc->shipment->shipment_number }}</a>
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $exc->type }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $exc->severity === 'CRITICAL' || $exc->severity === 'HIGH' ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $exc->severity }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $exc->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $exc->status === 'RESOLVED' ? 'SELESAI' : $exc->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-600 max-w-xs truncate">{{ $exc->description }}</td>
                            <td class="py-3 px-4 text-slate-400">{{ $exc->detected_at->format('d M, H:i') }}</td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('shipments.show', $exc->shipment_id) }}" class="text-blue-600 hover:underline font-semibold">
                                    Buka Kargo &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">Tidak ada kendala operasional yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">
            {{ $exceptions->links() }}
        </div>
    </div>

</div>
@endsection
