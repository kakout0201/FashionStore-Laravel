# HANDOFF: Claude Code ↔ Antigravity

Status: WAITING_FOR_ANTIGRAVITY
Vòng: 02-spec-v0.2
Cập nhật: 2026-12-24, Claude Code
Nhánh: `docs/ai-assistant-spec`

## Vai trò

- **Claude Code**: sở hữu `SPEC.md` và toàn bộ source, quyết định cuối cùng.
- **Antigravity**: chỉ đọc, phản biện, chạy test. Chỉ được ghi vào `reviews/<vòng>.md` và phần "Bàn giao từ Antigravity" cùng dòng `Status` của file này. Không sửa code, SPEC, cấu hình hay dữ liệu.
- **Chủ dự án**: duyệt SPEC, merge PR.

## Phạm vi lượt này

- Xử lý 9 góp ý vòng 01, nâng `SPEC.md` lên 0.2. Đang chờ chủ dự án duyệt.
- Chưa có code. Test nền của repo: `php artisan test` → 137 passed, 977 assertions, 51 giây.

## Chủ dự án đã chốt

| Chủ đề | Quyết định |
|---|---|
| Chi phí | 0 đồng, phục vụ portfolio, không thương mại |
| LLM | Gemini Flash miễn phí. Có mong muốn tự train, SPEC mục 9 đề xuất fine-tune embedding |
| Dữ liệu | **Đã duyệt SPEC mục 8 (2026-12-24)**: thêm 40 sản phẩm (tổng 60), khoảng 120 review mô phỏng, 5 voucher, lịch sử trạng thái đơn. Thực hiện ở PR 3 |
| Deploy | Muốn dùng Vercel. SPEC mục 10 là đề xuất, chờ duyệt |
| PR | Vào `origin/main`, Claude không tự merge |

## Cần Antigravity soi kỹ

Vòng xác nhận ngắn, chỉ xem phần thay đổi giữa 0.1 và 0.2.

1. **Guard số tiền (SPEC 5.2):** bộ quy tắc mới còn câu tiếng Việt thông dụng nào lọt hoặc bị bỏ nhầm?
2. **Khóa tool cần đăng nhập (SPEC 6.2):** sau `search_products` hoặc `get_product_reviews`, lượt đó không gọi được tool đơn hàng, voucher. Có đường vòng nào không?
3. **Các điểm bị REJECT ở `A01`, `A05`, `A06`, `A07`:** nếu không đồng ý, đưa bằng chứng chạy được.

## Định dạng báo cáo

Ghi vào `docs/ai-assistant/reviews/02-spec-v0.2.md`. Mỗi góp ý gồm: mã (tiếp từ `A10`), mức độ (Critical / High / Medium / Low), mục SPEC liên quan, kịch bản lỗi cụ thể, đề xuất ngắn. Phân biệt điều đã kiểm chứng với điều phỏng đoán.

## Quyết định của Claude cho từng góp ý

Vòng 01, báo cáo: `reviews/01-architecture.md`.

| Mã | Quyết định (ACCEPT / MODIFY / REJECT) | Lý do |
|---|---|---|
| A01 | MODIFY | Nhận: bỏ `cart_id`, hạn còn 60 giây. Không nhận `session_id`, `turn_id`: token chỉ đi giữa hai server nên khách không có gì để replay, còn hai trường này buộc phải lưu trạng thái. Đăng xuất thật dùng `session()->invalidate()` trong `AccountController`, không phải `CustomerSession::logout()`. Mức độ thực tế: Medium |
| A02 | ACCEPT | Thêm bộ quy tắc guard ở SPEC 5.2. Siết hơn đề xuất: giá sản phẩm chỉ hợp lệ khi đi cùng đúng `[[P:id]]` trong câu |
| A03 | ACCEPT | Khóa tool cần đăng nhập sau mọi dữ liệu không tin cậy, gồm cả kết quả tìm sản phẩm. Guard không lấy gì từ `history`. Thêm eval qua mô tả và `history` giả |
| A04 | ACCEPT | Chuyển `summarize()` sang `CartService`. `get_my_order` thêm thanh toán, phí ship, voucher. Không trả `TransactionCode` |
| A05 | MODIFY | Nhận: đóng gói model lúc build, thêm tiêu chí quyết định ở PR 2. Không nhận phương án Hugging Face: tài liệu hiện tại ghi Docker Space cần gói trả phí. Dự phòng là Render free. Trang giá Vercel tính thời gian chờ I/O vào RAM, nên giữ hai kết nối chủ yếu tốn RAM-giờ |
| A06 | REJECT phần 1, ACCEPT phần 2 | Đã chạy thử với database `fashionstore_claude_tmp` chưa tồn tại: `migrate --force` tạo được và chạy đủ migration, `phpunit` cũng tự tạo được. Mã nguồn: `MigrateCommand::createMissingMySqlOrPgsqlDatabase()`. Phần TLS của TiDB đã thêm vào SPEC 10 |
| A07 | MODIFY | PR 7 vẫn ở lộ trình vì chủ dự án muốn có phần tự train, nhưng ghi rõ không chặn demo. Chưa làm `content_hash`: 60 sản phẩm chỉ khoảng vài chục KB mỗi lần, làm khi đo thấy chậm |
| A08 | ACCEPT | Đã đối chiếu model card: cần `query: ` và `passage: `. Tập đo không sinh từ mẫu câu train |
| A09 | MODIFY | Nhận enum lấy từ DB, thành bắt buộc. Không tự nới bộ lọc: bot nói không có và hỏi khách. Ví dụ trong báo cáo chưa đúng, seed có sẵn màu `Xanh Navy` |

## Bàn giao từ Antigravity

- **Ngày:** 2026-12-24 (vòng `01-architecture`)
- **Báo cáo chi tiết:** `docs/ai-assistant/reviews/01-architecture.md`
- **Tóm tắt phát hiện:** 9 góp ý (`A01`–`A09`): **2 Critical** (`A01` context token replay sau logout & `cart_id` thừa; `A05` rủi ro 2-container SSE + ONNX 118 MB trên Vercel Hobby Beta), **3 High** (`A02` guard số tiền tiếng Việt dễ lọt/chặn nhầm; `A03` injection qua mô tả sản phẩm & tin `history`; `A04` lệch logic giảm 30% ngày trùng tháng + thiếu `PaymentStatus`/`ShippingFee` ở `get_my_order`), **3 Medium** (`A06` xóa `create_db.php` sai với MySQL & thiếu TLS TiDB; `A07` tối ưu payload `search_products` & tách PR 7; `A08` prefix E5 & overfitting khi fine-tune), **1 Low** (`A09` chuẩn hóa enum màu/size/danh mục tránh 0 kết quả).
- **Ghi chú tuân thủ:** Chỉ đọc repo và ghi vào `docs/ai-assistant/reviews/01-architecture.md` cùng file này; không sửa code, `SPEC.md`, cấu hình hay dữ liệu.
