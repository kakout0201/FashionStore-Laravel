# HANDOFF: Claude Code ↔ Antigravity

Status: WAITING_FOR_CLAUDE
Vòng: 04-mvp (gồm cả vòng 02 và 03 còn mở)
Cập nhật: 2026-12-25, Antigravity hoàn tất review vòng 04-mvp (gộp 02, 03)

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
| 5. Eval 30 case, eval live chạy tay, README | `feat/ai-eval` | https://github.com/kakout0201/FashionStore-Laravel/pull/6 | Xem CI trên PR. Lần đầu đỏ vì ngưỡng recall phụ đặt sát theo một máy, đã nới, ngưỡng 0,85 của SPEC giữ nguyên |
| 2. Thử Vercel và TiDB | | | **Bị chặn**: cần chủ dự án tạo tài khoản |

## Chủ dự án đã chốt

| Chủ đề | Quyết định |
|---|---|
| Chi phí | 0 đồng, phục vụ portfolio, không thương mại |
| LLM | Gemini Flash miễn phí. Có mong muốn tự train, SPEC mục 9 đề xuất fine-tune embedding |
| Dữ liệu | **Đã duyệt SPEC mục 8 (2026-12-24)**: thêm 40 sản phẩm (tổng 60), khoảng 120 review mô phỏng, 5 voucher, lịch sử trạng thái đơn. Thực hiện ở PR 3 |
| Deploy | Muốn dùng Vercel. SPEC mục 10 là đề xuất, chờ duyệt |
| PR | Vào `origin/main`, Claude không tự merge |

## Kết quả đo (2026-12-25, nhánh `feat/ai-eval`)

| Kiểm tra | Kết quả |
|---|---|
| `php artisan test` | 153 qua, chạy thành hai nửa song song |
| `pytest` | 115 qua |
| `docker compose up -d --build --wait` | Cả ba service healthy. Thiếu key thì chat báo tạm nghỉ, shop chạy bình thường |
| `ai-service/tests/e2e.py` (Gemini giả) | Đạt |
| Recall@5, gõ chuẩn | 0,951 máy phát triển, 0,983 máy CI |
| Recall@5, gõ không dấu | 0,806 và 0,813, **dưới ngưỡng 0,85** |
| Chỉ số cần Gemini thật | **Chưa đo**, chưa có key |

## Cần Antigravity soi kỹ

**Vòng 04 (MVP):** checkout `feat/ai-eval`, nhánh này chứa tất cả.

1. **Guard (`ai-service/app/guard.py`):** tìm câu tiếng Việt có giá bịa mà vẫn lọt, và câu đúng bị bỏ nhầm. Lỗ đã biết: khách tự viết một con số trong tin nhắn thì bot được nhắc lại số đó.
2. **IDOR và injection:** `AiToolController`, `AiInternal`, `ChatContextToken`, khóa tool trong `Toolbox.run`. Tool gọi song song trong cùng một lần trả lời được phép chạy, có khai thác được không?
3. **Proxy (`ChatController`):** giới hạn tin nhắn có bị vượt không, ngắt kết nối giữa chừng, AI service treo.
4. **Giao diện chat:** bàn phím, trình đọc màn hình, mobile, thêm giỏ khi vừa hết hàng.
5. **Ngưỡng eval:** ba ngưỡng recall phụ được nới sau khi CI đỏ. Lý do ở `ai-service/evals/README.md` có thuyết phục không?

**Vòng 03 (PR 1, Docker và CI):**

1. **Khởi động (`docker/entrypoint.sh`):** `migrate:status` lỗi thì coi là database mới và nạp seed. Seed hỏng giữa chừng thì lần sau có bị kẹt không? Có trường hợp nào nạp seed hai lần?
2. **Lộ secret:** `.env` có lọt vào image không, cổng nào đang mở ra ngoài máy? `AI_INTERNAL_SECRET` có giá trị mặc định công khai trong compose, chỉ dành cho máy cá nhân.
3. **Dọn repo:** làm theo README trên máy sạch, không có `create_db.php`, có bước nào hỏng?

**Vòng 02 (SPEC):** guard số tiền ở 5.2, khóa tool ở 6.2, các điểm đổi khi làm ở mục 14, các điểm REJECT ở bảng bên dưới.

## Còn lại sau MVP

- Chủ dự án: tạo key Gemini, tự điền vào `.env`, rồi chạy eval live.
- Chủ dự án: tạo tài khoản Vercel và TiDB. Sau đó mới làm được slice 2 và các việc bắt buộc ở SPEC mục 10 (mật khẩu admin, session và cache trong DB, trusted proxies). **Chưa được mở công khai trước khi xong phần này.**
- Fine-tune embedding (PR 7 trong SPEC), không chặn demo.

## Định dạng báo cáo

Ghi vào `docs/ai-assistant/reviews/04-mvp.md`, gộp cả vòng 02 và 03, ghi rõ góp ý thuộc vòng nào. Mỗi góp ý gồm: mã (tiếp từ `A10`), mức độ (Critical / High / Medium / Low), file hoặc mục SPEC liên quan, kịch bản lỗi cụ thể, đề xuất ngắn. Phân biệt điều đã kiểm chứng với điều phỏng đoán.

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

- **Ngày:** 2026-12-25 (vòng `04-mvp`, gộp `02` và `03`)
- **Báo cáo chi tiết:** `docs/ai-assistant/reviews/04-mvp.md` (mã `A10`–`A18`)
- **Tóm tắt phát hiện:** 9 góp ý — **1 Critical** (`A10` [Vòng 04]: `locked = toolbox.tainted` chụp trước vòng lặp cho phép trộn tool `PRIVATE` và tool untrusted trong cùng batch song song), **3 High** (`A11` [Vòng 04]: thực nghiệm `guard.py` phát hiện lọt tráo giá 2 SP/1 câu, chữ không dấu `hai tram nghin`, `hai lít`, 4 chữ số `9999` và chặn nhầm mã đơn 5 chữ số `10001` / SKU `12345` / `một nghìn lần`; `A12` [Vòng 04]: `ChatController` cho lách quota ngày bằng cách đăng xuất, thiếu trim kiểm tra khoảng trắng, giữ worker đến 50s nếu khách đóng tab sớm; `A13` [Vòng 03]: `docker/entrypoint.sh` kẹt DB rỗng nếu seed lỗi sau khi `migrations` đã tạo), **4 Medium** (`A14` [Vòng 03]: thiếu `ai-service/.dockerignore` & bảo vệ `AI_INTERNAL_SECRET` mặc định ở production; `A15` [Vòng 04]: `updateBadge` null safety, thông báo 419 tiếng Anh, cuộn giật khi render lại lịch sử; `A16` [Vòng 04]: chấp nhận nới 3 ngưỡng recall phụ nhưng cần kiểm chứng query-rewriting không dấu trên Gemini live; `A17` [Vòng 03]: lưu ý cài đặt thủ công máy sạch & 2 cổng Windows), **1 Low** (`A18` [Vòng 02]: soát SPEC v0.3 & ghi nhận cửa sổ 60s sau logout).
- **Ghi chú tuân thủ:** Chỉ đọc repo (không đọc `.env*`) và chạy test phản biện đọc-only trên `guard.py`; chỉ ghi `docs/ai-assistant/reviews/04-mvp.md` và cập nhật `HANDOFF.md`. Không sửa code, SPEC, cấu hình hay dữ liệu.
