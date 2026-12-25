# HANDOFF: Claude Code ↔ Antigravity

Status: WAITING_FOR_OWNER
Vòng: 05-verify (soát lại các điểm đã sửa của vòng 04)
Cập nhật: 2026-12-25, Claude Code đã xử lý A19–A21, không còn góp ý nào mở. Chờ chủ dự án merge PR 1–7 theo thứ tự và chạy eval live với Gemini thật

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
| 4b. Proxy SSE, khung chat, E2E trong Docker | `feat/ai-chat` | https://github.com/kakout0201/FashionStore-Laravel/pull/5 | CI xanh |
| 5. Eval 30 case, eval live chạy tay, README | `feat/ai-eval` | https://github.com/kakout0201/FashionStore-Laravel/pull/6 | CI xanh. Lần đầu đỏ vì ngưỡng recall phụ đặt sát theo một máy, đã nới, ngưỡng 0,85 của SPEC giữ nguyên |
| 6. Sửa theo review vòng 04 | `fix/ai-review-04` | https://github.com/kakout0201/FashionStore-Laravel/pull/7 | Test local và E2E Docker xanh, xem CI trên PR |
| 2. Thử Vercel và TiDB | | | **Bị chặn**: cần chủ dự án tạo tài khoản |

## Chủ dự án đã chốt

| Chủ đề | Quyết định |
|---|---|
| Chi phí | 0 đồng, phục vụ portfolio, không thương mại |
| LLM | Gemini Flash miễn phí. Có mong muốn tự train, SPEC mục 9 đề xuất fine-tune embedding |
| Dữ liệu | **Đã duyệt SPEC mục 8 (2026-12-24)**: thêm 40 sản phẩm (tổng 60), khoảng 120 review mô phỏng, 5 voucher, lịch sử trạng thái đơn. Thực hiện ở PR 3 |
| Deploy | Muốn dùng Vercel. SPEC mục 10 là đề xuất, chờ duyệt |
| PR | Vào `origin/main`, Claude không tự merge |

## Kết quả đo (2026-12-25, nhánh `fix/ai-review-04`)

| Kiểm tra | Kết quả |
|---|---|
| `php artisan test` | 156 qua, chạy thành hai nửa song song |
| `pytest` | 128 qua |
| `docker compose up -d --build --wait` | Cả ba service healthy. Thiếu key thì chat báo tạm nghỉ, shop chạy bình thường |
| `ai-service/tests/e2e.py` (Gemini giả) | Đạt, gồm cả khách bỏ đi giữa chừng: lượt chat hủy sau 10 giây |
| Recall@5, gõ chuẩn | 0,951 máy phát triển, 0,983 máy CI |
| Recall@5, gõ không dấu | 0,806 và 0,813, **dưới ngưỡng 0,85** |
| Chỉ số cần Gemini thật | **Chưa đo**, chưa có key |

## Cần Antigravity soi kỹ

**Vòng 05:** checkout `fix/ai-review-04`, nhánh này chứa tất cả. Chỉ cần soát phần đã sửa, `git diff feat/ai-eval...fix/ai-review-04`.

1. **A10 (bác):** thử tìm một đường cụ thể để dữ liệu cài lệnh đưa đơn hàng ra khỏi khung chat của chính khách. Có kịch bản chạy được thì mở lại.
2. **Seed (A13):** `DatabaseSeeder` chạy `ALTER TABLE ... AUTO_INCREMENT = 1` khi bảng `Roles` rỗng. Có database thật nào có dữ liệu mà `Roles` rỗng không?
3. **Ping (A12):** `ChatController::relay()` với AI service im lặng quá 50 giây, và với proxy phía trước.
4. **Guard (A11):** luật mới có bỏ nhầm câu so sánh hai sản phẩm bình thường không.

## Còn lại sau MVP

- Chủ dự án: tạo key Gemini, tự điền vào `.env`, rồi chạy eval live.
- Chủ dự án: tạo tài khoản Vercel và TiDB. Sau đó mới làm được slice 2 và các việc bắt buộc ở SPEC mục 10 (mật khẩu admin, session và cache trong DB, trusted proxies). **Chưa được mở công khai trước khi xong phần này.**
- Fine-tune embedding (PR 7 trong SPEC), không chặn demo.

## Định dạng báo cáo

Ghi vào `docs/ai-assistant/reviews/05-verify.md`. Mỗi góp ý gồm: mã (tiếp từ `A19`), mức độ (Critical / High / Medium / Low), file hoặc mục SPEC liên quan, kịch bản lỗi cụ thể, đề xuất ngắn. Phân biệt điều đã kiểm chứng với điều phỏng đoán.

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

Vòng 04, báo cáo: `reviews/04-mvp.md` (gộp vòng 02 và 03).

