-- Chạy thủ công trên PostgreSQL sau khi xem nội dung bên dưới.
-- Thay mô tả dài theo đường dẫn sản phẩm. Mô tả ngắn hiện có được giữ lại.
-- Hai cột mới dùng nội dung tham khảo từ danh mục. Đối chiếu nhãn trước khi công bố
-- thông tin đầy đủ về thành phần, khẩu phần và cách bảo quản.

BEGIN;

ALTER TABLE public.san_pham
    ADD COLUMN IF NOT EXISTS thanh_phan text,
    ADD COLUMN IF NOT EXISTS huong_dan_su_dung text;

WITH noi_dung (duong_dan, mo_ta, thanh_phan, huong_dan_su_dung) AS (
    VALUES
    (
        'khanest-yen-chung-duong-phen',
        'KhaNest yến chưng đường phèn là dòng yến chưng vị ngọt, đóng hũ 70 ml. Hũ lẻ phù hợp khi muốn dùng thử hoặc mua từng phần. Lốc 6 hũ thuận tiện khi mua dùng chung trong gia đình, còn hộp quà 6 hũ là lựa chọn để biếu tặng. Cả ba quy cách đều thuộc cùng dòng yến chưng đường phèn, khác nhau ở cách đóng gói và số hũ.',
        'Thành phần được nêu trong tên sản phẩm gồm tổ yến và đường phèn. Xem nhãn để biết thành phần đầy đủ và hàm lượng.',
        'Kiểm tra niêm phong và hạn dùng trước khi mở hũ. Xem hướng dẫn dùng và bảo quản trên nhãn của quy cách đã chọn.'
    ),
    (
        'khanest-yen-tre-em-taurine-lysine',
        'Yến chưng Taurine + Lysine thuộc dòng KhaNest dành cho trẻ em. Tên phiên bản trên nhãn giúp phân biệt với dòng KhaNest Canxi khi đặt hàng. Sản phẩm có hũ bán lẻ để mua từng phần và lốc 6 hũ để mua nhiều phần cùng lúc. Khi chọn cho trẻ, kiểm tra độ tuổi sử dụng, khẩu phần và thành phần trên nhãn của đúng phiên bản.',
        'Tổ yến, taurine và lysine là các thành phần được nêu trong tên sản phẩm. Xem nhãn để biết danh sách đầy đủ và hàm lượng.',
        'Đọc hướng dẫn trên nhãn về độ tuổi, khẩu phần và bảo quản. Người lớn kiểm tra nhãn và tình trạng hũ trước khi cho trẻ dùng.'
    ),
    (
        'khanest-yen-tre-em-canxi',
        'Yến chưng KhaNest phiên bản Canxi là một lựa chọn trong dòng sản phẩm dành cho trẻ em. Chữ Canxi trên bao bì dùng để nhận biết phiên bản này khi chọn giữa các dòng KhaNest. Danh mục có hũ bán lẻ và lốc 6 hũ. Hũ lẻ tiện khi muốn xem bao bì và dùng thử, còn lốc phù hợp khi đã chọn được phiên bản cần mua.',
        'Tổ yến và canxi là các thành phần được nêu trong tên sản phẩm. Dạng canxi, hàm lượng và danh sách đầy đủ xem trên nhãn.',
        'Kiểm tra độ tuổi sử dụng, khẩu phần và những lưu ý trên nhãn. Người lớn mở hũ và chuẩn bị phần dùng theo hướng dẫn trên bao bì.'
    ),
    (
        'dtnest-yen-chung-duong-phen',
        'DTNest yến chưng đường phèn được đóng hũ 70 ml và bán theo ba quy cách. Hũ lẻ là lựa chọn khi chỉ muốn lấy từng phần. Lốc 6 hũ và khay màng co 6 hũ có cùng số hũ nhưng kiểu đóng gói khác nhau. Khi đặt mua để chia phần hoặc dùng chung, có thể xem ảnh của biến thể để chọn kiểu đóng gói phù hợp.',
        'Thành phần được nêu trong tên sản phẩm gồm tổ yến và đường phèn. Xem nhãn hũ để biết công thức đầy đủ.',
        'Kiểm tra hạn dùng và nắp hũ trước khi mở. Dùng và bảo quản theo nhãn trên hũ, kể cả khi mua theo lốc hoặc khay.'
    ),
    (
        'dtnest-hop-qua-yen-duong-phen',
        'Đây là quy cách hộp quà của dòng yến chưng đường phèn DTNest. Mỗi hộp gồm 6 hũ để có thể gửi biếu theo nguyên hộp hoặc mở ra chia thành từng phần. Kiểu hộp quà phân biệt sản phẩm này với hũ lẻ, lốc và khay màng co trong cùng dòng. Người mua có thể xem ảnh quy cách để nhận biết hộp khi chọn quà.',
        'Tổ yến và đường phèn là các thành phần được nêu cho dòng yến chưng này. Xem nhãn trên từng hũ để biết thành phần đầy đủ.',
        'Mở hộp và kiểm tra niêm phong, hạn dùng của từng hũ. Làm theo hướng dẫn trên nhãn hũ khi dùng hoặc bảo quản các hũ còn lại.'
    ),
    (
        'dtnest-yen-tre-em',
        'DTNest yến chưng dòng trẻ em được bán theo hũ 70 ml. Ngoài hũ lẻ còn có lốc 6 hũ, khay màng co 6 hũ và hộp quà 6 hũ. Các quy cách nhiều hũ khác nhau ở kiểu bao bì, vì vậy nên chọn đúng biến thể khi muốn mua để dùng trong gia đình hoặc biếu tặng. Thông tin dành cho trẻ nằm trên nhãn của từng hũ.',
        'Tổ yến được nêu trong tên sản phẩm. Xem nhãn để biết đầy đủ các thành phần, hàm lượng và lưu ý dị ứng nếu có.',
        'Người lớn xem độ tuổi khuyến nghị, khẩu phần và hướng dẫn bảo quản trên nhãn trước khi cho trẻ dùng.'
    ),
    (
        'dtnest-yen-khong-duong',
        'DTNest yến chưng không đường là phiên bản được ghi riêng trong danh mục DTNest. Sản phẩm có hũ lẻ 70 ml để chọn từng phần và hộp quà 6 hũ để biếu hoặc dùng chung. Khi đặt hàng, đối chiếu tên biến thể và nhãn trên bao bì để chọn đúng phiên bản. Bảng thành phần và thông tin dinh dưỡng trên nhãn cung cấp chi tiết về công thức.',
        'Tổ yến được nêu trong tên sản phẩm, phiên bản ghi là không đường. Xem nhãn để biết thành phần và thông tin dinh dưỡng đầy đủ.',
        'Kiểm tra niêm phong và hạn dùng của hũ. Làm theo hướng dẫn dùng và bảo quản trên nhãn sản phẩm.'
    ),
    (
        'dtnest-yen-tu-vi',
        'Yến chưng đường phèn tứ vị là một phiên bản của dòng yến chưng DTNest, đóng hũ 70 ml. Người mua có thể chọn hũ lẻ, lốc 6 hũ hoặc hộp quà 6 hũ. Hũ lẻ phù hợp khi muốn thử phiên bản tứ vị trước, còn các quy cách 6 hũ tiện khi mua để chia phần. Đối chiếu chữ tứ vị trên bao bì khi chọn giữa các dòng yến chưng của DTNest.',
        'Tên sản phẩm nêu tổ yến và đường phèn, với tên phiên bản là tứ vị. Xem nhãn để biết đầy đủ nguyên liệu của phiên bản.',
        'Đọc hướng dẫn trên hũ, kiểm tra hạn dùng và niêm phong trước khi mở. Bảo quản theo thông tin ghi trên bao bì.'
    ),
    (
        'dtnest-yen-dong-trung-ha-thao',
        'DTNest yến chưng đông trùng hạ thảo thuộc dòng yến chưng đóng hũ 70 ml. Bao bì của phiên bản này mang tên đông trùng hạ thảo để phân biệt với dòng đường phèn, tứ vị và không đường. Có thể chọn hũ lẻ để mua từng phần, lốc 6 hũ để dùng chung hoặc hộp quà 6 hũ khi cần một quy cách biếu tặng.',
        'Tổ yến và đông trùng hạ thảo là các thành phần được nêu trong tên sản phẩm. Xem nhãn để biết hàm lượng và công thức đầy đủ.',
        'Kiểm tra hạn dùng và đọc hướng dẫn trên nhãn hũ. Dùng và bảo quản theo thông tin của nhà sản xuất trên bao bì.'
    ),
    (
        'dtnest-sua-yen-tre-em',
        'Sữa yến DTNest dành cho trẻ em được giới thiệu trong danh mục là thực phẩm bổ sung và đóng hũ 70 ml. Quầy hàng có hũ lẻ và khay màng co 4 hũ, giúp người mua chọn số lượng theo nhu cầu. Khi chọn sản phẩm cho trẻ, hãy xem bảng thành phần, thông tin dị ứng và hướng dẫn sử dụng trên nhãn của đúng quy cách.',
        'Tên sản phẩm ghi sữa yến. Xem nhãn để xác định nguyên liệu cụ thể, hàm lượng và thông tin dị ứng.',
        'Kiểm tra độ tuổi sử dụng, khẩu phần và lưu ý dị ứng trên nhãn. Người lớn kiểm tra hạn dùng, mở hũ và làm theo hướng dẫn sử dụng trên bao bì.'
    ),
    (
        'dtnest-yen-tuoi',
        'DTNest yến tươi được bán theo thố 800 g. Đây là quy cách tính theo khối lượng, phù hợp khi cần chọn lượng nguyên liệu để chuẩn bị nhiều phần. Khi đặt hàng, đối chiếu tên yến tươi và quy cách thố 800 g. Xem nhãn để xác định cách chế biến và điều kiện bảo quản của sản phẩm trước khi lên kế hoạch sử dụng.',
        'Yến tươi được nêu trong tên sản phẩm. Xem nhãn thố để biết thành phần đầy đủ.',
        'Đọc nhãn thố để xác định các bước chuẩn bị hoặc chế biến trước khi dùng. Tuân theo nhiệt độ, thời gian bảo quản và hạn dùng ghi trên bao bì.'
    ),
    (
        'okinawa-rong-nho-tach-nuoc',
        'Rong nho tách nước Okinawa có ba quy cách để chọn theo lượng cần chuẩn bị. Hộp 100 g gồm 5 gói và hộp 240 g gồm 12 gói, thuận tiện khi muốn mở từng phần. Túi zip 100 g là lựa chọn đóng túi. Sau khi chuẩn bị đúng hướng dẫn của quy cách đã chọn, rong nho có thể dùng kèm salad, món cuốn hoặc các món ăn khác.',
        'Rong nho là nguyên liệu được nêu trong tên sản phẩm. Xem nhãn của hộp hoặc túi để biết đầy đủ thành phần và thông tin gói đi kèm, nếu có.',
        'Chuẩn bị rong nho theo các bước và thời gian ghi trên bao bì trước khi dùng. Với hộp chia gói, chỉ mở số gói cần dùng và bảo quản phần còn lại theo nhãn.'
    ),
    (
        'thach-thanh-rong-nho',
        'Thạch rong nho dạng thanh được bán theo hộp 15 cây hoặc theo khối lượng 500 g và 1.000 g. Hộp tính theo cây tiện khi muốn chia số phần trước khi mua. Hai quy cách theo khối lượng phù hợp khi chọn lượng thạch để dùng chung. Kiểm tra tên biến thể khi đặt hàng để phân biệt hộp 15 cây với các lựa chọn theo gam.',
        'Rong nho được nêu trong tên sản phẩm. Xem nhãn của quy cách đã chọn để biết thành phần và hương vị cụ thể.',
        'Kiểm tra hạn dùng, mở phần cần dùng và sử dụng theo nhãn. Với trẻ nhỏ, làm theo cảnh báo và hướng dẫn độ tuổi ghi trên bao bì.'
    ),
    (
        'che-yen-chen',
        'Chè yến được bán theo từng chén với hai lựa chọn là ngũ vị và rong nho. Mua chén lẻ phù hợp khi muốn thử riêng từng vị hoặc phối số lượng khác nhau cho mỗi người. Tên phiên bản được ghi trong lựa chọn quy cách, giúp phân biệt chén ngũ vị và chén rong nho khi đặt hàng. Thành phần của mỗi vị cần đối chiếu trên nhãn chén tương ứng.',
        'Tên dòng sản phẩm nêu tổ yến. Rong nho được nêu ở phiên bản chén rong nho. Xem nhãn từng chén để biết công thức của hai phiên bản.',
        'Kiểm tra nhãn, hạn dùng và niêm phong trước khi mở chén. Dùng và bảo quản theo hướng dẫn riêng của vị đã chọn.'
    ),
    (
        'hop-che-yen-cao-cap',
        'Hộp chè yến phối hai phiên bản rong nho và ngũ vị trong cùng một hộp. Hộp 2 chén có một chén mỗi loại. Hai quy cách Cao cấp và Premium đều gồm 4 chén, chia đều thành hai chén rong nho và hai chén ngũ vị. Có thể chọn theo số phần cần chia và xem ảnh của từng hộp để nhận biết kiểu đóng gói khi mua biếu.',
        'Hộp gồm chè yến phiên bản rong nho và ngũ vị. Xem nhãn của từng chén để biết đầy đủ thành phần của từng loại.',
        'Đối chiếu vị trên nhãn từng chén trước khi chia phần. Kiểm tra niêm phong và hạn dùng, sau đó làm theo hướng dẫn trên chén.'
    ),
    (
        'thach-mem-rong-nho-4-vi',
        'Thạch mềm rong nho được phối bốn vị trong một hộp. Quy cách này phù hợp khi muốn thử nhiều vị trong cùng lần mua hoặc chia cho nhiều người. Chữ 4 vị trên tên biến thể giúp nhận biết sản phẩm với thạch rong nho bán theo thanh hoặc theo khối lượng. Tên từng vị và thông tin thành phần xem trên nhãn của hộp.',
        'Rong nho được nêu trong tên sản phẩm. Xem nhãn hộp để biết các hương vị, thành phần từng vị và thông tin dị ứng nếu có.',
        'Kiểm tra hạn dùng và lấy phần cần dùng theo hướng dẫn trên nhãn. Tuân theo lưu ý độ tuổi và cảnh báo khi cho trẻ nhỏ dùng.'
    ),
    (
        'baby-joy-nuoc-trai-cay-yen-sao-rong-nho',
        'Baby Joy là dòng nước trái cây yến sào rong nho có năm lựa chọn bán theo hộp gồm dâu, dưa lưới, xoài, vải và việt quất. Mỗi lựa chọn trong danh mục tương ứng với một vị, thuận tiện khi muốn đặt nhiều hộp cùng vị hoặc phối nhiều vị giữa các hộp. Khi nhận hàng, đối chiếu tên vị trên nhãn với lựa chọn đã đặt.',
        'Tên sản phẩm nêu nước trái cây, yến sào và rong nho. Xem nhãn của đúng vị để biết nguyên liệu, hàm lượng và thành phần đầy đủ.',
        'Kiểm tra vị, hạn dùng và tình trạng bao bì trước khi mở. Dùng và bảo quản theo hướng dẫn trên hộp của vị đã chọn.'
    )
),
thay_doi AS (
    UPDATE public.san_pham AS p
    SET mo_ta = n.mo_ta,
        thanh_phan = CASE
            WHEN coalesce(p.thanh_phan, '') !~ '[^[:space:]]' THEN n.thanh_phan
            ELSE p.thanh_phan
        END,
        huong_dan_su_dung = CASE
            WHEN coalesce(p.huong_dan_su_dung, '') !~ '[^[:space:]]' THEN n.huong_dan_su_dung
            ELSE p.huong_dan_su_dung
        END,
        ngay_cap_nhat = CURRENT_TIMESTAMP
    FROM noi_dung AS n
    WHERE p.duong_dan = n.duong_dan
      AND (
          p.mo_ta IS DISTINCT FROM n.mo_ta
          OR coalesce(p.thanh_phan, '') !~ '[^[:space:]]'
          OR coalesce(p.huong_dan_su_dung, '') !~ '[^[:space:]]'
      )
    RETURNING p.duong_dan
)
SELECT
    (SELECT count(*) FROM noi_dung) AS so_san_pham_trong_file,
    (SELECT count(*) FROM noi_dung AS n JOIN public.san_pham AS p USING (duong_dan)) AS so_san_pham_khop,
    (SELECT count(*) FROM thay_doi) AS so_san_pham_da_cap_nhat;

COMMIT;
