# Review Vòng 04 — MVP (gộp Vòng 02 SPEC & Vòng 03 Docker/CI)

- **Người review:** Antigravity (Independent Reviewer, Security/QA & Advisor)
- **Nhánh:** `feat/ai-eval` (PR #2–#6, SPEC v0.3)
- **Ngày:** 2026-12-25
- **Phạm vi kiểm chứng thực tế:** Đọc trực tiếp toàn bộ mã nguồn AI (`ai-service/app/{guard,agent,tools,main,schemas}.py`, `ai-service/tests/test_search.py`, `ai-service/evals/README.md`, `app/Http/Controllers/ChatController.php`, `app/Http/Controllers/Internal/AiToolController.php`, `app/Http/Middleware/AiInternal.php`, `app/Services/ChatContextToken.php`, `routes/api.php`, `resources/views/partials/{chatbox,chat-products}.blade.php`, `public/Content/js/chatbox.js`, `Dockerfile`, `ai-service/Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh`, `.dockerignore`, `.github/workflows/ci.yml`, `README.md`, `SPEC.md` v0.3) và chạy thực nghiệm 15 test case phản biện tiếng Việt trực tiếp trên `ai-service/app/guard.py`. Không đọc `.env*`, không sửa code/SPEC/cấu hình/dữ liệu.

## Tóm tắt nhanh

| Mức độ | Số lượng | Mã góp ý |
|---|---|---|
| **Critical** (`CRITICAL`) | 1 | `A10` (Vòng 04) |
| **High** (`SHOULD FIX`) | 3 | `A11` (Vòng 04), `A12` (Vòng 04), `A13` (Vòng 03) |
| **Medium** (`SHOULD FIX`) | 4 | `A14` (Vòng 03), `A15` (Vòng 04), `A16` (Vòng 04), `A17` (Vòng 03) |
| **Low** (`NICE TO HAVE`) | 1 | `A18` (Vòng 02) |

---

## Chi tiết góp ý

### `A10` [Vòng 04] — Chụp biến `locked` trước vòng lặp cho phép trộn tool công khai và tool riêng tư trong cùng một batch gọi song song
- **Mức độ:** `Critical` (`CRITICAL`)
- **File / SPEC:** `ai-service/app/agent.py` (dòng 91–101), `ai-service/app/tools.py` (dòng 74–79, 94–107), SPEC 6.2
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code.**
- **Kịch bản lỗi:**
  - `agent.py` gán `locked = toolbox.tainted` **một lần trước vòng lặp** `for wanted in requested:` (dòng 92), sau đó truyền cùng biến `locked` vào `toolbox.run(name, ..., locked)` cho mọi tool trong cùng một câu trả lời của LLM.
  - Ở lần gọi LLM đầu tiên (`tainted == False`), nếu LLM bị chi phối (ví dụ qua `history` giả mạo từ `sessionStorage` hoặc câu hỏi dài nhiều ý định) và phát ra batch gọi song song `[search_products(...), list_my_orders()]` hoặc `[get_product_reviews(1), get_my_order(10)]`, `search_products`/`get_product_reviews` đặt `self.tainted = True` nhưng các tool `PRIVATE` chạy sau trong cùng batch vẫn nhận `locked=False` và thực thi bình thường.
  - Kết quả là ở lần gọi LLM tiếp theo, LLM nhận đồng thời nội dung không tin cậy (mô tả/review có thể chứa prompt injection) và dữ liệu đơn hàng/voucher của khách trong cùng ngữ cảnh.
- **Đề xuất:** Không cho phép trộn tool `PRIVATE` với tool không tin cậy (`search_products`, `get_product_reviews`) trong cùng một batch `requested` (hoặc cập nhật `locked = toolbox.tainted` ngay bên trong vòng lặp và luôn ưu tiên chạy/tách riêng nhóm `PRIVATE`).

---

### `A11` [Vòng 04] — `guard.py` còn các câu tiếng Việt vừa lọt giá bịa vừa chặn nhầm câu hợp lệ
- **Mức độ:** `High` (`SHOULD FIX`)
- **File / SPEC:** `ai-service/app/guard.py` (dòng 13–32, 89–101, 133–145), SPEC 5.2
- **Phân loại bằng chứng:** **Đã kiểm chứng thực tế bằng cách chạy trực tiếp `Guard` trong Python** (15 case phản biện).
- **Kịch bản lỗi cụ thể (đã tái hiện 100%):**
  - **Lọt giá bịa (False Negative):**
    1. *Tráo giá 2 sản phẩm trong cùng 1 câu:* `"[[P:1]] và [[P:2]] có giá lần lượt là 599.000đ và 199.000đ."` (SP 1 giá `199.000đ`, SP 2 giá `599.000đ`) → **`sent=1, dropped=0`** (lọt vì dòng 141 gộp `{self.products[i]["price"] for i in ids}` thành 1 tập chung cho cả câu, chưa ép quy tắc "mỗi câu tối đa 1 sản phẩm khi có giá" như `SYSTEM` prompt đã ghi).
    2. *Viết giá bằng chữ KHÔNG DẤU:* `"[[P:1]] có giá khoảng hai tram nghin thôi ạ."`, `"[[P:1]] tầm mot trieu đồng."` → **`sent=1, dropped=0`** (vì `_WORD` và `SPELLED` chỉ khớp chữ có dấu).
    3. *Tiếng lóng tiền Việt chưa có trong `UNITS`/`SPELLED`:* `"[[P:1]] chỉ tầm hai lít thôi ạ."`, `"[[P:1]] giá 50 xu."` → **`sent=1, dropped=0`**.
    4. *Số 4 chữ số không có đơn vị:* `"[[P:1]] giảm còn 9999 thôi bạn ơi."` → **`sent=1, dropped=0`** (vì `BARE` chỉ khớp `\d{5,}`).
  - **Chặn nhầm câu hợp lệ (False Positive):**
    5. *Mã đơn hàng ≥ 5 chữ số viết không có dấu `#`:* `"Đơn hàng 10001 của bạn có tổng 199.000đ."` (với `order_id=10001, total=199000`) → **`sent=0, dropped=1`**! Do `Guard.allow()` loại `order_id` khỏi `allowed` (dòng 93) trong khi `BARE` coi mọi số ≥ 5 chữ số không có `#` phía trước là tiền.
    6. *Số 5 chữ số không phải tiền (mã kho/SKU):* `"[[P:1]] giá 199.000đ, mã kho 12345 đang còn hàng."` → **`sent=0, dropped=1`**.
    7. *Thành ngữ tiếng Việt chạm `SPELLED`:* `"Cảm ơn bạn một nghìn lần vì đã ủng hộ shop!"` → **`sent=0, dropped=1`**.
- **Đề xuất:**
  - Nếu câu chứa số tiền và có `len(set(ids)) > 1`, chặn câu đó (ép đúng quy tắc mỗi câu 1 sản phẩm khi nhắc giá).
  - Kiểm tra `SPELLED` trên cả bản bỏ dấu (`plain(prose)`) và bổ sung `lít`, `loét`, `xu`; đổi `SPELLED` tránh bắt cụm kết thúc bằng `lần`/`lượt` (chỉ chặn khi không theo sau là `lần|lượt|khách|người`).
  - Trong `BARE`, bỏ qua số đứng ngay sau `đơn hàng|mã đơn|mã kho|SKU` (hoặc đưa `order_id` vào danh sách mã đơn được phép khi có từ khóa `đơn`).

---

### `A12` [Vòng 04] — Proxy `ChatController`: lách quota ngày bằng cách đăng xuất, lỗi nhập toàn khoảng trắng, và giữ worker khi khách ngắt sớm
- **Mức độ:** `High` (`SHOULD FIX`)
- **File / SPEC:** `app/Http/Controllers/ChatController.php` (dòng 28–37, 73–100, 111–130), SPEC 4.4, 6.2
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code.**
- **Kịch bản lỗi:**
  1. *Vượt giới hạn 50 tin/ngày:* Dòng 113 đặt `$who = CustomerSession::id() ?? $request->ip();`. Khách đã đăng nhập dùng hết 50 tin/ngày theo `CustomerID`, chỉ cần bấm **Đăng xuất** là có ngay thêm 50 tin/ngày nữa theo IP (và ngược lại: dùng hết 50 tin vãng lai rồi đăng nhập lại có thêm 50 tin).
  2. *Tin nhắn toàn khoảng trắng:* `ChatController::stream()` validate `message => 'required|string|max:500'` (không kiểm tra ký tự khác khoảng trắng nếu `TrimStrings` không áp dụng hoặc chứa ký tự khoảng trắng Unicode `\u200b`/`\u00a0`). Nếu lọt qua Laravel, `overLimit()` vẫn trừ quota, FastAPI trả `422` → `relay()` bắt ngoại lệ và báo sai `"Trợ lý đang tạm nghỉ"`.
  3. *Khách đóng tab khi AI service đang chờ Gemini/tool:* PHP chỉ cập nhật `connection_aborted()` sau khi ghi dữ liệu ra socket (`echo`/`flush`). Trong khoảng thời gian FastAPI đang chờ Gemini hoặc tool (tối đa 45s) mà chưa gửi dòng nào mới, `Utils::readLine($body)` ở dòng 89 vẫn chặn đồng bộ và giữ worker FrankenPHP cho đến khi có dữ liệu mới hoặc hết `read_timeout=50s`.
- **Đề xuất:**
  - Trong `overLimit()`: khi đã đăng nhập, kiểm tra và `hit()` **cả** key theo `CustomerID` lẫn key theo IP (hoặc chỉ tăng theo IP cùng `CustomerID` để đăng xuất không nhân đôi quota).
  - Bổ sung kiểm tra `trim()` / ký tự không rỗng ở Laravel trước khi gọi `overLimit()`.
  - Cho FastAPI gửi định kỳ dòng comment SSE `: ping\n\n` (mỗi 10–15 giây) trong lúc chờ LLM/tool để `ChatController::relay()` phát hiện `connection_aborted()` sớm và giải phóng worker.

---

### `A13` [Vòng 03] — `docker/entrypoint.sh` bị kẹt trạng thái DB rỗng nếu seed lỗi giữa chừng
- **Mức độ:** `High` (`SHOULD FIX`)
- **File / SPEC:** `docker/entrypoint.sh` (dòng 12–22)
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code.**
- **Kịch bản lỗi:**
  1. Lần chạy đầu với volume MySQL mới: `migrate:status` lỗi → chạy `php artisan migrate --seed --force`. Laravel chạy **xong toàn bộ migration** (đã tạo bảng `migrations`), sau đó mới chạy seeder.
  2. Nếu seeder thất bại giữa chừng (hết RAM, tắt container đột ngột, lỗi dữ liệu), lần khởi động lại tiếp theo `migrate:status` **trả về exit code 0** (vì bảng `migrations` đã tồn tại) → chạy nhánh `if` (`php artisan migrate --force`, **không chạy `--seed`**). Kết quả: container lên và báo `healthy`, nhưng shop không có tài khoản `admin` và không có sản phẩm mẫu.
  3. Ngược lại, nếu MySQL tạm lỗi kết nối đúng khoảnh khắc kiểm tra `migrate:status` trên DB đã có dữ liệu, nhánh `else` sẽ chạy lại `--seed` lần thứ hai.
- **Đề xuất:** Luôn chạy `php artisan migrate --force` trước; sau đó kiểm tra trực tiếp bằng truy vấn SQL/Artisan xem bảng `Roles` (hoặc `Products`) có đang rỗng (`count === 0`) không rồi mới chạy `php artisan db:seed --force`.

---

### `A14` [Vòng 03] — Thiếu `ai-service/.dockerignore` và rủi ro `AI_INTERNAL_SECRET` mặc định nếu dùng nhầm lên server công khai
- **Mức độ:** `Medium` (`SHOULD FIX`)
- **File / SPEC:** `.dockerignore`, `ai-service/Dockerfile`, `docker-compose.yml` (dòng 23, 34–54), SPEC 10, 14
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code.**
- **Ghi nhận tích cực:** `.dockerignore` gốc đã chặn `.env` và `.env.*` (không lọt vào image `web`); `web` chỉ mở `127.0.0.1:8080`, `ai` và `mysql` không publish port ra ngoài.
- **Kịch bản lỗi:**
  1. `ai-service/` không có `.dockerignore` riêng → khi máy dev đã tải `ai-service/models/` (118 MB) hoặc có `.venv/`, Docker build gửi toàn bộ thư mục này vào build context làm chậm build (và nếu sau này Dockerfile đổi sang `COPY . .` sẽ dễ lọt file thừa).
  2. `docker-compose.yml` đặt giá trị mặc định công khai `AI_INTERNAL_SECRET: ${AI_INTERNAL_SECRET:-fashionstore_local}` và `MYSQL_ROOT_PASSWORD: fashionstore_local`. Nếu ai đó dùng file này deploy lên VPS công khai mà quên set biến môi trường, secret nội bộ bị lộ hoàn toàn.
- **Đề xuất:** Thêm `ai-service/.dockerignore` (loại `models/`, `tests/`, `evals/`, `.venv/`, `__pycache__/`, `.pytest_cache/`). Trong `docker/entrypoint.sh`, từ chối khởi động nếu `APP_ENV=production` mà `AI_INTERNAL_SECRET=fashionstore_local` hoặc rỗng.

---

### `A15` [Vòng 04] — Giao diện chatbox: lỗi tiềm ẩn khi thiếu `.cart-icon`, thông báo 419 tiếng Anh lúc thêm giỏ, và cuộn giật khi mở lại lịch sử
- **Mức độ:** `Medium` (`SHOULD FIX`)
- **File / SPEC:** `public/Content/js/chatbox.js` (dòng 38–58, 125–154), `resources/views/partials/chatbox.blade.php`
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code.**
- **Kịch bản lỗi:**
  1. *`updateBadge()` crash nếu thiếu `.cart-icon` (dòng 145–146):* Nếu trang nào không có `.cart-icon`, `icon.querySelector('.badge')` ném `TypeError` → rơi vào `catch` và báo sai `"Chưa thêm được vào giỏ"` dù API đã thêm giỏ thành công.
  2. *Thêm giỏ khi hết phiên CSRF (`419`) hoặc biến thể vừa hết hàng:* `chatbox.js` (dòng 135) hiển thị thẳng `body.message` (nếu `419` sẽ hiện tiếng Anh `"CSRF token mismatch."`), và nếu biến thể vừa hết hàng thì option đó vẫn chọn lại được trong `<select>` mà không bị đánh dấu hết hàng.
  3. *Cuộn giật khi mở lại khung chat có nhiều lượt cũ:* `render()` (dòng 51) gọi `cards(t.ids)` bất đồng bộ cho mọi lượt cũ; khi các fetch hoàn thành không theo thứ tự, dòng 45 (`log.scrollTop = answer.offsetTop ...`) giật thanh cuộn về giữa lịch sử thay vì giữ ở cuối hội thoại.
  4. *Mobile / bàn phím:* `chatPanel` có `role="dialog"` và đóng bằng `Escape` rất tốt, nhưng chưa bẫy focus (Tab vẫn nhảy ra trang nền phía sau khi panel phủ toàn màn hình mobile).
- **Đề xuất:** Thêm `if (!icon) return;` ở `updateBadge()`; xử lý riêng `res.status === 419` khi thêm giỏ giống `ask()`; chỉ cuộn `answer.offsetTop` trong `cards()` khi ở lượt mới (truyền cờ `scroll = true/false`).

---

### `A16` [Vòng 04] — Nới 3 ngưỡng Recall phụ ở `test_search.py` và khoảng trống kiểm chứng không dấu với Gemini thật
- **Mức độ:** `Medium` (`SHOULD FIX`)
- **File / SPEC:** `ai-service/tests/test_search.py` (dòng 35–40), `ai-service/evals/README.md` (dòng 13–27), SPEC 7
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code & báo cáo đo.**
- **Đánh giá:**
  - Lý do nới 3 ngưỡng phụ (`không dấu: 0.75`, `sai chính tả: 0.80`, `cả hai: 0.55`) do khác biệt tính toán ONNX int8 giữa các CPU là **hợp lý về mặt kỹ thuật**, và ngưỡng chính `gõ chuẩn >= 0.85` của SPEC vẫn được giữ nguyên.
  - Tuy nhiên, điểm `không dấu` hiện là `0.806` (dưới `0.85`), dựa vào giả thuyết chưa kiểm chứng rằng *"Gemini sẽ tự viết lại câu hỏi có dấu trước khi gọi `search_products`"*. Ngoài ra, tập 48 câu và mô tả sản phẩm do cùng một tác giả viết nên `0.951` có độ lạc quan nhất định (đã được ghi nhận trung thực trong `evals/README.md`).
- **Đề xuất:** Giữ nguyên 3 ngưỡng phụ để CI ổn định, nhưng bổ sung yêu cầu bắt buộc ở bước chạy `evals/run_live`: đo riêng tỷ lệ Gemini viết lại truy vấn có dấu thành công trên các câu không dấu và công bố kết quả thật trong README trước khi chốt PR 6.

---

### `A17` [Vòng 03] — Cài đặt thủ công trên máy sạch không có `create_db.php`
- **Mức độ:** `Medium` (`SHOULD FIX`)
- **File / SPEC:** `README.md` (dòng 65–110), `SPEC.md` mục 4.4 & 11
- **Phân loại bằng chứng:** **Phỏng đoán có cơ sở đối chiếu `README.md` & SPEC.**
- **Kịch bản lỗi:**
  1. Với tài khoản MySQL `root` cục bộ có quyền tạo DB, `php artisan migrate --seed --force` tự tạo database theo kiểm chứng của Claude. Nhưng nếu máy sạch dùng tài khoản MySQL bị giới hạn quyền `CREATE DATABASE` (hoặc kết nối DB có sẵn), bước này sẽ lỗi nếu chưa tạo DB trước.
  2. Trên Windows khi chạy thủ công ngoài Docker (`php artisan serve`), Laravel chỉ có 1 worker → nếu người dùng chạy `ai-service` gọi ngược về `http://127.0.0.1:8000` thay vì mở thêm `php artisan serve --port=8001` (SPEC 4.4), khung chat sẽ treo cho đến khi timeout.
- **Đề xuất:** Bổ sung 1 dòng lưu ý trong `README.md` mục *Cài đặt thủ công* về quyền tạo DB và nhắc rõ trên Windows cần mở thêm `php artisan serve --port=8001` cho `LARAVEL_INTERNAL_URL` nếu chạy AI ngoài Docker.

---

### `A18` [Vòng 02] — Soát SPEC v0.3 & các quyết định REJECT/MODIFY vòng 01
- **Mức độ:** `Low` (`NICE TO HAVE`)
- **File / SPEC:** `docs/ai-assistant/SPEC.md` (v0.3, mục 5.2, 6.2, 14), `docs/ai-assistant/HANDOFF.md`
- **Phân loại bằng chứng:** **Đã kiểm chứng trên tài liệu.**
- **Nhận xét:**
  - Các quyết định `A01`–`A09` của Claude ở vòng 01 đều có lập luận rõ ràng và kiểm chứng kỹ thuật vững (`A05` HF Spaces, `A06` `MigrateCommand`, `A09` màu `Xanh Navy`). Mục 14 của SPEC v0.3 ghi chép đầy đủ, minh bạch mọi thay đổi trong quá trình làm.
  - Riêng `A01` (MODIFY): kịch bản khách bấm đăng xuất ngay sau khi gửi câu hỏi trên máy dùng chung vẫn còn cửa sổ tối đa 60 giây mà token cũ còn hợp lệ (vì `AiInternal` không kiểm tra phiên còn sống). Với mức portfolio demo thì rủi ro thấp, chỉ cần ghi rõ là *giới hạn đã chấp nhận* trong SPEC 6.1 thay vì mặc định không có cửa sổ sau đăng xuất.