| Mã | Quyết định (ACCEPT / MODIFY / REJECT) | Lý do |
|---|---|---|
| A10 | REJECT, thêm test | Mô tả code đúng, nhưng không có hậu quả Critical. Loạt tool đó được chọn khi LLM chưa đọc dữ liệu cài lệnh. Sau đó LLM thấy cả hai loại dữ liệu, giống hệt trường hợp hợp lệ "hỏi đơn trước, tìm áo sau" nên tách loạt không bỏ được tình huống này. Lệnh cài vào không gọi thêm được tool riêng tư, câu có link bị bỏ, lời chỉ hiện cho chính khách. `test_mixed_batch_gives_injected_data_no_way_out` khóa lại điều này |
| A11 | MODIFY | Đã tái hiện. Nhận: tráo giá hai sản phẩm, chữ không dấu, "lít". Mã đơn từ 5 chữ số: shop mới có 50 đơn, thêm yêu cầu viết `#123` vào prompt. Không nhận: `9999` (sẽ chặn nhầm năm và mã đơn), `50 xu` (không ai hiểu là giá), mã kho (tool không trả mã kho nên câu đó là bịa, bỏ là đúng), "một nghìn lần" (mất một câu xã giao, không hại) |
| A12 | MODIFY | (1) Thêm trần 100 tin/ngày theo IP tính cả khi đăng nhập. Không dùng chung mức 50 vì nhiều khách có thể chung một IP. (2) REJECT: Laravel đã cắt cả khoảng trắng Unicode và trả 422 trước khi trừ lượt, đã thêm test. (3) ACCEPT, nhưng ping từ Laravel thay vì FastAPI vì ít code hơn. Đo trong Docker: hủy sau 10 giây |
| A13 | ACCEPT, sửa khác đề xuất | Đã tái hiện. Chỉ kiểm tra bảng rỗng rồi nạp lại vẫn hỏng: rollback không trả lại `AUTO_INCREMENT`, file SQL gọi thẳng ID nên lỗi khóa ngoại. Seeder giờ đặt lại bộ đếm, nạp trong một transaction và tự bỏ qua khi đã có dữ liệu |
| A14 | MODIFY | `ai-service/.dockerignore` đã có từ PR 1, không phải thiếu, nhưng đúng là chưa loại `models` và `evals`, đã thêm. Nhận phần chặn production dùng secret mặc định |
| A15 | MODIFY | Nhận: lỗi 419, cuộn giật, giữ Tab trong khung trên điện thoại. Không nhận `.cart-icon`: khung chat chỉ nằm trong `layouts/app.blade.php`, nơi luôn có biểu tượng giỏ |
| A16 | MODIFY | Eval live ghi riêng việc Gemini có viết lại câu không dấu hay không (`unaccented_messages`). Không chặn PR 6 vì cần key của chủ dự án |
| A17 | MODIFY | Thêm lưu ý quyền `CREATE DATABASE`. Phần cổng 8001 README đã có ở mục Trợ lý mua sắm AI |
| A18 | ACCEPT | Ghi vào SPEC 6.1 |

Vòng 05, báo cáo: `reviews/05-verify.md`. A10 đã đóng theo xác nhận của Antigravity.

| Mã | Quyết định (ACCEPT / MODIFY / REJECT) | Lý do |
|---|---|---|
| A19 | MODIFY | Lỗi có thật, đã tái hiện. Không dùng cách `SPELLED_PLAIN.search(plain(prose))`: đã chạy thử, nó bỏ nhầm "Shop có hai dòng sản phẩm", "Áo khoác nam đông xuân", "Áo nam đồng giá", "may đồng phục". Thay bằng một regex mà mỗi từ khớp ở dạng có dấu hoặc không dấu, thêm test cho cả hai phía |
| A20 | ACCEPT, làm ở slice 2 | Vô hại trên MySQL 8. Đã ghi vào danh sách phải thử với TiDB ở SPEC mục 10 |
| A21 | ACCEPT, không cần sửa | Eval live đã ghi nguyên văn mọi câu bị bỏ trong `dropped_sentences`, đọc mục đó khi có kết quả thật |

## Bàn giao từ Antigravity

- **Ngày:** 2026-12-25 (vòng `05-verify`, nhánh `fix/ai-review-04`)
- **Báo cáo chi tiết:** `docs/ai-assistant/reviews/05-verify.md` (mã `A19`–`A21`)
- **Kết luận 4 điểm kiểm tra:** Đồng ý đóng `A10` (không có đường exfiltrate ra khỏi khung chat của chính khách); `A13` an toàn trên MySQL 8 (lưu ý nhỏ `A20` cho TiDB); `A12` ping 10s + timeout 50s hoạt động đúng với `Utils::readLine()` / `StreamTimeout`; `A11` giữ nguyên câu so sánh 2 SP không nhắc giá / cùng giá và chặn đúng tráo giá 2 SP khác giá.
- **Tóm tắt phát hiện mới:** **0 Critical, 0 High, 1 Medium** (`A19`: `SPELLED_PLAIN.search(prose)` chạy trên chuỗi còn dấu nên bỏ lọt câu viết giá lẫn có dấu & không dấu như `"hai trăm nghin"`, sửa thành `SPELLED_PLAIN.search(plain(prose))`), **2 Low** (`A20`: `ALTER TABLE AUTO_INCREMENT = 1` trên bảng không có auto-increment khi lên TiDB; `A21`: theo dõi `dropped` câu so sánh giá trên Gemini live).
- **Ghi chú tuân thủ:** Chỉ đọc `git diff feat/ai-eval...fix/ai-review-04`, không đọc `.env*`, không sửa code/SPEC/cấu hình/dữ liệu. Sẵn sàng chốt MVP sau khi xử lý `A19`.
