@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="space-y-6">

    <!-- Header Atas -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Operasional Kargo</h1>
            <p class="text-xs text-slate-500 mt-1">Pemantauan kargo waktu nyata, metrik keterlambatan, dan status perjalanan logistik</p>
        </div>
        <div class="flex items-center gap-3">
            @if(Auth::user()->isOperator() || Auth::user()->isAdmin())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow transition">
                <i data-feather="plus" class="w-4 h-4"></i>
                <span>Tambah Pengiriman</span>
            </a>
            @endif
            <a href="{{ route('shipments.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold shadow-sm transition">
                <i data-feather="list" class="w-4 h-4"></i>
                <span>Semua Pengiriman</span>
            </a>
        </div>
    </div>

    <!-- Kartu Metrik Ringkasan Data -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- Total -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pengiriman</span>
                <i data-feather="package" class="w-5 h-5 text-blue-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ number_format($totalShipments) }}</p>
            <div class="mt-2 text-xs text-slate-500">
                Seluruh kargo terdaftar
            </div>
        </div>

        <!-- Dalam Perjalanan -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dalam Perjalanan</span>
                <i data-feather="navigation" class="w-5 h-5 text-amber-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-amber-600 mt-2">{{ number_format($inTransitShipments) }}</p>
            <div class="mt-2 text-xs text-slate-500">
                Sedang bergerak di rute
            </div>
        </div>

        <!-- Terkirim -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Telah Terkirim</span>
                <i data-feather="check-circle" class="w-5 h-5 text-emerald-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-emerald-600 mt-2">{{ number_format($deliveredShipments) }}</p>
            <div class="mt-2 text-xs text-emerald-700 font-medium">
                {{ $onTimeRate }}% Ketepatan Waktu
            </div>
        </div>

        <!-- Terlambat (Delayed) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Keterlambatan</span>
                <i data-feather="clock" class="w-5 h-5 text-rose-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-rose-600 mt-2">{{ number_format($delayedShipments) }}</p>
            <div class="mt-2 text-xs text-rose-600 font-medium">
                {{ $delayRate }}% Rasio Keterlambatan
            </div>
        </div>

        <!-- Kendala / Exceptions Aktif -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kendala Aktif</span>
                <i data-feather="alert-octagon" class="w-5 h-5 text-purple-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-purple-600 mt-2">{{ number_format($openExceptions) }}</p>
            <div class="mt-2 text-xs text-slate-500">
                Perlu tindak lanjut
            </div>
        </div>
    </div>

    <!-- Baris Grafik Chart.js -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Grafik Status -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i data-feather="pie-chart" class="w-4 h-4 text-blue-600"></i>
                Sebaran Kargo Berdasarkan Status
            </h3>
            <div class="h-64 relative flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Grafik Carrier -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i data-feather="bar-chart-2" class="w-4 h-4 text-blue-600"></i>
                Jumlah Kargo Berdasarkan Kurir / Ekspedisi (Carrier)
            </h3>
            <div class="h-64 relative">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Kendala Operasional & Pengiriman Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kendala Aktif -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-1">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-feather="alert-triangle" class="w-4 h-4 text-amber-500"></i>
                    Kendala Operasional Terbuka
                </h3>
                <a href="{{ route('operational.exceptions') }}" class="text-xs text-blue-600 hover:underline">Lihat Semua</a>
            </div>

            @if($recentExceptions->isEmpty())
                <div class="text-center py-8 text-slate-400 text-xs">
                    <i data-feather="shield-check" class="w-8 h-8 mx-auto text-emerald-400 mb-2"></i>
                    Tidak ada kendala operasional. Semua rute lancar!
                </div>
            @else
                <div class="space-y-3">
                    @foreach($recentExceptions as $exc)
                        <div class="p-3 rounded-xl border border-rose-100 bg-rose-50/50 text-xs">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-rose-800">{{ $exc->type }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $exc->severity === 'HIGH' || $exc->severity === 'CRITICAL' ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $exc->severity }}
                                </span>
                            </div>
                            <p class="text-slate-600 line-clamp-2">{{ $exc->description }}</p>
                            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400 border-t border-rose-100/80 pt-1.5">
                                <span>{{ $exc->shipment->shipment_number }}</span>
                                <a href="{{ route('shipments.show', $exc->shipment_id) }}" class="text-blue-600 font-semibold hover:underline">Periksa &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Tabel Pengiriman Terbaru -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-feather="truck" class="w-4 h-4 text-blue-600"></i>
                    Pengiriman Kargo Terbaru
                </h3>
                <a href="{{ route('shipments.index') }}" class="text-xs text-blue-600 hover:underline">Semua Data &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">No. Resi Kargo</th>
                            <th class="py-2.5 px-3">Rute</th>
                            <th class="py-2.5 px-3">Ekspedisi</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Estimasi (ETA)</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentShipments as $shipment)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3 px-3 font-semibold text-blue-600">
                                    <a href="{{ route('shipments.show', $shipment->id) }}">{{ $shipment->shipment_number }}</a>
                                    <span class="block text-[10px] text-slate-400 font-normal">{{ $shipment->cargo_type }}</span>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-1.5 text-slate-700 font-medium">
                                        <span>{{ $shipment->origin->city }}</span>
                                        <i data-feather="arrow-right" class="w-3 h-3 text-slate-400"></i>
                                        <span>{{ $shipment->destination->city }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-slate-600">{{ $shipment->carrier->name }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold
                                        {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800' :
                                           ($shipment->status === 'IN_TRANSIT' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $shipment->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    @if($shipment->is_delayed)
                                        <span class="inline-flex items-center gap-1 text-rose-600 font-bold text-[11px]">
                                            <i data-feather="alert-circle" class="w-3 h-3"></i>
                                            TERLAMBAT ({{ $shipment->delay_severity }})
                                        </span>
                                    @else
                                        <span class="text-emerald-600 font-medium text-[11px]">Sesuai Jadwal</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <a href="{{ route('shipments.show', $shipment->id) }}" class="p-1.5 text-slate-400 hover:text-blue-600 inline-block" title="Lacak">
                                        <i data-feather="eye" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-400">Belum ada pengiriman terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    // Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusLabels = {!! json_encode(array_keys($statusCounts)) !!};
    const statusData = {!! json_encode(array_values($statusCounts)) !!};

    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusLabels.length ? statusLabels : ['Kosong'],
            datasets: [{
                data: statusData.length ? statusData : [1],
                backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });

    // Carrier Chart
    const carrierCtx = document.getElementById('carrierChart').getContext('2d');
    const carrierLabels = {!! json_encode(array_keys($carrierCounts)) !!};
    const carrierData = {!! json_encode(array_values($carrierCounts)) !!};

    new Chart(carrierCtx, {
        type: 'bar',
        data: {
            labels: carrierLabels,
            datasets: [{
                label: 'Kargo Ditangani',
                data: carrierData,
                backgroundColor: '#3b82f6',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>
@endpush
