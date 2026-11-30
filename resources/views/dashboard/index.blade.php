@extends('layouts.app')

@section('title', 'Operational Dashboard')

@section('content')
<div class="space-y-6">

    <!-- Top Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Shipment Operations Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Real-time dynamic shipment visibility, delay metrics & operational status</p>
        </div>
        <div class="flex items-center gap-3">
            @if(Auth::user()->isOperator() || Auth::user()->isAdmin())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow transition">
                <i data-feather="plus" class="w-4 h-4"></i>
                <span>New Shipment</span>
            </a>
            @endif
            <a href="{{ route('shipments.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-semibold shadow-sm transition">
                <i data-feather="list" class="w-4 h-4"></i>
                <span>All Shipments</span>
            </a>
        </div>
    </div>

    <!-- Live Metric Cards (Slide 10) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- Total -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Shipments</span>
                <i data-feather="package" class="w-5 h-5 text-blue-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ number_format($totalShipments) }}</p>
            <div class="mt-2 text-xs text-slate-500 flex items-center gap-1">
                <span>Active portfolio items</span>
            </div>
        </div>

        <!-- In Transit -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">In Transit</span>
                <i data-feather="navigation" class="w-5 h-5 text-amber-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-amber-600 mt-2">{{ number_format($inTransitShipments) }}</p>
            <div class="mt-2 text-xs text-slate-500">
                Currently en route
            </div>
        </div>

        <!-- Delivered -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delivered</span>
                <i data-feather="check-circle" class="w-5 h-5 text-emerald-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-emerald-600 mt-2">{{ number_format($deliveredShipments) }}</p>
            <div class="mt-2 text-xs text-emerald-700 font-medium">
                {{ $onTimeRate }}% On-time delivery rate
            </div>
        </div>

        <!-- Delayed -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed</span>
                <i data-feather="clock" class="w-5 h-5 text-rose-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-rose-600 mt-2">{{ number_format($delayedShipments) }}</p>
            <div class="mt-2 text-xs text-rose-600 font-medium">
                {{ $delayRate }}% Delay incidence rate
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between text-slate-400">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open Exceptions</span>
                <i data-feather="alert-octagon" class="w-5 h-5 text-purple-500"></i>
            </div>
            <p class="text-3xl font-extrabold text-purple-600 mt-2">{{ number_format($openExceptions) }}</p>
            <div class="mt-2 text-xs text-slate-500">
                Under active investigation
            </div>
        </div>
    </div>

    <!-- Charts Row (Slide 10 & 14) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Status Breakdown Chart -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i data-feather="pie-chart" class="w-4 h-4 text-blue-600"></i>
                Shipment Distribution by Status
            </h3>
            <div class="h-64 relative flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Carrier Breakdown Chart -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i data-feather="bar-chart-2" class="w-4 h-4 text-blue-600"></i>
                Shipments Handled by Logistics Carrier
            </h3>
            <div class="h-64 relative">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Active Operational Issues & Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Active Exceptions (Slide 08) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-1">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-feather="alert-triangle" class="w-4 h-4 text-amber-500"></i>
                    Active Operational Exceptions
                </h3>
                <a href="{{ route('operational.exceptions') }}" class="text-xs text-blue-600 hover:underline">View All</a>
            </div>

            @if($recentExceptions->isEmpty())
                <div class="text-center py-8 text-slate-400 text-xs">
                    <i data-feather="shield-check" class="w-8 h-8 mx-auto text-emerald-400 mb-2"></i>
                    No open shipment exceptions. All operations running smoothly!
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
                                <a href="{{ route('shipments.show', $exc->shipment_id) }}" class="text-blue-600 font-semibold hover:underline">Inspect &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Recent Shipments Table (Slide 06 & 10) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-feather="truck" class="w-4 h-4 text-blue-600"></i>
                    Latest Shipments
                </h3>
                <a href="{{ route('shipments.index') }}" class="text-xs text-blue-600 hover:underline">View All &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Shipment #</th>
                            <th class="py-2.5 px-3">Route</th>
                            <th class="py-2.5 px-3">Carrier</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">ETA & Delay</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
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
                                            DELAYED ({{ $shipment->delay_severity }})
                                        </span>
                                    @else
                                        <span class="text-emerald-600 font-medium text-[11px]">On Schedule</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <a href="{{ route('shipments.show', $shipment->id) }}" class="p-1.5 text-slate-400 hover:text-blue-600 inline-block">
                                        <i data-feather="eye" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-400">No shipments registered yet.</td>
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
    // Status Breakdown Doughnut Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusLabels = {!! json_encode(array_keys($statusCounts)) !!};
    const statusData = {!! json_encode(array_values($statusCounts)) !!};

    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusLabels.length ? statusLabels : ['Empty'],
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

    // Carrier Bar Chart
    const carrierCtx = document.getElementById('carrierChart').getContext('2d');
    const carrierLabels = {!! json_encode(array_keys($carrierCounts)) !!};
    const carrierData = {!! json_encode(array_values($carrierCounts)) !!};

    new Chart(carrierCtx, {
        type: 'bar',
        data: {
            labels: carrierLabels,
            datasets: [{
                label: 'Shipments Handled',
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
