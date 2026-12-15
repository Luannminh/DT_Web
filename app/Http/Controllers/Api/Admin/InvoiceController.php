<?php

namespace App\Http\Controllers\Api\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:255', 'status' => 'nullable|in:DRAFT,ISSUED,CANCELLED']);
        $invoices = DB::table('hoa_don as h')->join('don_hang as d', 'd.id', '=', 'h.id_don_hang');
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $invoices->where(fn (Builder $row) => $row->whereLike('h.so_hoa_don', $term)
                ->orWhereLike('h.ten_nguoi_mua', $term)->orWhereLike('d.ma_don_hang', $term));
        }
        if (isset($filters['status'])) {
            $invoices->where('h.trang_thai', $filters['status']);
        }

        return $invoices->orderByDesc('h.id')->paginate(10, [
            'h.id', 'h.so_hoa_don', 'h.ten_nguoi_mua', 'h.trang_thai', 'h.tong_thanh_toan', 'h.ngay_tao', 'd.ma_don_hang',
        ])->withQueryString();
    }

    public function show(string $id): array
    {
        $invoice = $this->invoice($id)->first() ?? abort(404, 'Không tìm thấy hóa đơn.');
        $order = DB::table('don_hang')->where('id', $invoice->id_don_hang)->first(['id', 'ma_don_hang', 'trang_thai', 'trang_thai_thanh_toan']);

        return [
            'invoice' => $invoice, 'order' => $order,
            'can_issue' => $invoice->trang_thai === 'DRAFT' && $this->paidAndDelivered($order),
            'items' => DB::table('chi_tiet_hoa_don')->where('id_hoa_don', $invoice->id)->orderBy('id')->get(),
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->partyRules() + ['id_don_hang' => 'required|integer|min:1']);
        $id = DB::transaction(function () use ($data, $request) {
            $order = DB::table('don_hang')->where('id', $data['id_don_hang'])->lockForUpdate()->first()
                ?? abort(404, 'Không tìm thấy đơn hàng.');
            abort_if($order->trang_thai === 'CANCELLED', 409, 'Đơn đã hủy không thể tạo hóa đơn.');
            abort_if(DB::table('hoa_don')->where('id_don_hang', $order->id)->exists(), 409, 'Đơn hàng đã có hóa đơn.');
            $items = DB::table('chi_tiet_don_hang')->where('id_don_hang', $order->id)->orderBy('id')->get();
            abort_if($items->isEmpty(), 409, 'Đơn hàng chưa có dòng sản phẩm.');
            $data['ten_nguoi_mua'] ??= $order->ten_khach_hang;
            $data['dia_chi_nguoi_mua'] ??= $order->dia_chi_giao_hang;
            $data['email_nguoi_mua'] ??= $order->email_khach_hang;
            $id = DB::table('hoa_don')->insertGetId($data + [
                'id_quan_tri_vien' => $request->user('sanctum')->id,
                'tien_hang_chua_thue' => $order->tien_hang, 'tien_giam_gia' => $order->tien_giam_gia,
                'phi_van_chuyen_chua_thue' => $order->phi_van_chuyen, 'tong_tien_thue' => 0,
            ]);
            DB::table('chi_tiet_hoa_don')->insert($items->map(fn ($item) => [
                'id_hoa_don' => $id, 'id_chi_tiet_don_hang' => $item->id, 'ten_san_pham' => $item->ten_san_pham,
                'ten_bien_the' => $item->ten_bien_the, 'don_vi_tinh' => $item->don_vi_tinh,
                'so_luong' => $item->so_luong, 'don_gia_chua_thue' => $item->don_gia, 'thue_suat' => 0,
            ])->all());

            return $id;
        }, 3);

        return response()->json($this->show((string) $id), 201);
    }

    public function update(Request $request, string $id): array
    {
        $data = $request->validate($this->partyRules(editing: true));
        $query = $this->invoice($id);
        DB::transaction(function () use ($request, $query, $data) {
            $invoice = $query->lockForUpdate()->first() ?? abort(404, 'Không tìm thấy hóa đơn.');
            abort_unless($invoice->trang_thai === 'DRAFT', 409, 'Chỉ sửa được hóa đơn nháp.');
            $query->update($data + ['id_quan_tri_vien' => $request->user('sanctum')->id, 'ngay_cap_nhat' => now()]);
        }, 3);

        return $this->show($id);
    }

    public function issue(Request $request, string $id): array
    {
        $query = $this->invoice($id);
        DB::transaction(function () use ($request, $query) {
            $orderId = $query->value('id_don_hang') ?? abort(404, 'Không tìm thấy hóa đơn.');
            $order = DB::table('don_hang')->where('id', $orderId)->lockForUpdate()->first();
            $invoice = $query->lockForUpdate()->first();
            if ($invoice->trang_thai === 'ISSUED') {
                return;
            }
            abort_unless($invoice->trang_thai === 'DRAFT' && $this->paidAndDelivered($order), 409, 'Chỉ phát hành hóa đơn nháp khi đơn đã giao và đã thanh toán.');
            $query->update([
                'so_hoa_don' => 'HD-INT-'.$invoice->id, 'trang_thai' => 'ISSUED', 'ngay_phat_hanh' => now(),
                'id_quan_tri_vien' => $request->user('sanctum')->id, 'ngay_cap_nhat' => now(),
            ]);
        }, 3);

        return $this->show($id);
    }

    public function cancel(Request $request, string $id): array
    {
        $reason = $request->validate(['ly_do_huy' => 'required|string|max:1000'])['ly_do_huy'];
        $query = $this->invoice($id);
        DB::transaction(function () use ($query, $reason, $request) {
            $invoice = $query->lockForUpdate()->first() ?? abort(404, 'Không tìm thấy hóa đơn.');
            if ($invoice->trang_thai !== 'CANCELLED') {
                $query->update([
                    'trang_thai' => 'CANCELLED', 'ngay_huy' => now(), 'ly_do_huy' => $reason,
                    'id_quan_tri_vien' => $request->user('sanctum')->id, 'ngay_cap_nhat' => now(),
                ]);
            }
        }, 3);

        return $this->show($id);
    }

    private function partyRules(bool $editing = false): array
    {
        return [
            'ten_nguoi_ban' => 'required|string|max:255', 'dia_chi_nguoi_ban' => 'required|string|max:1000',
            'ma_so_thue_nguoi_ban' => 'nullable|string|max:32',
            'ten_nguoi_mua' => $editing ? 'required|string|max:255' : 'nullable|string|max:255',
            'dia_chi_nguoi_mua' => 'nullable|string|max:1000', 'email_nguoi_mua' => 'nullable|email|max:255',
            'ma_so_thue_nguoi_mua' => 'nullable|string|max:32',
        ];
    }

    private function invoice(string $id): Builder
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);

        return DB::table('hoa_don')->where('id', $id);
    }

    private function paidAndDelivered(object $order): bool
    {
        return $order->trang_thai === 'DELIVERED' && $order->trang_thai_thanh_toan === 'PAID';
    }
}
