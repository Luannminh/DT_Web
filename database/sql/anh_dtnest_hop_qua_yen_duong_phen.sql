BEGIN;
DELETE FROM public.hinh_anh_san_pham h USING public.san_pham p
WHERE h.id_san_pham = p.id AND p.duong_dan = 'dtnest-hop-qua-yen-duong-phen'
  AND h.url_hinh_anh IN (
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08837.jpg',
    '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08838.jpg'
  );

UPDATE public.hinh_anh_san_pham h
SET thu_tu = a.pos, la_anh_chinh = (a.pos = 1), van_ban_thay_the = p.ten || ' - ' || a.ten
FROM public.san_pham p, (VALUES
    (1, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08831.jpg', 'Mặt trước'),
    (2, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08839.jpg', 'Mặt sau')
) AS a(pos, url, ten)
WHERE p.duong_dan = 'dtnest-hop-qua-yen-duong-phen' AND h.id_san_pham = p.id AND h.url_hinh_anh = a.url;
COMMIT;
