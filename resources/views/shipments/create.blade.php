@extends('layouts.app')

@section('title', 'Tambah Pengiriman Baru')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div>
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
            <a href="{{ route('shipments.index') }}" class="hover:underline">Daftar Pengiriman</a>
            <span>/</span>
            <span>Tambah Baru</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Pengiriman Kargo Baru</h1>
        <p class="text-xs text-slate-500 mt-1">Registrasi kargo baru dan pembuatan jadwal pengiriman logistik</p>
    </div>

    <form action="{{ route('shipments.store') }}" method="POST" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
        @csrf

        <!-- Customer & Ekspedisi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Klien / Customer (Consignee)</label>
                <select name="customer_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Pilih customer...</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->company ?? 'Pribadi' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Penyedia Ekspedisi (Carrier)</label>
                <select name="carrier_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Pilih ekspedisi...</option>
                    @foreach($carriers as $cr)
                        <option value="{{ $cr->id }}" {{ old('carrier_id') == $cr->id ? 'selected' : '' }}>
                            {{ $cr->name }} ({{ $cr->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Asal dan Tujuan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Pelabuhan / Hub Asal</label>
                <select name="origin_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Pilih asal...</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} - {{ $loc->city }}, {{ $loc->country }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Pelabuhan / Hub Tujuan</label>
                <select name="destination_id" class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm" required>
                    <option value="">Pilih tujuan...</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} - {{ $loc->city }}, {{ $loc->country }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Spesifikasi Kargo -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Jenis Kargo</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', 'Barang Elektronik & Komponen') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Berat Total (KG)</label>
                <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', '12500.00') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Volume Kargo (CBM)</label>
                <input type="number" step="0.01" name="volume_cbm" value="{{ old('volume_cbm', '35.5') }}"
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>
        </div>

        <!-- Jadwal -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Jadwal Keberangkatan</label>
                <input type="datetime-local" name="expected_departure" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Jadwal Tiba Semestinya</label>
                <input type="datetime-local" name="expected_arrival" value="{{ now()->addDays(5)->format('Y-m-d\TH:i') }}" required
                    class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Catatan Tambahan / Instruksi Penanganan</label>
            <textarea name="notes" rows="3" placeholder="Barang pecah belah, kontrol suhu dingin, izin khusus bea cukai..."
                class="w-full py-2.5 px-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow">
                Simpan & Pesan Kargo
            </button>
        </div>
    </form>

</div>
@endsection
