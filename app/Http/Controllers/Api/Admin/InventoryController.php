<?php

namespace App\Http\Controllers\Api\Admin;

use App\Services\StockLedger;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'id_bien_the' => 'nullable|integer|min:1',
        ]);
        $query = DB::table('lo_hang as l')->join('bien_the_san_pham as v', 'v.id', '=', 'l.id_bien_the')
            ->join('san_pham as p', 'p.id', '=', 'v.id_san_pham')
            ->select('l.*', 'v.ma_sku', 'v.ten_bien_the', 'p.ten as ten_san_pham');
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $row) => $row->whereLike('l.ma_lo', $term)
                ->orWhereLike('v.ma_sku', $term)->orWhereLike('p.ten', $term));
        }
        if (isset($filters['id_bien_the'])) {
            $query->where('l.id_bien_the', $filters['id_bien_the']);
        }

        return $query->orderByDesc('l.id')->paginate(10)->withQueryString();
    }

    public function show(string $id): array
    {
        $lot = $this->lot($id)->first() ?? abort(404, 'Không tìm thấy lô hàng.');

        return [
            'lot' => $lot,
            'transactions' => DB::table('giao_dich_kho as g')->leftJoin('quan_tri_vien as a', 'a.id', '=', 'g.id_quan_tri_vien')
                ->where('g.id_lo_hang', $lot->id)->orderByDesc('g.id')->paginate(25, ['g.*', 'a.ho_ten as nguoi_thuc_hien']),
        ];
    }

    public function store(Request $request, StockLedger $ledger)
    {
        $data = $request->validate($this->metadataRules() + [
            'id_bien_the' => 'required|integer|min:1',
            'so_luong_ban_dau' => 'required|integer|between:1,2147483647',
        ]);
        $lot = DB::transaction(function () use ($request, $data, $ledger) {
            $variant = DB::table('bien_the_san_pham')->where('id', $data['id_bien_the'])->lockForUpdate()->first()
                ?? abort(404, 'Không tìm thấy biến thể.');
            $this->ensureUniqueCode($variant->id, $data['ma_lo']);
            $id = DB::table('lo_hang')->insertGetId($data + ['so_luong_con_lai' => 0]);
            $query = DB::table('lo_hang')->where('id', $id);
            $ledger->change($variant, $query->first(), (int) $data['so_luong_ban_dau'], 'IMPORT', $request->user('sanctum')->id, 'Nhập lô '.$data['ma_lo']);

            return $query->first();
        }, 3);

        return response()->json(['lot' => $lot], 201);
    }

    public function update(Request $request, string $id): array
    {
        $data = $request->validate($this->metadataRules());
        $query = $this->lot($id);

        return DB::transaction(function () use ($query, $data) {
            [$variant, $lot] = $this->lockLot($query);
            $this->ensureUniqueCode($variant->id, $data['ma_lo'], $lot->id);
            $query->update($data + ['ngay_cap_nhat' => now()]);

            return ['lot' => $query->first()];
        }, 3);
    }

    public function adjust(Request $request, StockLedger $ledger, string $id): array
    {
        $data = $request->validate([
            'so_luong' => 'required|integer|between:-2147483647,2147483647|not_in:0',
            'ly_do' => 'required|string|max:1000',
        ]);
        $query = $this->lot($id);

        return DB::transaction(function () use ($query, $data, $request, $ledger) {
            [$variant, $lot] = $this->lockLot($query);
            $ledger->change($variant, $lot, (int) $data['so_luong'], 'ADJUSTMENT', $request->user('sanctum')->id, $data['ly_do']);

            return ['lot' => $query->first()];
        }, 3);
    }

    private function lot(string $id): Builder
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);

        return DB::table('lo_hang')->where('id', $id);
    }

    private function lockLot(Builder $query): array
    {
        $variantId = $query->value('id_bien_the') ?? abort(404, 'Không tìm thấy lô hàng.');
        $variant = DB::table('bien_the_san_pham')->where('id', $variantId)->lockForUpdate()->first();
        $lot = $query->lockForUpdate()->first() ?? abort(404, 'Không tìm thấy lô hàng.');

        return [$variant, $lot];
    }

    private function ensureUniqueCode(int $variant, string $code, ?int $id = null): void
    {
        if (DB::table('lo_hang')->where('id_bien_the', $variant)->where('ma_lo', $code)
            ->when($id !== null, fn (Builder $query) => $query->where('id', '<>', $id))->exists()) {
            throw ValidationException::withMessages(['ma_lo' => 'Mã lô đã tồn tại cho biến thể này.']);
        }
    }

    private function metadataRules(): array
    {
        return [
            'ma_lo' => 'required|string|max:120',
            'ngay_san_xuat' => 'nullable|date_format:Y-m-d|before_or_equal:han_su_dung',
            'han_su_dung' => 'required|date_format:Y-m-d',
            'gia_von' => 'nullable|numeric|min:0|max:999999999999',
        ];
    }
}
