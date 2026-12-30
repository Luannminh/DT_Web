<?php

namespace App\Http\Controllers\Api\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController
{
    public function index(Request $request): array
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255', 'rating' => 'nullable|integer|between:1,5',
            'visible' => 'nullable|boolean', 'product' => 'nullable|integer|min:1',
            'page' => 'sometimes|integer|min:1|max:1000000',
        ]);
        $query = DB::table('danh_gia as r')
            ->join('khach_hang as c', 'r.id_khach_hang', '=', 'c.id')
            ->join('san_pham as p', 'r.id_san_pham', '=', 'p.id')
            ->leftJoin('don_hang as o', 'r.id_don_hang', '=', 'o.id');
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $q) => $q->whereLike('p.ten', $term)->orWhereLike('c.ho_ten', $term)
                ->orWhereLike('o.ma_don_hang', $term)->orWhereLike('r.noi_dung', $term));
        }
        if (isset($filters['product'])) {
            $query->where('p.id', $filters['product']);
        }
        if (isset($filters['rating'])) {
            $query->where('r.so_sao', $filters['rating']);
        }
        if (isset($filters['visible'])) {
            $query->where('r.trang_thai', $request->boolean('visible'));
        }
        $average = (clone $query)->avg('r.so_sao');
        $page = $query->orderByDesc('r.ngay_tao')->orderByDesc('r.id')->paginate(10, [
            'r.id', 'p.ten as product', 'c.ho_ten as author', 'o.ma_don_hang as code',
            'r.so_sao as rating', 'r.noi_dung as content', 'r.ngay_tao as created_at',
            'r.trang_thai as visible', 'r.phan_hoi as reply', 'r.bien_the_da_mua as variants',
        ]);

        return $page->toArray() + [
            'average' => $average === null ? null : round($average, 1),
            'products' => DB::table('san_pham')->whereIn('id', DB::table('danh_gia')->select('id_san_pham'))
                ->orderBy('ten')->get(['id', 'ten']),
        ];
    }

    public function update(Request $request, string $id)
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);
        $data = $request->validate([
            'visible' => 'required_without:reply|boolean',
            'reply' => 'required_without:visible|string|max:2000',
        ]);
        $now = now()->toIso8601String();
        $changes = ['ngay_cap_nhat' => $now];
        if (isset($data['visible'])) {
            $changes['trang_thai'] = $data['visible'];
        }
        if (isset($data['reply'])) {
            $changes += ['phan_hoi' => $data['reply'], 'ngay_phan_hoi' => $now];
        }
        abort_unless(DB::table('danh_gia')->where('id', $id)->update($changes), 404, 'Không tìm thấy đánh giá.');

        return response()->noContent();
    }
}
