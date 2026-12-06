<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->subDays(30)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

        $scope = fn ($q) => $q->when($user->isCustomer(), fn ($q2) => $q2->where('customer_id', $user->id));

        $summary = [
            'total' => $scope(Shipment::whereBetween('created_at', [$from, $to]))->count(),
            'delivered' => $scope(Shipment::where('status', 'delivered')->whereBetween('created_at', [$from, $to]))->count(),
            'late' => $scope(Shipment::late())->count(),
            'exceptions' => ShipmentException::whereBetween('reported_at', [$from, $to])
                ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
                ->count(),
        ];

        $byService = $scope(Shipment::whereBetween('created_at', [$from, $to]))
            ->select('service_type', DB::raw('count(*) as total'))
            ->groupBy('service_type')
            ->pluck('total', 'service_type');

        $byStatus = $scope(Shipment::whereBetween('created_at', [$from, $to]))
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byDestination = $scope(Shipment::whereBetween('shipments.created_at', [$from, $to]))
            ->join('locations', 'locations.id', '=', 'shipments.destination_location_id')
            ->select('locations.city', DB::raw('count(*) as total'))
            ->groupBy('locations.city')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'city');

        $byExceptionType = ShipmentException::whereBetween('reported_at', [$from, $to])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $avgTransitHours = $scope(Shipment::where('status', 'delivered')
            ->whereNotNull('picked_up_at')->whereNotNull('delivered_at'))
            ->get()
            ->avg(fn (Shipment $s) => $s->picked_up_at->diffInHours($s->delivered_at));

        return view('reports.index', compact(
            'summary', 'byService', 'byStatus', 'byDestination', 'byExceptionType', 'avgTransitHours', 'from', 'to'
        ));
    }
}
