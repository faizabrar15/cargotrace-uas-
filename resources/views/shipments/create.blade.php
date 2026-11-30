@extends('layouts.app')

@section('title', 'Create New Shipment')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div>
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
            <a href="{{ route('shipments.index') }}" class="hover:underline">Shipments</a>
            <span>/</span>
            <span>New Shipment</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Create New Global Shipment</h1>
        <p class="text-xs text-slate-500 mt-1">Register a validated cargo consignment and dispatch journey</p>
    </div>

    <form action="{{ route('shipments.store') }}" method="POST" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
        @csrf

        <!-- Customer & Carrier Selection -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Client / Consignee</label>
                <select name="customer_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Select customer...</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->company ?? 'Personal' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Logistics Carrier</label>
                <select name="carrier_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Select carrier...</option>
                    @foreach($carriers as $cr)
                        <option value="{{ $cr->id }}" {{ old('carrier_id') == $cr->id ? 'selected' : '' }}>
                            {{ $cr->name }} ({{ $cr->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Origin and Destination -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Origin Port / Hub</label>
                <select name="origin_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Select origin...</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} - {{ $loc->city }}, {{ $loc->country }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Destination Port / Hub</label>
                <select name="destination_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Select destination...</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} - {{ $loc->city }}, {{ $loc->country }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Cargo specifications -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Cargo Type</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', 'Electronics & Components') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Gross Weight (KG)</label>
                <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', '1250.50') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Volume (CBM)</label>
                <input type="number" step="0.01" name="volume_cbm" value="{{ old('volume_cbm', '4.2') }}"
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>
        </div>

        <!-- Schedule -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Expected Departure</label>
                <input type="datetime-local" name="expected_departure" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Expected Arrival</label>
                <input type="datetime-local" name="expected_arrival" value="{{ now()->addDays(5)->format('Y-m-d\TH:i') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Special Handling Instructions / Notes</label>
            <textarea name="notes" rows="3" placeholder="Fragile, temperature sensitive, customs pre-cleared..."
                class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">
                Cancel
            </a>
            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow">
                Save and Book Shipment
            </button>
        </div>
    </form>

</div>
@endsection
