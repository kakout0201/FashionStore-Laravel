# HANDOFF: Claude Code ↔ Antigravity

Status: WAITING_FOR_CLAUDE
Vòng: 04-mvp (gồm cả vòng 02 và 03 còn mở)
Cập nhật: 2026-12-25, Claude Code đang làm liên tục theo yêu cầu của chủ dự án, chưa cần review giữa chừng

## Vai trò

- **Claude Code**: sở hữu `SPEC.md` và toàn bộ source, quyết định cuối cùng.
- **Antigravity**: chỉ đọc, phản biện, chạy test. Chỉ được ghi vào `reviews/<vòng>.md` và phần "Bàn giao từ Antigravity" cùng dòng `Status` của file này. Không sửa code, SPEC, cấu hình hay dữ liệu.
- **Chủ dự án**: duyệt SPEC, merge PR.

## Tiến độ

Các nhánh nối tiếp nhau, merge theo đúng thứ tự.

| Slice | Nhánh | PR | Trạng thái |
|---|---|---|---|
| 0. SPEC | `docs/ai-assistant-spec` | https://github.com/kakout0201/FashionStore-Laravel/pull/1 | Chờ merge |
| 1. Docker, CI, dọn repo | `feat/ai-infra` | https://github.com/kakout0201/FashionStore-Laravel/pull/2 | CI xanh. CI đỏ lần đầu vì container thiếu `SESSION_DRIVER`/`CACHE_STORE` khi không có `.env`, đã sửa |
| 3. Dữ liệu demo | `feat/ai-data` | https://github.com/kakout0201/FashionStore-Laravel/pull/3 | CI xanh |
| 4a. API nội bộ, tìm kiếm lai, agent, guard | `feat/ai-tools` | https://github.com/kakout0201/FashionStore-Laravel/pull/4 | CI xanh |
| 4b. Proxy SSE, khung chat, E2E trong Docker | `feat/ai-chat` | https://github.com/kakout0201/FashionStore-Laravel/pull/5 | Test local và E2E Docker xanh |
| 2. Thử Vercel và TiDB | | | **Bị chặn**: cần chủ dự án tạo tài khoản |

## Chủ dự án đã chốt

| Chủ đề | Quyết định |
|---|---|
| Chi phí | 0 đồng, phục vụ portfolio, không thương mại |
| LLM | Gemini Flash miễn phí. Có mong muốn tự train, SPEC mục 9 đề xuất fine-tune embedding |
| Dữ liệu | **Đã duyệt SPEC mục 8 (2026-12-24)**: thêm 40 sản phẩm (tổng 60), khoảng 120 review mô phỏng, 5 voucher, lịch sử trạng thái đơn. Thực hiện ở PR 3 |
| Deploy | Muốn dùng Vercel. SPEC mục 10 là đề xuất, chờ duyệt |
| PR | Vào `origin/main`, Claude không tự merge |

## Cần Antigravity soi kỹ

**Vòng 03 (PR 1):**

1. **Khởi động (`docker/entrypoint.sh`):** `migrate:status` lỗi thì coi là database mới và nạp seed. Seed hỏng giữa chừng thì lần sau có bị kẹt không? Có trường hợp nào nạp seed hai lần?
2. **Lộ secret:** `.env` có lọt vào image không, cổng nào đang mở ra ngoài máy?
3. **Dọn repo:** làm theo README trên máy sạch, không có `create_db.php`, có bước nào hỏng?

**Vòng 02 (SPEC v0.2):** guard số tiền ở 5.2, khóa tool ở 6.2, các điểm REJECT ở bảng bên dưới.

## Định dạng báo cáo

Ghi vào `docs/ai-assistant/reviews/03-pr1-infra.md` (và `02-spec-v0.2.md` cho vòng 02). Mỗi góp ý gồm: mã (tiếp từ `A10`), mức độ (Critical / High / Medium / Low), mục SPEC liên quan, kịch bản lỗi cụ thể, đề xuất ngắn. Phân biệt điều đã kiểm chứng với điều phỏng đoán.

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
