@extends('layouts.app')

@section('title', 'Operational Exceptions Center')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Exceptions Management Center</h1>
            <p class="text-xs text-slate-500 mt-1">Monitor, investigate, and resolve supply chain bottlenecks (Slide 08)</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('operational.exceptions') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    <option value="">All Statuses</option>
                    <option value="OPEN" {{ request('status') === 'OPEN' ? 'selected' : '' }}>OPEN</option>
                    <option value="INVESTIGATING" {{ request('status') === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                    <option value="RESOLVED" {{ request('status') === 'RESOLVED' ? 'selected' : '' }}>RESOLVED</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Type</label>
                <select name="type" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    <option value="">All Types</option>
                    <option value="CUSTOMS_HOLD">CUSTOMS_HOLD</option>
                    <option value="WEATHER_DELAY">WEATHER_DELAY</option>
                    <option value="PORT_CONGESTION">PORT_CONGESTION</option>
                    <option value="DAMAGED">DAMAGED</option>
                    <option value="MISROUTED">MISROUTED</option>
                    <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Severity</label>
                <select name="severity" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    <option value="">All Severities</option>
                    <option value="LOW">LOW</option>
                    <option value="MEDIUM">MEDIUM</option>
                    <option value="HIGH">HIGH</option>
                    <option value="CRITICAL">CRITICAL</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow">Filter</button>
                <a href="{{ route('operational.exceptions') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold">Reset</a>
            </div>
        </form>
    </div>

    <!-- Exceptions List -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Shipment</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4">Severity</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Issue Description</th>
                        <th class="py-3 px-4">Detected At</th>
                        <th class="py-3 px-4 text-right">Action</th>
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
                                    {{ $exc->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-600 max-w-xs truncate">{{ $exc->description }}</td>
                            <td class="py-3 px-4 text-slate-400">{{ $exc->detected_at->format('M d, H:i') }}</td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('shipments.show', $exc->shipment_id) }}" class="text-blue-600 hover:underline font-semibold">
                                    View Shipment &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">No operational exceptions found.</td>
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
