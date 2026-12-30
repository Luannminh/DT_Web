<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $driver = DB::getDriverName();

        DB::transaction(function () use ($driver) {
            if ($driver === 'pgsql') {
                DB::statement("SET LOCAL search_path TO public");
            }

            $this->seedDanhMuc();
            $this->seedSanPham();
            $this->seedBienTheSanPham();
            $this->seedHinhAnhSanPham();
            $this->seedKhuyenMai();
            $this->seedLoHang();

            if ($driver === 'pgsql') {
                $this->syncSequences([
                    'danh_muc' => 'public.danh_muc_id_seq',
                    'san_pham' => 'public.san_pham_id_seq',
                    'bien_the_san_pham' => 'public.bien_the_san_pham_id_seq',
                    'hinh_anh_san_pham' => 'public.hinh_anh_san_pham_id_seq',
                    'khuyen_mai' => 'public.khuyen_mai_id_seq',
                    'lo_hang' => 'public.lo_hang_id_seq',
                ]);
            }
        });
    }

    private function seedDanhMuc(): void
    {
        $now = '2026-12-09 01:50:45.276067+00';

        $rows = [
            [
                'id' => 1,
                'id_danh_muc_cha' => null,
                'ten' => 'Yến chưng',
                'duong_dan' => 'yen-chung',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 1,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            [
                'id' => 2,
                'id_danh_muc_cha' => null,
                'ten' => 'Sữa yến',
                'duong_dan' => 'sua-yen',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 2,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            [
                'id' => 3,
                'id_danh_muc_cha' => null,
                'ten' => 'Yến tươi',
                'duong_dan' => 'yen-tuoi',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 3,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            [
                'id' => 4,
                'id_danh_muc_cha' => null,
                'ten' => 'Rong nho',
                'duong_dan' => 'rong-nho',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 4,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            [
                'id' => 5,
                'id_danh_muc_cha' => null,
                'ten' => 'Thạch rong nho',
                'duong_dan' => 'thach-rong-nho',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 5,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            [
                'id' => 6,
                'id_danh_muc_cha' => null,
                'ten' => 'Chè yến',
                'duong_dan' => 'che-yen',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 6,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            [
                'id' => 7,
                'id_danh_muc_cha' => null,
                'ten' => 'Nước trái cây yến sào',
                'duong_dan' => 'nuoc-trai-cay-yen-sao',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 7,
                'dang_hoat_dong' => true,
                'ngay_tao' => $now,
                'ngay_cap_nhat' => $now,
            ],
            // Insert danh mục cha (id=8) trước danh mục con (id=9)
            [
                'id' => 8,
                'id_danh_muc_cha' => null,
                'ten' => 'Danh mục mẫu',
                'duong_dan' => 'demo-fixture-danh-muc',
                'mo_ta' => 'Danh mục dùng để kiểm thử',
                'url_hinh_anh' => null,
                'thu_tu' => 0,
                'dang_hoat_dong' => false,
                'ngay_tao' => '2026-12-10 02:02:25.723745+00',
                'ngay_cap_nhat' => '2026-12-11 08:56:52+00',
            ],
            [
                'id' => 9,
                'id_danh_muc_cha' => 8,
                'ten' => 'Danh mục con mẫu',
                'duong_dan' => 'demo-fixture-danh-muc-con',
                'mo_ta' => null,
                'url_hinh_anh' => null,
                'thu_tu' => 0,
                'dang_hoat_dong' => false,
                'ngay_tao' => '2026-12-10 02:02:25.723745+00',
                'ngay_cap_nhat' => '2026-12-11 08:56:48+00',
            ],
        ];

        $this->upsertRows('danh_muc', $rows, ['id']);
    }

    private function seedSanPham(): void
    {
        $rows = [
            [1, 1, 'KhaNest - Yến chưng đường phèn 70ml', 'khanest-yen-chung-duong-phen', 'Yến chưng đường phèn KhaNest, hũ 70 ml.', 'KhaNest yến chưng đường phèn là dòng yến chưng vị ngọt, đóng hũ 70 ml. Hũ lẻ phù hợp khi muốn dùng thử hoặc mua từng phần. Lốc 6 hũ thuận tiện khi mua dùng chung trong gia đình, còn hộp quà 6 hũ là lựa chọn để biếu tặng. Cả ba quy cách đều thuộc cùng dòng yến chưng đường phèn, khác nhau ở cách đóng gói và số hũ.', 'KhaNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Thành phần được nêu trong tên sản phẩm gồm tổ yến và đường phèn. Xem nhãn để biết thành phần đầy đủ và hàm lượng.', 'Kiểm tra niêm phong và hạn dùng trước khi mở hũ. Xem hướng dẫn dùng và bảo quản trên nhãn của quy cách đã chọn.'],
            [2, 1, 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', 'khanest-yen-tre-em-taurine-lysine', 'Yến chưng KhaNest dòng trẻ em Taurine + Lysine.', 'Yến chưng Taurine + Lysine thuộc dòng KhaNest dành cho trẻ em. Tên phiên bản trên nhãn giúp phân biệt với dòng KhaNest Canxi khi đặt hàng. Sản phẩm có hũ bán lẻ để mua từng phần và lốc 6 hũ để mua nhiều phần cùng lúc. Khi chọn cho trẻ, kiểm tra độ tuổi sử dụng, khẩu phần và thành phần trên nhãn của đúng phiên bản.', 'KhaNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tổ yến, taurine và lysine là các thành phần được nêu trong tên sản phẩm. Xem nhãn để biết danh sách đầy đủ và hàm lượng.', 'Đọc hướng dẫn trên nhãn về độ tuổi, khẩu phần và bảo quản. Người lớn kiểm tra nhãn và tình trạng hũ trước khi cho trẻ dùng.'],
            [3, 1, 'KhaNest - Yến chưng dành cho trẻ em Canxi', 'khanest-yen-tre-em-canxi', 'Yến chưng KhaNest dòng trẻ em Canxi, có hũ lẻ và lốc 6 hũ.', 'Yến chưng KhaNest phiên bản Canxi là một lựa chọn trong dòng sản phẩm dành cho trẻ em. Chữ Canxi trên bao bì dùng để nhận biết phiên bản này khi chọn giữa các dòng KhaNest. Danh mục có hũ bán lẻ và lốc 6 hũ. Hũ lẻ tiện khi muốn xem bao bì và dùng thử, còn lốc phù hợp khi đã chọn được phiên bản cần mua.', 'KhaNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tổ yến và canxi là các thành phần được nêu trong tên sản phẩm. Dạng canxi, hàm lượng và danh sách đầy đủ xem trên nhãn.', 'Kiểm tra độ tuổi sử dụng, khẩu phần và những lưu ý trên nhãn. Người lớn mở hũ và chuẩn bị phần dùng theo hướng dẫn trên bao bì.'],
            [4, 1, 'DTNest - Yến chưng đường phèn 70ml', 'dtnest-yen-chung-duong-phen', 'Yến chưng đường phèn DTNest, hũ 70 ml.', 'DTNest yến chưng đường phèn được đóng hũ 70 ml và bán theo ba quy cách. Hũ lẻ là lựa chọn khi chỉ muốn lấy từng phần. Lốc 6 hũ và khay màng co 6 hũ có cùng số hũ nhưng kiểu đóng gói khác nhau. Khi đặt mua để chia phần hoặc dùng chung, có thể xem ảnh của biến thể để chọn kiểu đóng gói phù hợp.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Thành phần được nêu trong tên sản phẩm gồm tổ yến và đường phèn. Xem nhãn hũ để biết công thức đầy đủ.', 'Kiểm tra hạn dùng và nắp hũ trước khi mở. Dùng và bảo quản theo nhãn trên hũ, kể cả khi mua theo lốc hoặc khay.'],
            [5, 1, 'DTNest - Hộp quà yến chưng đường phèn', 'dtnest-hop-qua-yen-duong-phen', 'Hộp quà DTNest gồm 6 hũ yến chưng đường phèn.', 'Đây là quy cách hộp quà của dòng yến chưng đường phèn DTNest. Mỗi hộp gồm 6 hũ để có thể gửi biếu theo nguyên hộp hoặc mở ra chia thành từng phần. Kiểu hộp quà phân biệt sản phẩm này với hũ lẻ, lốc và khay màng co trong cùng dòng. Người mua có thể xem ảnh quy cách để nhận biết hộp khi chọn quà.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tổ yến và đường phèn là các thành phần được nêu cho dòng yến chưng này. Xem nhãn trên từng hũ để biết thành phần đầy đủ.', 'Mở hộp và kiểm tra niêm phong, hạn dùng của từng hũ. Làm theo hướng dẫn trên nhãn hũ khi dùng hoặc bảo quản các hũ còn lại.'],
            [6, 1, 'DTNest - Yến chưng dành cho trẻ em 70ml', 'dtnest-yen-tre-em', 'Yến chưng DTNest dòng trẻ em, hũ 70 ml.', 'DTNest yến chưng dòng trẻ em được bán theo hũ 70 ml. Ngoài hũ lẻ còn có lốc 6 hũ, khay màng co 6 hũ và hộp quà 6 hũ. Các quy cách nhiều hũ khác nhau ở kiểu bao bì, vì vậy nên chọn đúng biến thể khi muốn mua để dùng trong gia đình hoặc biếu tặng. Thông tin dành cho trẻ nằm trên nhãn của từng hũ.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tổ yến được nêu trong tên sản phẩm. Xem nhãn để biết đầy đủ các thành phần, hàm lượng và lưu ý dị ứng nếu có.', 'Người lớn xem độ tuổi khuyến nghị, khẩu phần và hướng dẫn bảo quản trên nhãn trước khi cho trẻ dùng.'],
            [7, 1, 'DTNest - Yến chưng không đường 70ml', 'dtnest-yen-khong-duong', 'Yến chưng không đường DTNest, hũ 70 ml hoặc hộp quà 6 hũ.', 'DTNest yến chưng không đường là phiên bản được ghi riêng trong danh mục DTNest. Sản phẩm có hũ lẻ 70 ml để chọn từng phần và hộp quà 6 hũ để biếu hoặc dùng chung. Khi đặt hàng, đối chiếu tên biến thể và nhãn trên bao bì để chọn đúng phiên bản. Bảng thành phần và thông tin dinh dưỡng trên nhãn cung cấp chi tiết về công thức.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tổ yến được nêu trong tên sản phẩm, phiên bản ghi là không đường. Xem nhãn để biết thành phần và thông tin dinh dưỡng đầy đủ.', 'Kiểm tra niêm phong và hạn dùng của hũ. Làm theo hướng dẫn dùng và bảo quản trên nhãn sản phẩm.'],
            [8, 1, 'DTNest - Yến chưng đường phèn tứ vị 70ml', 'dtnest-yen-tu-vi', 'Yến chưng đường phèn tứ vị DTNest, hũ 70 ml.', 'Yến chưng đường phèn tứ vị là một phiên bản của dòng yến chưng DTNest, đóng hũ 70 ml. Người mua có thể chọn hũ lẻ, lốc 6 hũ hoặc hộp quà 6 hũ. Hũ lẻ phù hợp khi muốn thử phiên bản tứ vị trước, còn các quy cách 6 hũ tiện khi mua để chia phần. Đối chiếu chữ tứ vị trên bao bì khi chọn giữa các dòng yến chưng của DTNest.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tên sản phẩm nêu tổ yến và đường phèn, với tên phiên bản là tứ vị. Xem nhãn để biết đầy đủ nguyên liệu của phiên bản.', 'Đọc hướng dẫn trên hũ, kiểm tra hạn dùng và niêm phong trước khi mở. Bảo quản theo thông tin ghi trên bao bì.'],
            [9, 1, 'DTNest - Yến chưng đông trùng hạ thảo 70ml', 'dtnest-yen-dong-trung-ha-thao', 'Yến chưng đông trùng hạ thảo DTNest, hũ 70 ml.', 'DTNest yến chưng đông trùng hạ thảo thuộc dòng yến chưng đóng hũ 70 ml. Bao bì của phiên bản này mang tên đông trùng hạ thảo để phân biệt với dòng đường phèn, tứ vị và không đường. Có thể chọn hũ lẻ để mua từng phần, lốc 6 hũ để dùng chung hoặc hộp quà 6 hũ khi cần một quy cách biếu tặng.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tổ yến và đông trùng hạ thảo là các thành phần được nêu trong tên sản phẩm. Xem nhãn để biết hàm lượng và công thức đầy đủ.', 'Kiểm tra hạn dùng và đọc hướng dẫn trên nhãn hũ. Dùng và bảo quản theo thông tin của nhà sản xuất trên bao bì.'],
            [10, 2, 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', 'dtnest-sua-yen-tre-em', 'Thực phẩm bổ sung sữa yến DTNest dòng trẻ em, hũ 70 ml.', 'Sữa yến DTNest dành cho trẻ em được giới thiệu trong danh mục là thực phẩm bổ sung và đóng hũ 70 ml. Quầy hàng có hũ lẻ và khay màng co 4 hũ, giúp người mua chọn số lượng theo nhu cầu. Khi chọn sản phẩm cho trẻ, hãy xem bảng thành phần, thông tin dị ứng và hướng dẫn sử dụng trên nhãn của đúng quy cách.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tên sản phẩm ghi sữa yến. Xem nhãn để xác định nguyên liệu cụ thể, hàm lượng và thông tin dị ứng.', 'Kiểm tra độ tuổi sử dụng, khẩu phần và lưu ý dị ứng trên nhãn. Người lớn kiểm tra hạn dùng, mở hũ và làm theo hướng dẫn sử dụng trên bao bì.'],
            [11, 3, 'DTNest - Yến tươi', 'dtnest-yen-tuoi', 'Yến tươi DTNest, quy cách thố 800 g.', 'DTNest yến tươi được bán theo thố 800 g. Đây là quy cách tính theo khối lượng, phù hợp khi cần chọn lượng nguyên liệu để chuẩn bị nhiều phần. Khi đặt hàng, đối chiếu tên yến tươi và quy cách thố 800 g. Xem nhãn để xác định cách chế biến và điều kiện bảo quản của sản phẩm trước khi lên kế hoạch sử dụng.', 'DTNest', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Yến tươi được nêu trong tên sản phẩm. Xem nhãn thố để biết thành phần đầy đủ.', 'Đọc nhãn thố để xác định các bước chuẩn bị hoặc chế biến trước khi dùng. Tuân theo nhiệt độ, thời gian bảo quản và hạn dùng ghi trên bao bì.'],
            [12, 4, 'Okinawa - Rong nho tách nước', 'okinawa-rong-nho-tach-nuoc', 'Rong nho tách nước Okinawa, có hộp và túi zip.', 'Rong nho tách nước Okinawa có ba quy cách để chọn theo lượng cần chuẩn bị. Hộp 100 g gồm 5 gói và hộp 240 g gồm 12 gói, thuận tiện khi muốn mở từng phần. Túi zip 100 g là lựa chọn đóng túi. Sau khi chuẩn bị đúng hướng dẫn của quy cách đã chọn, rong nho có thể dùng kèm salad, món cuốn hoặc các món ăn khác.', 'Okinawa', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Rong nho là nguyên liệu được nêu trong tên sản phẩm. Xem nhãn của hộp hoặc túi để biết đầy đủ thành phần và thông tin gói đi kèm, nếu có.', 'Chuẩn bị rong nho theo các bước và thời gian ghi trên bao bì trước khi dùng. Với hộp chia gói, chỉ mở số gói cần dùng và bảo quản phần còn lại theo nhãn.'],
            [13, 5, 'Thạch thanh rong nho', 'thach-thanh-rong-nho', 'Thạch rong nho dạng thanh, có hộp 15 cây và gói theo khối lượng.', 'Thạch rong nho dạng thanh được bán theo hộp 15 cây hoặc theo khối lượng 500 g và 1.000 g. Hộp tính theo cây tiện khi muốn chia số phần trước khi mua. Hai quy cách theo khối lượng phù hợp khi chọn lượng thạch để dùng chung. Kiểm tra tên biến thể khi đặt hàng để phân biệt hộp 15 cây với các lựa chọn theo gam.', null, false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Rong nho được nêu trong tên sản phẩm. Xem nhãn của quy cách đã chọn để biết thành phần và hương vị cụ thể.', 'Kiểm tra hạn dùng, mở phần cần dùng và sử dụng theo nhãn. Với trẻ nhỏ, làm theo cảnh báo và hướng dẫn độ tuổi ghi trên bao bì.'],
            [14, 6, 'Chè yến', 'che-yen-chen', 'Chè yến đóng chén, có phiên bản ngũ vị và rong nho.', 'Chè yến được bán theo từng chén với hai lựa chọn là ngũ vị và rong nho. Mua chén lẻ phù hợp khi muốn thử riêng từng vị hoặc phối số lượng khác nhau cho mỗi người. Tên phiên bản được ghi trong lựa chọn quy cách, giúp phân biệt chén ngũ vị và chén rong nho khi đặt hàng. Thành phần của mỗi vị cần đối chiếu trên nhãn chén tương ứng.', null, false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tên dòng sản phẩm nêu tổ yến. Rong nho được nêu ở phiên bản chén rong nho. Xem nhãn từng chén để biết công thức của hai phiên bản.', 'Kiểm tra nhãn, hạn dùng và niêm phong trước khi mở chén. Dùng và bảo quản theo hướng dẫn riêng của vị đã chọn.'],
            [15, 6, 'Hộp chè yến cao cấp', 'hop-che-yen-cao-cap', 'Hộp chè yến kết hợp chén rong nho và chén ngũ vị.', 'Hộp chè yến phối hai phiên bản rong nho và ngũ vị trong cùng một hộp. Hộp 2 chén có một chén mỗi loại. Hai quy cách Cao cấp và Premium đều gồm 4 chén, chia đều thành hai chén rong nho và hai chén ngũ vị. Có thể chọn theo số phần cần chia và xem ảnh của từng hộp để nhận biết kiểu đóng gói khi mua biếu.', null, false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Hộp gồm chè yến phiên bản rong nho và ngũ vị. Xem nhãn của từng chén để biết đầy đủ thành phần của từng loại.', 'Đối chiếu vị trên nhãn từng chén trước khi chia phần. Kiểm tra niêm phong và hạn dùng, sau đó làm theo hướng dẫn trên chén.'],
            [16, 5, 'Thạch mềm rong nho 4 vị', 'thach-mem-rong-nho-4-vi', 'Thạch mềm rong nho, hộp phối 4 vị.', 'Thạch mềm rong nho được phối bốn vị trong một hộp. Quy cách này phù hợp khi muốn thử nhiều vị trong cùng lần mua hoặc chia cho nhiều người. Chữ 4 vị trên tên biến thể giúp nhận biết sản phẩm với thạch rong nho bán theo thanh hoặc theo khối lượng. Tên từng vị và thông tin thành phần xem trên nhãn của hộp.', null, false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Rong nho được nêu trong tên sản phẩm. Xem nhãn hộp để biết các hương vị, thành phần từng vị và thông tin dị ứng nếu có.', 'Kiểm tra hạn dùng và lấy phần cần dùng theo hướng dẫn trên nhãn. Tuân theo lưu ý độ tuổi và cảnh báo khi cho trẻ nhỏ dùng.'],
            [17, 7, 'Baby Joy - Nước trái cây yến sào rong nho', 'baby-joy-nuoc-trai-cay-yen-sao-rong-nho', 'Nước trái cây yến sào rong nho Baby Joy, có 5 vị.', 'Baby Joy là dòng nước trái cây yến sào rong nho có năm lựa chọn bán theo hộp gồm dâu, dưa lưới, xoài, vải và việt quất. Mỗi lựa chọn trong danh mục tương ứng với một vị, thuận tiện khi muốn đặt nhiều hộp cùng vị hoặc phối nhiều vị giữa các hộp. Khi nhận hàng, đối chiếu tên vị trên nhãn với lựa chọn đã đặt.', 'Baby Joy', false, true, '2026-12-09 01:50:45.276067+00', '2026-12-11 01:33:08.559558+00', 'Tên sản phẩm nêu nước trái cây, yến sào và rong nho. Xem nhãn của đúng vị để biết nguyên liệu, hàm lượng và thành phần đầy đủ.', 'Kiểm tra vị, hạn dùng và tình trạng bao bì trước khi mở. Dùng và bảo quản theo hướng dẫn trên hộp của vị đã chọn.'],
            [20, 8, 'Test 1', 'test-sp', 'San pham test', 'San pham test', 'Test', false, false, '2026-12-11 15:53:45.334418+00', '2026-12-11 08:57:40+00', 'San pham test', 'San pham test'],
            [21, 1, 'Test Payment', 'test-payment', 'Test', null, 'KhaNest', false, true, '2026-12-17 13:57:14.81133+00', '2026-12-17 13:57:14.81133+00', null, null],
        ];

        $columns = [
            'id', 'id_danh_muc', 'ten', 'duong_dan', 'mo_ta_ngan', 'mo_ta',
            'thuong_hieu', 'noi_bat', 'dang_hoat_dong', 'ngay_tao', 'ngay_cap_nhat',
            'thanh_phan', 'huong_dan_su_dung',
        ];

        $this->upsertRows('san_pham', $this->mapRows($columns, $rows), ['id']);
    }

    private function seedBienTheSanPham(): void
    {
        $rows = [
            [4, 2, 'KN-YKT70', 'Hũ', 'Hũ', null, 150, null, 1, 38000, null, 26, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-16 19:13:21+00', '90 Hũ/Thùng', 3420000, 35185, '8938548844201', null, null, null, true],
            [33, 14, 'CYRN', 'Chén rong nho', 'Chén', 'Rong nho', 250, null, 1, 110000, null, 56, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 06:53:16+00', '45 Chén/Thùng', 4950000, 101852, '8938548844683', null, null, null, true],
            [26, 11, 'DT-YT800', 'Thố 800g', 'Thố', null, 800, null, 1, 1200000, null, 49, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 20:48:07+00', '18 Thố/Thùng', 21600000, 1111111, '8936150492261', null, null, null, false],
            [1, 1, 'KN-YDP70', 'Hũ 70ml', 'Hũ', null, 150, 70, 1, 37000, null, 24, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '90 Hũ/Thùng', 3330000, 34259, '8938548844140', 34.5, 29.5, 24.5, true],
            [2, 1, 'KN-YDP70L6', 'Lốc 6 hũ', 'Lốc', null, 950, 70, 6, 216000, null, 24, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '16 Lốc/Thùng', 3456000, 200000, '8938548844157', 33.5, 31.5, 23.5, true],
            [3, 1, 'KN-YDP70HQ', 'Hộp quà 6 hũ', 'Hộp', null, 1150, 70, 6, 240000, null, 26, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '8 Hộp/Thùng', 1920000, 222222, '8938548844164', 51.5, 37.5, 34.0, true],
            [5, 2, 'KN-YKT70L6', 'Lốc 6 hũ', 'Lốc', null, 950, null, 6, 228000, null, 25, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '16 Lốc/Thùng', 3648000, 211111, '8938548844218', null, null, null, true],
            [6, 3, 'KN-YKC70', 'Hũ', 'Hũ', null, 150, null, 1, 38000, null, 30, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '90 Hũ/Thùng', 3420000, 35185, '8938548844171', null, null, null, true],
            [7, 3, 'KN-YKC70L6', 'Lốc 6 hũ', 'Lốc', null, 950, null, 6, 228000, null, 31, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '16 Lốc/Thùng', 3648000, 211111, '8938548844188', null, null, null, true],
            [17, 7, 'DT-YKD70HQ', 'Hộp quà 6 hũ', 'Hộp', null, 1150, 70, 6, 290000, null, 41, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '6 Hộp/Thùng', 1740000, 268519, '8936150493220', 35.5, 35.5, 32.5, true],
            [18, 8, 'DT-YTV70', 'Hũ 70ml', 'Hũ', 'Tứ vị', 150, 70, 1, 50000, null, 42, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '60 Hũ/Thùng', 3000000, 46296, '8936150492391', 29.5, 23.7, 24.2, true],
            [19, 8, 'DT-YTV70L6', 'Lốc 6 hũ', 'Lốc', 'Tứ vị', 950, 70, 6, 300000, null, 43, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '20 Lốc/Thùng', 6000000, 277778, '8936150492407', 36.0, 32.5, 32.5, true],
            [20, 8, 'DT-YTV70HQ', 'Hộp quà 6 hũ', 'Hộp', 'Tứ vị', 1150, 70, 6, 320000, null, 44, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '6 Hộp/Thùng', 1920000, 296296, '8936150492537', 35.5, 35.5, 32.5, true],
            [21, 9, 'DT-YDT70', 'Hũ 70ml', 'Hũ', null, 150, 70, 1, 60000, null, 45, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '60 Hũ/Thùng', 3600000, 55556, '8936150492414', 29.5, 23.7, 24.2, true],
            [22, 9, 'DT-YDT70L6', 'Lốc 6 hũ', 'Lốc', null, 950, 70, 6, 360000, null, 46, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '20 Lốc/Thùng', 7200000, 333333, '8936150492421', 36.0, 32.5, 32.5, true],
            [23, 9, 'DT-YDT70HQ', 'Hộp quà 6 hũ', 'Hộp', null, 1150, 70, 6, 380000, null, 47, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '6 Hộp/Thùng', 2280000, 351852, '8936150492520', 35.5, 35.5, 32.5, true],
            [24, 10, 'DT-STK70', 'Hũ 70ml', 'Hũ', null, 150, 70, 1, 60000, null, 48, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '60 Hũ/Thùng', 3600000, 55556, '8936150492698', 29.5, 23.7, 24.2, true],
            [25, 10, 'DT-STK70C4', 'Khay màng co 4 hũ', 'Khay', null, 630, 70, 4, 230000, null, 49, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '27 Khay/Thùng', 6210000, 212963, '8936150493718', 34.0, 34.0, 24.5, true],
            [27, 12, 'DT-RT100', 'Túi zip 100g', 'Túi', null, 100, null, 1, 70000, null, 51, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '50 Túi/Thùng', 3500000, 64815, '8936150492964', 45.0, 32.0, 40.0, false],
            [28, 12, 'DT-RH100', 'Hộp 100g (5 gói)', 'Hộp', null, 100, null, 5, 85000, null, 52, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '60 Hộp/Thùng', 5100000, 78704, '8938505713014', 39.5, 27.0, 47.5, false],
            [29, 12, 'DT-RH240', 'Hộp 240g (12 gói)', 'Hộp', null, 240, null, 12, 190000, null, 53, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '40 Hộp/Thùng', 7600000, 175926, '8936150492629', 39.5, 32.0, 54.0, false],
            [34, 14, 'CYNV', 'Chén ngũ vị', 'Chén', 'Ngũ vị', 250, null, 1, 110000, null, 57, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '45 Chén/Thùng', 4950000, 101852, '8938548844676', null, null, null, true],
            [35, 15, 'HCYTT', 'Hộp Premium 4 chén (2 rong nho, 2 ngũ vị)', 'Hộp', null, 1250, null, 4, 600000, null, 59, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '6 Hộp/Thùng', 3600000, 555556, null, null, null, null, true],
            [36, 15, 'CYH4', 'Hộp cao cấp 4 chén (2 rong nho, 2 ngũ vị)', 'Hộp', null, 1150, null, 4, 480000, null, 60, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '6 Hộp/Thùng', 2880000, 444444, null, null, null, null, true],
            [37, 15, 'CYH2', 'Hộp 2 chén (1 rong nho, 1 ngũ vị)', 'Hộp', null, 600, null, 2, 250000, null, 61, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '12 Hộp/Thùng', 3000000, 231481, null, null, null, null, true],
            [38, 16, 'TM4V', 'Hộp 4 vị', 'Hộp', '4 vị', 650, null, 1, 216000, null, 62, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '12 Hộp/Thùng', 2592000, 200000, '8938548844607', 45.5, 30.5, 38.5, true],
            [39, 17, 'BJVD', 'Hộp vị dâu', 'Hộp', 'Dâu', 1200, null, 1, 300000, null, 63, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '10 Hộp/Thùng', 3000000, 277778, null, null, null, null, true],
            [40, 17, 'BJVDL', 'Hộp vị dưa lưới', 'Hộp', 'Dưa lưới', 1200, null, 1, 300000, null, 64, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '10 Hộp/Thùng', 3000000, 277778, null, null, null, null, true],
            [41, 17, 'BJVX', 'Hộp vị xoài', 'Hộp', 'Xoài', 1200, null, 1, 300000, null, 65, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '10 Hộp/Thùng', 3000000, 277778, null, null, null, null, true],
            [31, 13, 'TTRN500', '500g', 'Phần', null, 500, null, 1, 60000, null, 55, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-10 01:55:59.932385+00', null, null, 55556, null, null, null, null, false],
            [32, 13, 'TTRN1000', '1000g', 'Phần', null, 1000, null, 1, 120000, null, 56, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-10 01:55:59.932385+00', null, null, 111111, null, null, null, null, false],
            [9, 4, 'DT-YDP70C', 'Khay màng co 6 hũ', 'Khay', null, 930, 70, 6, 254000, null, 33, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '18 Khay/Thùng', 4572000, 235185, '8936150492858', 34.0, 34.0, 24.5, true],
            [10, 4, 'DT-YDP70L6', 'Lốc 6 hũ', 'Lốc', null, 950, 70, 6, 264000, null, 34, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '20 Lốc/Thùng', 5280000, 244444, '8936150492384', 36.0, 32.5, 32.5, true],
            [46, 20, 'TEST-1', 'Test-12', 'Lon', 'Ngọt', 50, 70, 3, 23000, null, 0, 5, true, '2026-12-11 15:55:59.809601+00', '2026-12-11 15:55:59.809601+00', 'Hộp', 60000, 20000, null, null, null, null, false],
            [8, 4, 'DT-YDP70', 'Hũ 70ml', 'Hũ', null, 150, 70, 1, 45000, null, 26, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 17:31:50+00', '60 Hũ/Thùng', 2700000, 41667, '8936150492254', 29.5, 23.7, 24.2, true],
            [11, 5, 'DT-YDP70HQ', 'Hộp quà 6 hũ', 'Hộp', null, 1150, 70, 6, 290000, null, 29, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-19 17:51:09+00', '6 Hộp/Thùng', 1740000, 268519, '8936150492285', 35.5, 35.5, 32.5, true],
            [12, 6, 'DT-YK70', 'Hũ 70ml', 'Hũ', null, 150, 70, 1, 46000, null, 36, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '60 Hũ/Thùng', 2760000, 42593, '8936150492322', 29.5, 23.7, 24.2, true],
            [13, 6, 'DT-YK70C', 'Khay màng co 6 hũ', 'Khay', null, 930, 70, 6, 266000, null, 37, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '18 Khay/Thùng', 4788000, 246296, '8936150492841', 34.0, 34.0, 24.5, true],
            [14, 6, 'DT-YK70L6', 'Lốc 6 hũ', 'Lốc', null, 950, 70, 6, 276000, null, 38, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '20 Lốc/Thùng', 5520000, 255556, '8936150492360', 36.0, 32.5, 32.5, true],
            [15, 6, 'DT-YK70HQ', 'Hộp quà 6 hũ', 'Hộp', null, 1150, 70, 6, 296000, null, 39, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '6 Hộp/Thùng', 1776000, 274074, '8936150492315', 35.5, 35.5, 32.5, true],
            [16, 7, 'DT-YKD70', 'Hũ 70ml', 'Hũ', null, 150, 70, 1, 45000, null, 40, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '60 Hũ/Thùng', 2700000, 41667, '8936150492704', 29.5, 23.7, 24.2, true],
            [30, 13, 'TTRN', 'Hộp 15 cây', 'Hộp', null, 330, null, 15, 70000, null, 54, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '28 Hộp/Thùng', 1960000, 64815, null, null, null, null, true],
            [42, 17, 'BJVV', 'Hộp vị vải', 'Hộp', 'Vải', 1200, null, 1, 300000, null, 66, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '10 Hộp/Thùng', 3000000, 277778, null, null, null, null, true],
            [43, 17, 'BJVVQ', 'Hộp vị việt quất', 'Hộp', 'Việt quất', 1200, null, 1, 300000, null, 67, 5, true, '2026-12-09 01:50:45.276067+00', '2026-12-17 01:42:59.040193+00', '10 Hộp/Thùng', 3000000, 277778, null, null, null, null, true],
            [47, 21, 'test-pay', 'test', 'lần', null, 200, null, 1, 1000, null, 86, 5, true, '2026-12-17 13:58:29.582491+00', '2026-12-17 07:51:22+00', null, null, null, null, null, null, null, false],
        ];

        $columns = [
            'id', 'id_san_pham', 'ma_sku', 'ten_bien_the', 'don_vi_tinh', 'huong_vi',
            'khoi_luong_gram', 'the_tich_ml', 'so_luong_dong_goi', 'gia_ban_le',
            'gia_khuyen_mai', 'so_luong_ton', 'nguong_ton_thap', 'dang_hoat_dong',
            'ngay_tao', 'ngay_cap_nhat', 'quy_cach_dong_goi', 'gia_thung',
            'gia_ban_le_chua_vat', 'ma_vach', 'chieu_dai_thung_cm',
            'chieu_rong_thung_cm', 'chieu_cao_thung_cm', 'khoi_luong_uoc_tinh',
        ];

        $this->upsertRows('bien_the_san_pham', $this->mapRows($columns, $rows), ['id']);
    }

    private function seedHinhAnhSanPham(): void
    {
        $now = '2026-12-09 02:58:41.970395+00';

        $raw = [
            [1, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hũ lẻ/5.png', 'KhaNest - Yến chưng đường phèn 70ml', true, 1],
            [2, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hũ lẻ/DSC01686.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 2],
            [3, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hũ lẻ/DSC09593.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 3],
            [4, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hũ lẻ/DSC09594.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 4],
            [5, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hũ lẻ/DSC09595.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 5],
            [6, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Lốc/DSC01677.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 6],
            [7, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Lốc/DSC01679.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 7],
            [8, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hộp quà/DSC01672.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 8],
            [9, 1, '/image/AnhSanPham/Khanest - Tổ yến chưng đường phèn/Hộp quà/DSC01674.jpg', 'KhaNest - Yến chưng đường phèn 70ml', false, 9],
            [10, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Hũ lẻ/DSC01648.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', true, 1],
            [11, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Hũ lẻ/DSC09623.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 2],
            [12, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Hũ lẻ/DSC09624.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 3],
            [13, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Hũ lẻ/DSC09625.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 4],
            [14, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Hũ lẻ/DSC09626.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 5],
            [15, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Lốc/DSC09627.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 6],
            [16, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Lốc/DSC09629.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 7],
            [17, 2, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Taurin Lysine/Lốc/DSC09631.jpg', 'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine', false, 8],
            [18, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Hũ lẻ/DSC01655.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', true, 1],
            [19, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Hũ lẻ/DSC09633.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 2],
            [20, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Hũ lẻ/DSC09634.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 3],
            [21, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Hũ lẻ/DSC09635.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 4],
            [22, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Hũ lẻ/DSC09636.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 5],
            [23, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Hũ lẻ/DSC09637.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 6],
            [24, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Lốc/DSC09638.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 7],
            [25, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Lốc/DSC09640.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 8],
            [26, 3, '/image/AnhSanPham/TPBS Khanest -  Tổ yến chưng dành cho trẻ em Canxi/Lốc/DSC09642.jpg', 'KhaNest - Yến chưng dành cho trẻ em Canxi', false, 9],
            [27, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08847.jpg', 'DTNest - Yến chưng đường phèn 70ml', true, 1],
            [28, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08840.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 2],
            [29, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08841.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 3],
            [30, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08844.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 4],
            [31, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hũ lẻ/DSC08857.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 5],
            [32, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Khay/DSC01657.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 6],
            [33, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Khay/DSC01658.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 7],
            [34, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Khay/DSC01660.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 8],
            [35, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Lốc/DSC08827.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 9],
            [36, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Lốc/DSC08828.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 10],
            [37, 4, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Lốc/DSC08829.jpg', 'DTNest - Yến chưng đường phèn 70ml', false, 11],
            [38, 5, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08831.jpg', 'DTNest - Hộp quà yến chưng đường phèn', true, 1],
            [39, 5, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08837.jpg', 'DTNest - Hộp quà yến chưng đường phèn', false, 2],
            [40, 5, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08838.jpg', 'DTNest - Hộp quà yến chưng đường phèn', false, 3],
            [41, 5, '/image/AnhSanPham/DTNEST Tổ yến chưng đường phèn/Hộp quà/DSC08839.jpg', 'DTNest - Hộp quà yến chưng đường phèn', false, 4],
            [42, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Hũ lẻ/DSC01616.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', true, 1],
            [43, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Hũ lẻ/DSC01621.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 2],
            [44, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Hũ lẻ/DSC01624.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 3],
            [45, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Hũ lẻ/DSC01626.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 4],
            [46, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Hũ lẻ/DSC09589.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 5],
            [47, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Khay/DSC01632.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 6],
            [48, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Khay/DSC01633.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 7],
            [49, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Khay/DSC01634.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 8],
            [50, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Lốc/DSC01629.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 9],
            [51, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Lốc/DSC01630.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 10],
            [52, 6, '/image/AnhSanPham/TPBS DTNEST Tổ yến chưng dành cho trẻ em/Lốc/DSC09621.jpg', 'DTNest - Yến chưng dành cho trẻ em 70ml', false, 11],
            [53, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hũ lẻ/DSC07803.jpg', 'DTNest - Yến chưng không đường 70ml', true, 1],
            [54, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hũ lẻ/DSC07804.jpg', 'DTNest - Yến chưng không đường 70ml', false, 2],
            [55, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hũ lẻ/DSC07805.jpg', 'DTNest - Yến chưng không đường 70ml', false, 3],
            [56, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hũ lẻ/DSC07806.jpg', 'DTNest - Yến chưng không đường 70ml', false, 4],
            [57, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hũ lẻ/DSC07807.jpg', 'DTNest - Yến chưng không đường 70ml', false, 5],
            [58, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hộp quà/DSC07809.jpg', 'DTNest - Yến chưng không đường 70ml', false, 6],
            [59, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hộp quà/DSC07812.jpg', 'DTNest - Yến chưng không đường 70ml', false, 7],
            [60, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hộp quà/DSC07813.jpg', 'DTNest - Yến chưng không đường 70ml', false, 8],
            [61, 7, '/image/AnhSanPham/DTNEST Tổ yến chưng không đường/Hộp quà/DSC07815.jpg', 'DTNest - Yến chưng không đường 70ml', false, 9],
            [62, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hũ lẻ/DSC07798.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', true, 1],
            [63, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hũ lẻ/DSC07799.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 2],
            [64, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hũ lẻ/DSC07800.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 3],
            [65, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hũ lẻ/DSC07801.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 4],
            [66, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hũ lẻ/DSC07802.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 5],
            [67, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Lốc/DSC08858.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 6],
            [68, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Lốc/DSC08859.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 7],
            [69, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Lốc/DSC08860.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 8],
            [70, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hộp quà/DSC07793.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 9],
            [71, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hộp quà/DSC07794.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 10],
            [72, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hộp quà/DSC07795.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 11],
            [73, 8, '/image/AnhSanPham/DTNEST Tổ yến chưng tứ vị/Hộp quà/DSC07796.jpg', 'DTNest - Yến chưng đường phèn tứ vị 70ml', false, 12],
            [74, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hũ lẻ/DSC08040.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', true, 1],
            [75, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hũ lẻ/DSC08041.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 2],
            [76, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hũ lẻ/DSC08042.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 3],
            [77, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hũ lẻ/DSC08043.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 4],
            [78, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hũ lẻ/DSC08044.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 5],
            [79, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Lốc/DSC08861.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 6],
            [80, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Lốc/DSC08862.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 7],
            [81, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Lốc/DSC08863.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 8],
            [82, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hộp quà/DSC08034.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 9],
            [83, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hộp quà/DSC08035.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 10],
            [84, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hộp quà/DSC08036.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 11],
            [85, 9, '/image/AnhSanPham/DTNEST Tổ yến chưng đông trùng hạ thảo/Hộp quà/DSC08037.jpg', 'DTNest - Yến chưng đông trùng hạ thảo 70ml', false, 12],
            [86, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Hũ lẻ/DSC08848.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', true, 1],
            [87, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Hũ lẻ/DSC08849.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 2],
            [88, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Hũ lẻ/DSC08850.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 3],
            [89, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Hũ lẻ/DSC08851.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 4],
            [90, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Hũ lẻ/DSC08854.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 5],
            [91, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Khay/DSC08864.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 6],
            [92, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Khay/DSC08866.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 7],
            [93, 10, '/image/AnhSanPham/TPBS DTNEST Yến sữa dành cho trẻ em/Khay/DSC08869.jpg', 'DTNest - TPBS Sữa yến dành cho trẻ em 70ml', false, 8],
            [94, 11, '/image/AnhSanPham/DTNEST Yến thố 800g/DSC00043.jpg', 'DTNest - Yến tươi', true, 1],
            [95, 11, '/image/AnhSanPham/DTNEST Yến thố 800g/DSC00044.jpg', 'DTNest - Yến tươi', false, 2],
            [96, 11, '/image/AnhSanPham/DTNEST Yến thố 800g/DSC00045.jpg', 'DTNest - Yến tươi', false, 3],
            [97, 11, '/image/AnhSanPham/DTNEST Yến thố 800g/ytt4.jpg', 'DTNest - Yến tươi', false, 4],
            [98, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08820.jpg', 'Okinawa - Rong nho tách nước', true, 1],
            [99, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08821.jpg', 'Okinawa - Rong nho tách nước', false, 2],
            [100, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08822.jpg', 'Okinawa - Rong nho tách nước', false, 3],
            [101, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08823.jpg', 'Okinawa - Rong nho tách nước', false, 4],
            [102, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08824.jpg', 'Okinawa - Rong nho tách nước', false, 5],
            [103, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08825.jpg', 'Okinawa - Rong nho tách nước', false, 6],
            [104, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC08812.jpg', 'Okinawa - Rong nho tách nước', false, 7],
            [105, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC09611.jpg', 'Okinawa - Rong nho tách nước', false, 8],
            [106, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC09612.jpg', 'Okinawa - Rong nho tách nước', false, 9],
            [107, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC09614.jpg', 'Okinawa - Rong nho tách nước', false, 10],
            [108, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00902.jpg', 'Okinawa - Rong nho tách nước', false, 11],
            [109, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00903.jpg', 'Okinawa - Rong nho tách nước', false, 12],
            [110, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00904.jpg', 'Okinawa - Rong nho tách nước', false, 13],
            [111, 12, '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00905.jpg', 'Okinawa - Rong nho tách nước', false, 14],
            [112, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/DSC01975.jpg', 'Thạch thanh rong nho', true, 1],
            [113, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00894.jpg', 'Thạch thanh rong nho', false, 2],
            [114, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00896.jpg', 'Thạch thanh rong nho', false, 3],
            [115, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00897.jpg', 'Thạch thanh rong nho', false, 4],
            [116, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00899.jpg', 'Thạch thanh rong nho', false, 5],
            [117, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00900.jpg', 'Thạch thanh rong nho', false, 6],
            [118, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00901.jpg', 'Thạch thanh rong nho', false, 7],
            [119, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/DSC01706.jpg', 'Thạch thanh rong nho', false, 8],
            [120, 13, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/f57d3bea-0e55-4001-9871-76473fd07bc6.jfif', 'Thạch thanh rong nho', false, 9],
            [121, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07681.jpg', 'Chè yến', true, 1],
            [122, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07682.jpg', 'Chè yến', false, 2],
            [123, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07689.jpg', 'Chè yến', false, 3],
            [124, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07691.jpg', 'Chè yến', false, 4],
            [125, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07692.jpg', 'Chè yến', false, 5],
            [126, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07722.jpg', 'Chè yến', false, 6],
            [127, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến ngũ vị/DSC07727.jpg', 'Chè yến', false, 7],
            [128, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến rong nho/DSC07680.jpg', 'Chè yến', false, 8],
            [129, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến rong nho/DSC07686.jpg', 'Chè yến', false, 9],
            [130, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến rong nho/DSC07687.jpg', 'Chè yến', false, 10],
            [131, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến rong nho/DSC07688.jpg', 'Chè yến', false, 11],
            [132, 14, '/image/AnhSanPham/DTNEST - Chè tổ yến/DTNEST Chè tổ yến rong nho/DSC07728.jpg', 'Chè yến', false, 12],
            [133, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến cao cấp (4 chén)/DSC07702.jpg', 'Hộp chè yến cao cấp', true, 1],
            [134, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến cao cấp (4 chén)/DSC07713.jpg', 'Hộp chè yến cao cấp', false, 2],
            [135, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến cao cấp (4 chén)/DSC07717.jpg', 'Hộp chè yến cao cấp', false, 3],
            [136, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến cao cấp (4 chén)/DSC07720.jpg', 'Hộp chè yến cao cấp', false, 4],
            [137, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến (2 chén)/DSC07965.jpg', 'Hộp chè yến cao cấp', false, 5],
            [138, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến (2 chén)/DSC07971.jpg', 'Hộp chè yến cao cấp', false, 6],
            [139, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến (2 chén)/DSC07974.jpg', 'Hộp chè yến cao cấp', false, 7],
            [140, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến (2 chén)/DSC07979.jpg', 'Hộp chè yến cao cấp', false, 8],
            [141, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến (2 chén)/DSC07980.jpg', 'Hộp chè yến cao cấp', false, 9],
            [142, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến premium (4 chén)/z6993961503487_9376954104e711d33d21afc12f061e80.jpg', 'Hộp chè yến cao cấp', false, 10],
            [143, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến premium (4 chén)/z6993963776973_e2d8ff915cf51c855f76cab67e38a040.jpg', 'Hộp chè yến cao cấp', false, 11],
            [144, 15, '/image/AnhSanPham/DTNEST - Chè tổ yến/Hộp quà chè yến premium (4 chén)/z6993966973814_492f4ab00e9a41d28656f995b288de3f.jpg', 'Hộp chè yến cao cấp', false, 12],
            [145, 16, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC00069.jpg', 'Thạch mềm rong nho 4 vị', true, 1],
            [146, 16, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC00070.jpg', 'Thạch mềm rong nho 4 vị', false, 2],
            [147, 16, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC01985.jpg', 'Thạch mềm rong nho 4 vị', false, 3],
            [148, 16, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC01990.jpg', 'Thạch mềm rong nho 4 vị', false, 4],
            [149, 16, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC01995.jpg', 'Thạch mềm rong nho 4 vị', false, 5],
        ];

        $rows = array_map(fn ($r) => [
            'id' => $r[0],
            'id_san_pham' => $r[1],
            'url_hinh_anh' => $r[2],
            'van_ban_thay_the' => $r[3],
            'la_anh_chinh' => $r[4],
            'thu_tu' => $r[5],
            'ngay_tao' => $now,
        ], $raw);

        $this->upsertRows('hinh_anh_san_pham', $rows, ['id']);
    }

    private function seedKhuyenMai(): void
    {
        $rows = [
            [
                'id' => 1,
                'ma' => 'QUATANG40',
                'ten' => 'Quà cuối năm',
                'mo_ta' => 'Giảm 40.000đ cho đơn từ 500.000đ, chưa tính phí giao hàng.',
                'loai_giam_gia' => 'FIXED_AMOUNT',
                'gia_tri_giam' => 40000,
                'gia_tri_don_toi_thieu' => 500000,
                'muc_giam_toi_da' => null,
                'gioi_han_su_dung' => 150,
                'so_lan_da_dung' => 5,
                'ngay_bat_dau' => '2026-12-11 00:00:00+07',
                'ngay_ket_thuc' => '2026-12-31 23:59:00+07',
                'dang_hoat_dong' => true,
                'ngay_tao' => '2026-12-10 17:54:00+07',
                'ngay_cap_nhat' => '2026-12-20 18:46:00+07',
                'pham_vi_ap_dung' => 'ORDER',
            ],
            [
                'id' => 2,
                'ma' => 'THANG12',
                'ten' => 'Ưu đãi giữa tháng 12',
                'mo_ta' => 'Giảm 20.000đ cho đơn từ 250.000đ, chưa tính phí giao hàng.',
                'loai_giam_gia' => 'FIXED_AMOUNT',
                'gia_tri_giam' => 20000,
                'gia_tri_don_toi_thieu' => 250000,
                'muc_giam_toi_da' => null,
                'gioi_han_su_dung' => 80,
                'so_lan_da_dung' => 3,
                'ngay_bat_dau' => '2026-12-15 00:00:00+07',
                'ngay_ket_thuc' => '2026-12-18 23:59:00+07',
                'dang_hoat_dong' => false,
                'ngay_tao' => '2026-12-10 17:54:00+07',
                'ngay_cap_nhat' => '2026-12-17 19:37:00+07',
                'pham_vi_ap_dung' => 'ORDER',
            ],
        ];

        $this->upsertRows('khuyen_mai', $rows, ['id']);
    }

    private function seedLoHang(): void
    {
        $rows = [
            [1, 1, 'NK261211-001', null, '2027-03-10', 27, 24, null, '2026-12-11 07:03:00+07', '2026-12-11 07:03:00+07', '2026-12-15 17:37:00+07'],
            [2, 2, 'NK261211-002', null, '2027-03-10', 27, 24, null, '2026-12-11 07:04:00+07', '2026-12-11 07:04:00+07', '2026-12-16 10:28:00+07'],
            [3, 3, 'NK261211-003', null, '2027-03-10', 28, 26, null, '2026-12-11 07:05:00+07', '2026-12-11 07:05:00+07', '2026-12-14 12:39:00+07'],
            [4, 4, 'NK261211-004', null, '2027-03-10', 26, 26, null, '2026-12-11 07:06:00+07', '2026-12-11 07:06:00+07', '2026-12-11 07:06:00+07'],
            [5, 5, 'NK261211-005', null, '2027-03-10', 26, 25, null, '2026-12-11 07:07:00+07', '2026-12-11 07:07:00+07', '2026-12-12 08:43:00+07'],
            [6, 6, 'NK261211-006', null, '2027-03-10', 32, 30, null, '2026-12-11 07:08:00+07', '2026-12-11 07:08:00+07', '2026-12-12 08:43:00+07'],
            [7, 7, 'NK261211-007', null, '2027-03-10', 32, 31, null, '2026-12-11 07:09:00+07', '2026-12-11 07:09:00+07', '2026-12-16 10:28:00+07'],
            [8, 8, 'NK261211-008', null, '2027-03-10', 28, 26, null, '2026-12-11 07:28:00+07', '2026-12-11 07:28:00+07', '2026-12-11 14:27:00+07'],
            [9, 9, 'NK261211-009', null, '2027-03-10', 34, 33, null, '2026-12-11 07:29:00+07', '2026-12-11 07:29:00+07', '2026-12-15 17:37:00+07'],
            [10, 10, 'NK261211-010', null, '2027-03-10', 35, 34, null, '2026-12-11 07:30:00+07', '2026-12-11 07:30:00+07', '2026-12-21 10:19:00+07'],
            [11, 11, 'NK261211-011', null, '2027-03-10', 32, 29, null, '2026-12-11 07:31:00+07', '2026-12-11 07:31:00+07', '2026-12-20 18:46:00+07'],
            [12, 12, 'NK261211-012', null, '2027-03-10', 36, 36, null, '2026-12-11 07:32:00+07', '2026-12-11 07:32:00+07', '2026-12-11 07:32:00+07'],
            [13, 13, 'NK261211-013', null, '2027-03-10', 37, 37, null, '2026-12-11 07:33:00+07', '2026-12-11 07:33:00+07', '2026-12-11 07:33:00+07'],
            [14, 14, 'NK261211-014', null, '2027-03-10', 39, 38, null, '2026-12-11 07:34:00+07', '2026-12-11 07:34:00+07', '2026-12-17 19:37:00+07'],
            [15, 15, 'NK261211-015', null, '2027-03-10', 39, 39, null, '2026-12-11 07:35:00+07', '2026-12-11 07:35:00+07', '2026-12-11 07:35:00+07'],
            [16, 16, 'NK261211-016', null, '2027-03-10', 45, 40, null, '2026-12-11 07:54:00+07', '2026-12-11 07:54:00+07', '2026-12-21 10:19:00+07'],
            [17, 17, 'NK261211-017', null, '2027-03-10', 44, 41, null, '2026-12-11 07:55:00+07', '2026-12-11 07:55:00+07', '2026-12-19 16:04:00+07'],
            [18, 18, 'NK261211-018', null, '2027-03-10', 42, 42, null, '2026-12-11 07:56:00+07', '2026-12-11 07:56:00+07', '2026-12-11 07:56:00+07'],
            [19, 19, 'NK261211-019', null, '2027-03-10', 44, 43, null, '2026-12-11 07:57:00+07', '2026-12-11 07:57:00+07', '2026-12-14 08:10:00+07'],
            [20, 20, 'NK261211-020', null, '2027-03-10', 44, 44, null, '2026-12-11 07:58:00+07', '2026-12-11 07:58:00+07', '2026-12-11 07:58:00+07'],
            [21, 21, 'NK261211-021', null, '2027-03-10', 47, 45, null, '2026-12-11 07:59:00+07', '2026-12-11 07:59:00+07', '2026-12-14 08:10:00+07'],
            [22, 22, 'NK261211-022', null, '2027-03-10', 46, 46, null, '2026-12-11 08:00:00+07', '2026-12-11 08:00:00+07', '2026-12-11 08:00:00+07'],
            [23, 23, 'NK261211-023', null, '2027-03-10', 48, 47, null, '2026-12-11 08:01:00+07', '2026-12-11 08:01:00+07', '2026-12-19 16:04:00+07'],
            [24, 24, 'NK261211-024', null, '2027-03-10', 48, 48, null, '2026-12-11 08:20:00+07', '2026-12-11 08:20:00+07', '2026-12-11 08:20:00+07'],
            [25, 25, 'NK261211-025', null, '2027-03-10', 50, 49, null, '2026-12-11 08:21:00+07', '2026-12-11 08:21:00+07', '2026-12-13 15:52:00+07'],
            [26, 26, 'NK261211-026', null, '2027-03-10', 49, 49, null, '2026-12-11 08:22:00+07', '2026-12-11 08:22:00+07', '2026-12-11 08:22:00+07'],
            [27, 27, 'NK261211-027', null, '2027-03-10', 52, 51, null, '2026-12-11 08:23:00+07', '2026-12-11 08:23:00+07', '2026-12-13 09:26:00+07'],
            [28, 28, 'NK261211-028', null, '2027-03-10', 55, 52, null, '2026-12-11 08:24:00+07', '2026-12-11 08:24:00+07', '2026-12-21 08:12:00+07'],
            [29, 29, 'NK261211-029', null, '2027-03-10', 56, 53, null, '2026-12-11 08:25:00+07', '2026-12-11 08:25:00+07', '2026-12-15 09:45:00+07'],
            [30, 30, 'NK261211-030', null, '2027-03-10', 57, 54, null, '2026-12-11 08:26:00+07', '2026-12-11 08:26:00+07', '2026-12-12 16:47:00+07'],
            [31, 31, 'NK261211-031', null, '2027-03-10', 56, 55, null, '2026-12-11 08:27:00+07', '2026-12-11 08:27:00+07', '2026-12-21 08:12:00+07'],
            [32, 32, 'NK261211-032', null, '2027-03-10', 56, 56, null, '2026-12-11 08:46:00+07', '2026-12-11 08:46:00+07', '2026-12-11 08:46:00+07'],
            [33, 33, 'NK261211-033', null, '2027-03-10', 57, 56, null, '2026-12-11 08:47:00+07', '2026-12-11 08:47:00+07', '2026-12-13 11:05:00+07'],
            [34, 34, 'NK261211-034', null, '2027-03-10', 58, 57, null, '2026-12-11 08:48:00+07', '2026-12-11 08:48:00+07', '2026-12-13 11:05:00+07'],
            [35, 35, 'NK261211-035', null, '2027-03-10', 59, 59, null, '2026-12-11 08:49:00+07', '2026-12-11 08:49:00+07', '2026-12-18 13:28:00+07'],
            [36, 36, 'NK261211-036', null, '2027-03-10', 61, 60, null, '2026-12-11 08:50:00+07', '2026-12-11 08:50:00+07', '2026-12-18 08:55:00+07'],
            [37, 37, 'NK261211-037', null, '2027-03-10', 61, 61, null, '2026-12-11 08:51:00+07', '2026-12-11 08:51:00+07', '2026-12-12 12:54:00+07'],
            [38, 38, 'NK261211-038', null, '2027-03-10', 63, 62, null, '2026-12-11 08:52:00+07', '2026-12-11 08:52:00+07', '2026-12-13 09:26:00+07'],
            [39, 39, 'NK261211-039', null, '2027-03-10', 64, 63, null, '2026-12-11 08:53:00+07', '2026-12-11 08:53:00+07', '2026-12-14 20:16:00+07'],
            [40, 40, 'NK261211-040', null, '2027-03-10', 64, 64, null, '2026-12-11 09:12:00+07', '2026-12-11 09:12:00+07', '2026-12-11 09:12:00+07'],
            [41, 41, 'NK261211-041', null, '2027-03-10', 66, 65, null, '2026-12-11 09:13:00+07', '2026-12-11 09:13:00+07', '2026-12-14 20:16:00+07'],
            [42, 42, 'NK261211-042', null, '2027-03-10', 66, 66, null, '2026-12-11 09:14:00+07', '2026-12-11 09:14:00+07', '2026-12-11 09:14:00+07'],
            [43, 43, 'NK261211-043', null, '2027-03-10', 67, 67, null, '2026-12-11 09:15:00+07', '2026-12-11 09:15:00+07', '2026-12-11 09:15:00+07'],
            [47, 47, 'NK261217-047', null, '2026-12-24', 86, 86, '500', '2026-12-17 21:05:00+07', '2026-12-17 21:05:00+07', '2026-12-17 21:05:00+07'],
        ];

        $columns = [
            'id', 'id_bien_the', 'ma_lo', 'ngay_san_xuat', 'han_su_dung',
            'so_luong_ban_dau', 'so_luong_con_lai', 'gia_von',
            'ngay_nhap', 'ngay_tao', 'ngay_cap_nhat',
        ];

        $this->upsertRows('lo_hang', $this->mapRows($columns, $rows), ['id']);
    }

    private function mapRows(array $columns, array $rows): array
    {
        return array_map(
            fn (array $row) => array_combine($columns, $row),
            $rows
        );
    }

    private function upsertRows(string $table, array $rows, array $uniqueBy): void
    {
        if ($rows === []) {
            return;
        }

        $updateColumns = array_values(array_diff(array_keys($rows[0]), $uniqueBy));

        // Cột id là GENERATED ALWAYS nên phải mở tạm để ghi id cố định.
        $isPgsql = DB::getDriverName() === 'pgsql';
        if ($isPgsql) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN id SET GENERATED BY DEFAULT");
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->upsert($chunk, $uniqueBy, $updateColumns);
        }

        if ($isPgsql) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN id SET GENERATED ALWAYS");
        }
    }

    private function syncSequences(array $tableToSequence): void
    {
        foreach ($tableToSequence as $table => $sequence) {
            DB::statement(
                "SELECT setval(?::regclass, COALESCE((SELECT MAX(id) FROM public.{$table}), 1), true)",
                [$sequence]
            );
        }
    }
}