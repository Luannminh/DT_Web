<?php

namespace App\Http\Controllers\Api\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate(['days' => 'sometimes|integer|in:7,14,30,90']);
        $days = (int) ($filters['days'] ?? 30);
        $end = CarbonImmutable::now('Asia/Ho_Chi_Minh')->startOfDay()->addDay();
        $start = $end->subDays($days);
        $previous = $start->subDays($days);

        // Keep offsets explicit for PostgreSQL, independent of the session timezone.
        $sqlite = DB::getDriverName() === 'sqlite';
        $boundary = fn (CarbonImmutable $date) => $sqlite ? $date->utc()->toDateTimeString() : $date->toIso8601String();
        $localDay = $sqlite ? "date(o.ngay_tao, '+7 hours')" : "date(o.ngay_tao AT TIME ZONE 'Asia/Ho_Chi_Minh')";
        $orders = DB::table('don_hang as o')->where('o.ngay_tao', '>=', $boundary($previous))
            ->where('o.ngay_tao', '<', $boundary($end));
        $current = (clone $orders)->where('o.ngay_tao', '>=', $boundary($start));

        $daily = [];
        for ($day = $previous; $day < $end; $day = $day->addDay()) {
            $date = $day->toDateString();
            $daily[$date] = ['date' => $date, 'orders' => 0, 'delivered' => 0, 'revenue' => 0, 'units' => 0];
        }

        $statuses = [];
        $rows = (clone $orders)->selectRaw("$localDay AS day, o.trang_thai, COUNT(*) AS total, SUM(o.tong_tien) AS amount")
            ->groupByRaw("$localDay, o.trang_thai")->get();
        foreach ($rows as $row) {
            $daily[$row->day]['orders'] += $row->total;
            if ($row->trang_thai === 'DELIVERED') {
                $daily[$row->day]['delivered'] = (int) $row->total;
                $daily[$row->day]['revenue'] = (float) $row->amount;
            }
            if ($row->day >= $start->toDateString()) {
                $statuses[$row->trang_thai] = ($statuses[$row->trang_thai] ?? 0) + $row->total;
            }
        }

        // Aggregate items separately so multi-line orders contribute their total only once.
        $sales = $orders->where('o.trang_thai', 'DELIVERED')
            ->join('chi_tiet_don_hang as item', 'item.id_don_hang', '=', 'o.id');
        $quantity = 'SUM(CAST(item.so_luong AS bigint) * item.so_luong_quy_doi)';
        $units = (clone $sales)->selectRaw("$localDay AS day, $quantity AS units")->groupByRaw($localDay)->get();
        foreach ($units as $row) {
            $daily[$row->day]['units'] = (int) $row->units;
        }

        $image = DB::table('hinh_anh_san_pham')->select('url_hinh_anh')->whereColumn('id_san_pham', 'p.id')
            ->orderByDesc('la_anh_chinh')->orderBy('thu_tu')->orderBy('id')->limit(1);
        $products = $sales->where('o.ngay_tao', '>=', $boundary($start))
            ->join('bien_the_san_pham as v', 'v.id', '=', 'item.id_bien_the')
            ->join('san_pham as p', 'p.id', '=', 'v.id_san_pham')
            ->select('p.id', 'p.ten')->selectRaw("$quantity AS units")->addSelect(['image_url' => $image])
            ->groupBy('p.id', 'p.ten')->orderByDesc('units')->orderBy('p.id')->limit(5)->get();

        return response()->json([
            'current' => array_values(array_slice($daily, $days)),
            'previous' => array_values(array_slice($daily, 0, $days)),
            'statuses' => (object) $statuses,
            'products' => $products,
            'recent' => $current->orderByDesc('ngay_tao')->orderByDesc('id')->limit(5)
                ->get(['id', 'ma_don_hang', 'ten_khach_hang', 'tong_tien', 'trang_thai']),
        ])->header('Cache-Control', 'no-store');
    }
}
