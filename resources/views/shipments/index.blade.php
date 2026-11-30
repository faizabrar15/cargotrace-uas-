@extends('layouts.app')

@section('title', 'Daftar Pengiriman Kargo')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Pengiriman Kargo</h1>
            <p class="text-xs text-slate-500 mt-1">Pencarian multi-kriteria, filter data server-side & manajemen status pengiriman</p>
        </div>
        @if(Auth::user()->isOperator() || Auth::user()->isAdmin())
        <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow transition self-start sm:self-auto">
            <i data-feather="plus" class="w-4 h-4"></i>
            <span>Tambah Pengiriman</span>
        </a>
        @endif
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
            <!-- Kata Kunci -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Cari No. Resi / Jenis Kargo</label>
                <div class="relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="CT-2024..., Tekstil, Elektronik..."
                        class="w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <i data-feather="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5"></i>
                </div>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Status Kargo</label>
                <select name="status" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach(['CREATED' => 'Baru Dibuat (CREATED)', 'BOOKED' => 'Telah Dipesan (BOOKED)', 'PICKED_UP' => 'Telah Dimuat (PICKED_UP)', 'IN_TRANSIT' => 'Dalam Perjalanan (IN_TRANSIT)', 'OUT_FOR_DELIVERY' => 'Kurir Menuju Lokasi (OUT_FOR_DELIVERY)', 'DELIVERED' => 'Telah Terkirim (DELIVERED)', 'CANCELLED' => 'Dibatalkan (CANCELLED)'] as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Ekspedisi (Carrier) -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Ekspedisi (Carrier)</label>
                <select name="carrier_id" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Semua Ekspedisi</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" {{ request('carrier_id') == $carrier->id ? 'selected' : '' }}>{{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status Keterlambatan -->
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Keterlambatan (Delay)</label>
                <select name="delayed" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Semua</option>
                    <option value="yes" {{ request('delayed') === 'yes' ? 'selected' : '' }}>Terlambat Saja</option>
                    <option value="no" {{ request('delayed') === 'no' ? 'selected' : '' }}>Tepat Waktu Saja</option>
                </select>
            </div>

            <!-- Tombol Filter -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow transition">
                    Filter
                </button>
                <a href="{{ route('shipments.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition" title="Reset">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Tabel Pengiriman -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">No. Resi Kargo</th>
                        <th class="py-3 px-4">Customer</th>
                        <th class="py-3 px-4">Ekspedisi</th>
                        <th class="py-3 px-4">Rute (Asal &rarr; Tujuan)</th>
                        <th class="py-3 px-4">Jenis & Berat</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Estimasi Tiba (ETA)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4 font-bold text-blue-600">
                                <a href="{{ route('shipments.show', $shipment->id) }}">{{ $shipment->shipment_number }}</a>
                                <span class="block text-[10px] text-slate-400 font-normal">Dibuat {{ $shipment->created_at->format('d M Y') }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-slate-800">{{ $shipment->customer->name }}</span>
                                <span class="block text-[10px] text-slate-400">{{ $shipment->customer->company ?? 'Customer Pribadi' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-700">
                                {{ $shipment->carrier->name }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5 font-semibold text-slate-800">
                                    <span>{{ $shipment->origin->city }} ({{ $shipment->origin->code }})</span>
                                    <i data-feather="arrow-right" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>{{ $shipment->destination->city }} ({{ $shipment->destination->code }})</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                <span class="font-medium">{{ $shipment->cargo_type }}</span>
                                <span class="block text-[10px] text-slate-400">{{ number_format($shipment->weight_kg) }} kg &bull; {{ $shipment->volume_cbm ?? '-' }} CBM</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800' :
                                       ($shipment->status === 'IN_TRANSIT' ? 'bg-blue-100 text-blue-800' :
                                       ($shipment->status === 'CANCELLED' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700')) }}">
                                    {{ $shipment->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($shipment->is_delayed)
                                    <div class="text-rose-600 font-bold text-[11px] flex items-center gap-1">
                                        <i data-feather="alert-circle" class="w-3.5 h-3.5"></i>
                                        <span>+{{ round($shipment->delay_minutes / 60, 1) }} Jam ({{ $shipment->delay_severity }})</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 block">ETA: {{ \Carbon\Carbon::parse($shipment->estimated_arrival)->format('d M, H:i') }}</span>
                                @else
                                    <div class="text-emerald-600 font-semibold text-[11px] flex items-center gap-1">
                                        <i data-feather="check" class="w-3.5 h-3.5"></i>
                                        <span>Sesuai Jadwal</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 block">ETA: {{ \Carbon\Carbon::parse($shipment->estimated_arrival)->format('d M, H:i') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('shipments.show', $shipment->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 rounded-lg text-xs font-semibold transition">
                                    <i data-feather="map-pin" class="w-3.5 h-3.5"></i>
                                    <span>Lacak</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-slate-400">
                                <i data-feather="inbox" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                Tidak ada data pengiriman yang cocok dengan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-200">
            {{ $shipments->links() }}
        </div>
    </div>

</div>
@endsection
