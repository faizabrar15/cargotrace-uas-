<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class OperationalController extends Controller
{
    /**
     * Exception Management Center (Slide 08)
     */
    public function exceptions(Request $request)
    {
        $user = $request->user();
        $query = ShipmentException::with(['shipment.carrier', 'shipment.customer', 'reporter', 'resolver']);

        if ($user->isCustomer()) {
            $query->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        $exceptions = $query->orderBy('detected_at', 'desc')->paginate(15)->withQueryString();

        return view('operational.exceptions', compact('exceptions'));
    }

    /**
     * In-app Notifications (Slide 10)
     */
    public function notifications(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->with('shipment')->orderBy('created_at', 'desc')->paginate(20);

        // Mark unread as read
        $user->notifications()->where('is_read', false)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return view('operational.notifications', compact('notifications'));
    }

    /**
     * Audit Log Center (Slide 10) - Administrator only
     */
    public function auditLogs(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $query = AuditLog::with('user');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('operational.audit_logs', compact('logs'));
    }
}
