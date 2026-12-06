<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $base = Shipment::query()->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id));

        $stats = [
            'total' => (clone $base)->count(),
            'in_transit' => (clone $base)->whereIn('status', ['picked_up', 'in_transit', 'out_for_delivery'])->count(),
            'late' => (clone $base)->late()->count(),
            'delivered' => (clone $base)->where('status', 'delivered')->count(),
            'open_exceptions' => ShipmentException::query()
                ->whereIn('status', ['open', 'in_progress'])
                ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
                ->count(),
            'delivered_on_time_rate' => $this->onTimeRate($user),
        ];

        $statusBreakdown = (clone $base)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentShipments = (clone $base)
            ->with(['origin', 'destination'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $lateShipments = (clone $base)
            ->late()
            ->with(['origin', 'destination'])
            ->orderBy('estimated_delivery_at')
            ->limit(5)
            ->get();

        $openExceptions = ShipmentException::query()
            ->whereIn('status', ['open', 'in_progress'])
            ->with('shipment')
            ->orderByRaw("case severity when 'high' then 0 when 'medium' then 1 else 2 end")
            ->latest('reported_at')
            ->limit(5)
            ->get();

        $eventsThisWeek = TrackingEvent::query()
            ->where('occurred_at', '>=', now()->subDays(7))
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->count();

        // Aktivitas 7 hari terakhir untuk grafik batang
        $activity = collect(range(6, 0))->map(function ($ago) use ($user) {
            $day = now()->subDays($ago);

            return [
                'label' => $day->translatedFormat('D'),
                'date' => $day->translatedFormat('d M'),
                'count' => TrackingEvent::query()
                    ->whereDate('occurred_at', $day->toDateString())
                    ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
                    ->count(),
            ];
        });

        return view('dashboard', compact(
            'stats', 'statusBreakdown', 'recentShipments', 'lateShipments', 'openExceptions', 'activity', 'eventsThisWeek'
        ));
    }

    private function onTimeRate($user): int
    {
        $delivered = Shipment::query()
            ->where('status', 'delivered')
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id));

        $total = (clone $delivered)->count();

        if ($total === 0) {
            return 100;
        }

        $late = (clone $delivered)
            ->whereNotNull('delivered_at')
            ->whereColumn('delivered_at', '>', 'estimated_delivery_at')
            ->count();

        return (int) round((($total - $late) / $total) * 100);
    }
}
