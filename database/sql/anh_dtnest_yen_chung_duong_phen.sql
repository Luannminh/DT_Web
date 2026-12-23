BEGIN;
DELETE FROM public.hinh_anh_san_pham h USING public.san_pham p
WHERE h.id_san_pham = p.id AND p.duong_dan = 'dtnest-yen-chung-duong-phen'
  AND h.url_hinh_anh IN (
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08841.jpg',
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08844.jpg',
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Khay/DSC01657.jpg',
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Khay/DSC01658.jpg',
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Lốc/DSC08829.jpg'
  );

UPDATE public.hinh_anh_san_pham h
SET thu_tu = a.pos, la_anh_chinh = (a.pos = 1), van_ban_thay_the = p.ten || ' - ' || a.ten
FROM public.san_pham p, (VALUES
    (1, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08847.jpg', 'Hũ 70ml'),
    (2, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08840.jpg', 'Hộp 70ml'),
    (3, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08857.jpg', 'Hũ lẻ'),
    (4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Khay/DSC01660.jpg', 'Khay màng co 6 hũ'),
    (5, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Lốc/DSC08827.jpg', 'Lốc 6 hũ'),
    (6, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Lốc/DSC08828.jpg', 'Hộp quà')
) AS a(pos, url, ten)
WHERE p.duong_dan = 'dtnest-yen-chung-duong-phen' AND h.id_san_pham = p.id AND h.url_hinh_anh = a.url;
COMMIT;
