@extends('layouts.app')

@section('title', 'In-App Notifications')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Notifications Center</h1>
            <p class="text-xs text-slate-500 mt-1">Real-time alerts, exceptions, and shipment milestones (Slide 10)</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100">
        @forelse($notifications as $notif)
            <div class="p-4 sm:p-5 flex items-start gap-3.5 hover:bg-slate-50 transition">
                <div class="p-2 rounded-xl mt-0.5
                    {{ $notif->type === 'danger' ? 'bg-rose-100 text-rose-600' :
                       ($notif->type === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-blue-100 text-blue-600') }}">
                    <i data-feather="{{ $notif->type === 'danger' ? 'alert-triangle' : ($notif->type === 'success' ? 'check-circle' : 'info') }}" class="w-5 h-5"></i>
                </div>

                <div class="flex-1 text-xs">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="font-bold text-slate-900 text-sm">{{ $notif->title }}</h4>
                        <span class="text-slate-400 font-mono text-[11px]">{{ $notif->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-slate-600">{{ $notif->message }}</p>
                    @if($notif->shipment_id)
                        <div class="mt-2">
                            <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="text-blue-600 font-semibold hover:underline">
                                Track Shipment &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-slate-400 text-xs">
                <i data-feather="bell-off" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                No notifications to display.
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>

</div>
@endsection
