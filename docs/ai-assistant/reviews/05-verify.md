# Review Vòng 05 — Xác minh bản sửa vòng 04 (`05-verify`)

- **Người review:** Antigravity (Independent Reviewer, Security/QA & Advisor)
- **Phạm vi:** `git diff feat/ai-eval...fix/ai-review-04` (PR #7, 21 file thay đổi)
- **Ngày:** 2026-12-25
- **Phương pháp:** Đọc toàn bộ diff trên nhánh `fix/ai-review-04`, đối chiếu `vendor/guzzlehttp/psr7/src/Utils.php`, `database/seeders/DatabaseSeeder.php`, `ai-service/app/search.py`, và chạy thực nghiệm trực tiếp trên `ai-service/app/guard.py`. Không đọc `.env*`, không sửa code/SPEC/cấu hình/dữ liệu.

## Kết luận 4 điểm Claude yêu cầu soát

1. **`A10` (bị bác) — ĐỒNG Ý ĐÓNG:** Đã soát toàn bộ luồng dữ liệu: mọi tool đều chỉ đọc, `guard.py` chặn URL (`http://`, `https://`, `www.`), frontend hiển thị bằng `textContent` (không render HTML/ảnh Markdown), log không ghi nội dung chat, và sau batch đầu tiên `toolbox.tainted = True` chặn mọi tool `PRIVATE` tiếp theo. **Không tìm thấy đường nào đưa dữ liệu đơn hàng ra khỏi khung chat của chính khách.** `test_mixed_batch_gives_injected_data_no_way_out` khóa tốt hành vi này.
2. **`A13` (`DatabaseSeeder`) — ĐẠT (có 1 lưu ý nhỏ cho TiDB — `A20`):** Vì `Customers.RoleID` có khóa ngoại tới `Roles.RoleID`, database thật có khách hàng/đơn hàng sẽ không bao giờ có bảng `Roles` rỗng. Hơn nữa trên MySQL 8, `ALTER TABLE ... AUTO_INCREMENT = 1` không bao giờ hạ bộ đếm xuống dưới `MAX(id) + 1` và không xóa dữ liệu. `seed()` bọc trong `DB::transaction()` an toàn với `fashionstore_data.sql` (chỉ chứa `INSERT`).
3. **`A12` (`ChatController::relay()` ping 10s & im lặng 50s) — ĐẠT (có 1 edge case nhỏ — `A21`):** Đã kiểm chứng trong `vendor/guzzlehttp/psr7/src/Utils.php`: `Utils::readLine()` gọi `StreamTimeout::read()` và ném đúng `GuzzleHttp\Psr7\Exception\TimeoutException` khi quá `read_timeout = 10s`. Khi AI service im lặng > 50s sau khi gửi header, vòng lặp phát `: ping\n\n` mỗi 10s (tốt cho proxy tránh idle timeout) và sau mốc `$deadline` 50s sẽ ném lại ngoại lệ → rơi vào `catch` phát `event: error` (`unavailable`). Nếu AI service treo trước khi gửi header, `read_timeout = 10s` cắt sớm và trả `event: error` sau 10s.
4. **`A11` (`guard.py` so sánh 2 sản phẩm & chữ không dấu) — ĐẠT PHẦN SO SÁNH, PHÁT HIỆN 1 LỖI NHỎ (`A19`):**
   - Đã chạy thực nghiệm trên `Guard`:
     - So sánh 2 sản phẩm **không nhắc giá** (`"[[P:1]] mỏng mát hơn [[P:2]] nên hợp mùa hè."`) → **QUA** (`sent=1, dropped=0`).
     - So sánh 2 sản phẩm **cùng giá** (`"[[P:1]] và [[P:3]] đều có giá 199.000đ."`) → **QUA** (`sent=1, dropped=0`).
     - So sánh 2 sản phẩm **khác giá trong cùng 1 câu** (`"[[P:1]] giá 199.000đ rẻ hơn [[P:2]] giá 599.000đ."`) → **BỊ BỎ** (`sent=0, dropped=1`). Đây là đánh đổi có chủ đích khớp quy tắc 3 của `SYSTEM` prompt ("mỗi câu một sản phẩm"), nhưng nên theo dõi chỉ số `guard.dropped` khi chạy eval live với Gemini thật.
   - Tuy nhiên phát hiện lỗi ở `SPELLED_PLAIN.search(prose)` (`A19` bên dưới).

---

## Tóm tắt phát hiện mới

| Mức độ | Số lượng | Mã góp ý |
|---|---|---|
| **Critical** (`CRITICAL`) | 0 | — |
| **High** (`SHOULD FIX`) | 0 | — |
| **Medium** (`SHOULD FIX`) | 1 | `A19` |
| **Low** (`NICE TO HAVE`) | 2 | `A20`, `A21` |

---

## Chi tiết góp ý mới

### `A19` — `SPELLED_PLAIN` chạy trên `prose` có dấu nên bỏ lọt câu viết giá lẫn có dấu và không dấu
- **Mức độ:** `Medium` (`SHOULD FIX`)
- **File:** `ai-service/app/guard.py` (dòng 36, 143)
- **Phân loại bằng chứng:** **Đã kiểm chứng thực tế bằng cách chạy trực tiếp `Guard` trong Python.**
- **Kịch bản lỗi:**
  - Dòng 143 kiểm tra: `SPELLED.search(prose) or SPELLED_PLAIN.search(prose)`.
  - Với câu `"[[P:1]] giá hai trăm nghin."` (hoặc `"một trieu"`, `"hai tram nghìn"` — trộn từ có dấu và không dấu), `SPELLED` không khớp vì `nghin` thiếu dấu, còn `SPELLED_PLAIN` cũng không khớp vì `trăm` vẫn còn dấu trên `prose` → **lọt hoàn toàn (`sent=1, dropped=0`)**.
- **Đề xuất:** Chỉ cần gọi `SPELLED_PLAIN.search(plain(prose))` (1 regex duy nhất trên bản đã bỏ dấu) là bắt trọn cả 3 trường hợp: đủ dấu, không dấu, và lẫn dấu; đồng thời bỏ được một lần quét `SPELLED.search(prose)`.

---

### `A20` — `DatabaseSeeder` chạy `ALTER TABLE ... AUTO_INCREMENT = 1` lên mọi bảng kể cả bảng không có `AUTO_INCREMENT`
- **Mức độ:** `Low` (`NICE TO HAVE`)
- **File:** `database/seeders/DatabaseSeeder.php` (dòng 23–25)
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code** (phần hành vi trên TiDB là **phỏng đoán cần kiểm tra ở Slice 2**).
- **Kịch bản lỗi:**
  - `Schema::getTables()` trả về cả `migrations`, `CustomerProfile` (PK là khóa ngoại, không phải `AUTO_INCREMENT`), và sau này là `sessions`/`cache` (SPEC 10). Trên MySQL 8 đây là thao tác vô hại, nhưng trên TiDB Cloud (Slice 2), lệnh `ALTER TABLE ... AUTO_INCREMENT = 1` trên bảng không có cột `AUTO_INCREMENT` có thể báo lỗi hoặc cảnh báo.
- **Đề xuất:** Khi làm Slice 2 với TiDB (hoặc sửa gọn ngay), chỉ chạy `ALTER TABLE ... AUTO_INCREMENT = 1` cho danh sách bảng có cột `AUTO_INCREMENT` trong seeder (hoặc kiểm tra khi chạy thử TiDB).

---

### `A21` — Edge case timeout giữa chừng trong dòng SSE & theo dõi tỷ lệ `dropped` câu so sánh giá ở eval live
- **Mức độ:** `Low` (`NICE TO HAVE`)
- **File:** `app/Http/Controllers/ChatController.php` (dòng 90–100), `ai-service/app/guard.py` (dòng 145–147)
- **Phân loại bằng chứng:** **Đã kiểm chứng trong code `Utils::readLine()` & `Guard`.**
- **Kịch bản lỗi:**
  1. Trong `ChatController::relay()`, nếu `TimeoutException` xảy ra khi AI service mới gửi nửa dòng (chưa có `\n`), `Utils::readLine()` sẽ bỏ mất phần `$buffer` đã đọc trước đó; với Uvicorn hiện tại mỗi `yield` gửi trọn frame nên xác suất rất thấp.
  2. Luật mới ở `guard.py` dòng 147 bỏ câu nhắc ≥ 2 sản phẩm khác giá trong 1 câu — nếu Gemini thật có thói quen viết câu so sánh giá 2 món trong 1 câu bất chấp prompt, tỷ lệ `dropped` sẽ tăng.
- **Đề xuất:** Không cần sửa `relay()` ngay; khi chạy `evals/run_live` với Gemini thật, ghi nhận thêm số câu bị bỏ do so sánh 2 sản phẩm để điều chỉnh prompt nếu cần.

---

## Khuyến nghị chốt vòng 05

- **Không có lỗi Critical hay High nào còn mở.**
- Chỉ cần sửa nhanh 1 dòng cho `A19` (`SPELLED_PLAIN.search(plain(prose))`) là PR #7 (và toàn bộ chuỗi PR #1–#7 của MVP) **sẵn sàng để chủ dự án merge** và tiến tới chạy `evals/run_live` với Gemini thật.
