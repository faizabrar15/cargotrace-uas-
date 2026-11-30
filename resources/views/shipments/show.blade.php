@extends('layouts.app')

@section('title', 'Detail Pengiriman ' . $shipment->shipment_number)

@section('content')
<div class="space-y-6">

    <!-- Header Status Pengiriman -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                    <a href="{{ route('shipments.index') }}" class="hover:underline">Daftar Pengiriman</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700 font-semibold">{{ $shipment->shipment_number }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $shipment->shipment_number }}</h1>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider
                        {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' :
                           ($shipment->status === 'IN_TRANSIT' ? 'bg-blue-100 text-blue-800 border border-blue-300' :
                           ($shipment->status === 'CANCELLED' ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-slate-100 text-slate-800 border border-slate-300')) }}">
                        {{ $shipment->status }}
                    </span>
                    @if($shipment->is_delayed)
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-rose-100 text-rose-800 border border-rose-300 flex items-center gap-1">
                            <i data-feather="clock" class="w-3.5 h-3.5"></i>
                            TERLAMBAT ({{ $shipment->delay_severity }}) +{{ round($shipment->delay_minutes/60, 1) }} Jam
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1">
                            <i data-feather="check-circle" class="w-3.5 h-3.5"></i> Sesuai Jadwal
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Customer: <strong class="text-slate-800">{{ $shipment->customer->name }}</strong> ({{ $shipment->customer->company ?? 'Pribadi' }}) &bull; Ekspedisi: <strong class="text-slate-800">{{ $shipment->carrier->name }}</strong>
                </p>
            </div>

            <!-- Indikator Rute -->
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 flex items-center gap-4 text-xs">
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Pelabuhan Asal</span>
                    <span class="font-bold text-slate-800 text-sm">{{ $shipment->origin->city }}</span>
                    <span class="text-[11px] text-slate-500 block">{{ $shipment->origin->country }}</span>
                </div>
                <i data-feather="arrow-right" class="w-5 h-5 text-blue-500"></i>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Pelabuhan Tujuan</span>
                    <span class="font-bold text-slate-800 text-sm">{{ $shipment->destination->city }}</span>
                    <span class="text-[11px] text-slate-500 block">{{ $shipment->destination->country }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Peta Interaktif & Layanan Cuaca -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Peta Leaflet.js -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-feather="map" class="w-4 h-4 text-blue-600"></i>
                    Peta Jalur Rute & Titik Posisi Kargo (Waypoints)
                </h2>
                <span class="text-[11px] text-slate-400">Leaflet.js + OpenStreetMap</span>
            </div>
            <div id="shipmentMap" class="w-full h-80 rounded-xl border border-slate-200 z-10"></div>
        </div>

        <!-- Kartu Cuaca Real-Time External API -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2">
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-feather="cloud-rain" class="w-4 h-4 text-sky-500"></i>
                        Layanan Cuaca Rute (External API)
                    </h2>
                    <span class="text-[10px] bg-sky-50 text-sky-700 px-2 py-0.5 rounded border border-sky-200">
                        Live API
                    </span>
                </div>

                <div class="p-4 rounded-xl bg-gradient-to-br from-sky-50 to-blue-50 border border-sky-100 text-slate-800 mb-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Kondisi Cuaca Saat Ini</span>
                            <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ round($weather['temperature'], 1) }}&deg;C</h3>
                            <p class="text-xs font-semibold text-sky-800 mt-0.5">{{ $weather['condition'] }} ({{ $weather['description'] }})</p>
                        </div>
                        <i data-feather="sun" class="w-12 h-12 text-amber-500/80"></i>
                    </div>
                    <div class="mt-4 pt-3 border-t border-sky-200/60 grid grid-cols-2 gap-2 text-[11px] text-slate-600">
                        <div>
                            <span class="text-slate-400 block">Kecepatan Angin:</span>
                            <strong>{{ $weather['wind_speed'] }} m/s</strong>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Kelembapan:</span>
                            <strong>{{ $weather['humidity'] }}%</strong>
                        </div>
                    </div>
                </div>

                <p class="text-[11px] text-slate-500">
                    <strong>Sumber Layanan:</strong> {{ $weather['source'] }}
                </p>
                <p class="text-[10px] text-slate-400 mt-1">
                    Diintegrasikan via Laravel HTTP Client dengan fallback otomatis tahan gangguan jaringan.
                </p>
            </div>

            <!-- Ringkasan Jadwal -->
            <div class="mt-4 pt-4 border-t border-slate-100 text-xs space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-500">Jadwal Keberangkatan:</span>
                    <strong class="text-slate-800">{{ $shipment->expected_departure->format('d M Y, H:i') }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jadwal Tiba Semestinya:</span>
                    <strong class="text-slate-800">{{ $shipment->expected_arrival->format('d M Y, H:i') }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Estimasi Tiba Terkini (ETA):</span>
                    <strong class="{{ $shipment->is_delayed ? 'text-rose-600' : 'text-emerald-700' }}">
                        {{ \Carbon\Carbon::parse($shipment->estimated_arrival)->format('d M Y, H:i') }}
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline Perjalanan & Kontrol Operator -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Timeline Riwayat Perjalanan -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-bold text-slate-900 mb-6 flex items-center gap-2">
                <i data-feather="activity" class="w-4 h-4 text-blue-600"></i>
                Linimasa Perjalanan Kargo (Tracking Timeline)
            </h2>

            @if($shipment->trackingEvents->isEmpty())
                <p class="text-xs text-slate-400 py-4">Belum ada catatan riwayat perjalanan.</p>
            @else
                <div class="relative pl-6 border-l-2 border-slate-200 space-y-6">
                    @foreach($shipment->trackingEvents as $event)
                        <div class="relative group">
                            <div class="absolute -left-[31px] top-1 w-4 h-4 rounded-full border-2 border-white shadow
                                {{ $event->is_exception ? 'bg-rose-500 ring-4 ring-rose-100' :
                                   ($loop->last ? 'bg-blue-600 ring-4 ring-blue-100' : 'bg-slate-400') }}">
                            </div>

                            <div class="bg-slate-50 p-4 rounded-xl border {{ $event->is_exception ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200/80' }} text-xs">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ $event->event_type }}</span>
                                        @if($event->is_exception)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white uppercase">Peristiwa Kendala</span>
                                        @endif
                                    </div>
                                    <span class="text-slate-400 font-mono text-[11px]">{{ $event->event_time->format('d M Y - H:i') }}</span>
                                </div>
                                <p class="text-slate-700 mt-1">{{ $event->description }}</p>
                                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-200/60 pt-1.5">
                                    <span>Lokasi: <strong>{{ $event->location_name ?? optional($event->location)->name ?? 'Waypoint' }}</strong></span>
                                    <span>Dicatat oleh: {{ optional($event->creator)->name ?? 'Sistem' }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Panel Kontrol Operator -->
        <div class="space-y-6">
            @if(Auth::user()->isOperator() || Auth::user()->isAdmin())
            <!-- Transisi Status Kargo -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3 flex items-center gap-1.5">
                    <i data-feather="check-square" class="w-4 h-4 text-blue-600"></i>
                    Ubah Status Kargo (Lifecycle Transition)
                </h3>
                <form action="{{ route('shipments.status', $shipment->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Status Valid Selanjutnya</label>
                        <select name="status" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                            @php
                                $allowed = [
                                    'CREATED' => ['BOOKED', 'CANCELLED'],
                                    'BOOKED' => ['PICKED_UP', 'CANCELLED'],
                                    'PICKED_UP' => ['IN_TRANSIT', 'CANCELLED'],
                                    'IN_TRANSIT' => ['OUT_FOR_DELIVERY', 'DELIVERED', 'CANCELLED'],
                                    'OUT_FOR_DELIVERY' => ['DELIVERED', 'IN_TRANSIT', 'CANCELLED'],
                                    'DELIVERED' => [],
                                    'CANCELLED' => [],
                                ];
                                $nextOptions = $allowed[$shipment->status] ?? [];
                            @endphp
                            @if(empty($nextOptions))
                                <option value="">Status Terminal (Tidak dapat diubah)</option>
                            @else
                                <option value="">Pilih status selanjutnya...</option>
                                @foreach($nextOptions as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Posisi Saat Ini (Opsional)</label>
                        <select name="location_id" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                            <option value="">Pertahankan posisi sekarang</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" @if(empty($nextOptions)) disabled @endif
                        class="w-full py-2 px-4 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 text-white rounded-xl text-xs font-semibold shadow transition">
                        Perbarui Status Kargo
                    </button>
                </form>
            </div>

            <!-- Tambah Titik Waypoint Perjalanan -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3 flex items-center gap-1.5">
                    <i data-feather="plus-circle" class="w-4 h-4 text-emerald-600"></i>
                    Tambah Titik Posisi / Peristiwa Perjalanan
                </h3>
                <form action="{{ route('shipments.tracking', $shipment->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jenis Peristiwa (Event)</label>
                        <input type="text" name="event_type" value="IN_TRANSIT" required
                            class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Pelabuhan / Hub Singgah</label>
                        <select name="location_id" class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                            <option value="">Titik Koordinat Bebas</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Waktu Kejadian</label>
                        <input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" required
                            class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi Perjalanan</label>
                        <textarea name="description" rows="2" placeholder="Contoh: Kargo telah lolos audit bea cukai..." required
                            class="w-full py-2 px-3 bg-slate-50 border border-slate-300 rounded-xl text-xs"></textarea>
                    </div>

                    <!-- Pemicu Delay Otomatis -->
                    <div class="border-t border-slate-100 pt-2">
                        <label class="block text-[11px] font-semibold text-amber-700 mb-1">Ubah Estimasi Tiba / Picu Delay (Opsional)</label>
                        <input type="datetime-local" name="new_estimated_arrival"
                            class="w-full py-2 px-3 bg-amber-50/50 border border-amber-200 rounded-xl text-xs">
                        <span class="text-[10px] text-slate-400 block mt-0.5">Jika ETA melebihi jadwal, sistem otomatis mendeteksi status DELAYED!</span>
                    </div>

                    <button type="submit" class="w-full py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow transition">
                        Simpan Riwayat Perjalanan
                    </button>
                </form>
            </div>

            <!-- Laporkan Kendala (Exception) -->
            <div class="bg-white p-5 rounded-2xl border border-rose-200 bg-rose-50/30 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-rose-800 mb-3 flex items-center gap-1.5">
                    <i data-feather="alert-octagon" class="w-4 h-4 text-rose-600"></i>
                    Laporkan Kendala Kargo (Exception)
                </h3>
                <form action="{{ route('shipments.exceptions.create', $shipment->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kategori Kendala</label>
                        <select name="type" class="w-full py-2 px-3 bg-white border border-rose-200 rounded-xl text-xs" required>
                            <option value="CUSTOMS_HOLD">Tertahan Bea Cukai (CUSTOMS_HOLD)</option>
                            <option value="WEATHER_DELAY">Gangguan Cuaca Buruk (WEATHER_DELAY)</option>
                            <option value="PORT_CONGESTION">Kepadatan Pelabuhan (PORT_CONGESTION)</option>
                            <option value="DAMAGED">Kargo Rusak Fisik (DAMAGED)</option>
                            <option value="MISROUTED">Salah Rute / Misrouted (MISROUTED)</option>
                            <option value="DOCUMENTATION_ISSUE">Masalah Berkas Dokumen (DOCUMENTATION_ISSUE)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tingkat Keparahan (Severity)</label>
                        <select name="severity" class="w-full py-2 px-3 bg-white border border-rose-200 rounded-xl text-xs" required>
                            <option value="LOW">Rendah (LOW)</option>
                            <option value="MEDIUM" selected>Sedang (MEDIUM)</option>
                            <option value="HIGH">Tinggi (HIGH)</option>
                            <option value="CRITICAL">Kritis (CRITICAL)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Rincian Kendala</label>
                        <textarea name="description" rows="2" placeholder="Jelaskan kendala operasional yang terjadi..." required
                            class="w-full py-2 px-3 bg-white border border-rose-200 rounded-xl text-xs"></textarea>
                    </div>

                    <button type="submit" class="w-full py-2 px-4 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow transition">
                        Laporkan Kendala
                    </button>
                </form>
            </div>
            @endif

            <!-- Riwayat Kendala Kargo Ini -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3 flex items-center gap-1.5">
                    <i data-feather="flag" class="w-4 h-4 text-purple-600"></i>
                    Daftar Kendala Kargo Ini
                </h3>

                @if($shipment->exceptions->isEmpty())
                    <p class="text-xs text-slate-400">Tidak ada kendala pada pengiriman ini.</p>
                @else
                    <div class="space-y-3">
                        @foreach($shipment->exceptions as $exc)
                            <div class="p-3 rounded-xl border text-xs {{ $exc->status === 'RESOLVED' ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40' }}">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold {{ $exc->status === 'RESOLVED' ? 'text-emerald-800' : 'text-rose-800' }}">{{ $exc->type }}</span>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase {{ $exc->status === 'RESOLVED' ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
                                        {{ $exc->status === 'RESOLVED' ? 'SELESAI (RESOLVED)' : $exc->status }}
                                    </span>
                                </div>
                                <p class="text-slate-600 mt-1">{{ $exc->description }}</p>

                                @if($exc->status === 'RESOLVED')
                                    <div class="mt-2 pt-1.5 border-t border-emerald-200/80 text-[11px] text-emerald-800">
                                        <strong>Catatan Penyelesaian:</strong> {{ $exc->resolution_notes }}
                                    </div>
                                @elseif(Auth::user()->isOperator() || Auth::user()->isAdmin())
                                    <form action="{{ route('shipments.exceptions.resolve', [$shipment->id, $exc->id]) }}" method="POST" class="mt-2 pt-2 border-t border-rose-200 flex gap-2">
                                        @csrf
                                        <input type="text" name="resolution_notes" placeholder="Catatan solusi..." required
                                            class="flex-1 py-1 px-2 text-xs bg-white border border-rose-300 rounded-lg">
                                        <button type="submit" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                                            Selesaikan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    const originLat = {{ $shipment->origin->latitude }};
    const originLng = {{ $shipment->origin->longitude }};
    const destLat = {{ $shipment->destination->latitude }};
    const destLng = {{ $shipment->destination->longitude }};

    const map = L.map('shipmentMap').setView([originLat, originLng], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Marker Asal (Origin)
    const originMarker = L.marker([originLat, originLng]).addTo(map)
        .bindPopup('<strong>ASAL: {{ $shipment->origin->name }}</strong><br>{{ $shipment->origin->city }}, {{ $shipment->origin->country }}');

    // Marker Tujuan (Destination)
    const destMarker = L.marker([destLat, destLng]).addTo(map)
        .bindPopup('<strong>TUJUAN: {{ $shipment->destination->name }}</strong><br>{{ $shipment->destination->city }}, {{ $shipment->destination->country }}');

    const waypoints = [
        [originLat, originLng]
    ];

    @foreach($shipment->trackingEvents as $ev)
        @if($ev->latitude && $ev->longitude)
            waypoints.push([{{ $ev->latitude }}, {{ $ev->longitude }}]);
            L.circleMarker([{{ $ev->latitude }}, {{ $ev->longitude }}], {
                radius: 6,
                fillColor: '{{ $ev->is_exception ? "#ef4444" : "#3b82f6" }}',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            }).addTo(map).bindPopup('<strong>{{ $ev->event_type }}</strong><br>{{ $ev->description }}<br><small>{{ $ev->event_time->format("d M, H:i") }}</small>');
        @endif
    @endforeach

    waypoints.push([destLat, destLng]);

    const routeLine = L.polyline(waypoints, {
        color: '#2563eb',
        weight: 3,
        opacity: 0.7,
        dashArray: '6, 8'
    }).addTo(map);

    map.fitBounds(routeLine.getBounds(), { padding: [40, 40] });
</script>
@endpush
