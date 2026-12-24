# HANDOFF: Claude Code ↔ Antigravity

Status: WAITING_FOR_ANTIGRAVITY
Vòng: 01-architecture
Cập nhật: 2026-12-24, Claude Code
Nhánh: `docs/ai-assistant-spec`

## Vai trò

- **Claude Code**: sở hữu `SPEC.md` và toàn bộ source, quyết định cuối cùng.
- **Antigravity**: chỉ đọc, phản biện, chạy test. Chỉ được ghi vào `reviews/<vòng>.md` và phần "Bàn giao từ Antigravity" cùng dòng `Status` của file này. Không sửa code, SPEC, cấu hình hay dữ liệu.
- **Chủ dự án**: duyệt SPEC, merge PR.

## Phạm vi lượt này

- Khảo sát repo, chốt yêu cầu với chủ dự án, viết `SPEC.md` 0.1.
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

1. **Danh tính và IDOR (SPEC 4, 6.1):** context token mã hóa bằng `APP_KEY`, hạn 120 giây, dùng lại được trong thời gian đó. Có đường nào để LLM, FastAPI hoặc khách đọc được đơn của người khác không?
2. **Cam kết chống bịa (SPEC 5.2):** guard theo câu có lọt hoặc chặn nhầm trường hợp nào không, ví dụ "199k", "hai trăm nghìn", khoảng giá, tổng tiền tự cộng?
3. **Deploy (SPEC 10):** sáu điểm chưa xác nhận về Vercel Beta và TiDB. Còn rủi ro nào khiến phải đổi kiến trúc?
4. **Over-engineering:** thành phần nào bỏ được mà vẫn đạt yêu cầu?

## Định dạng báo cáo

Ghi vào `docs/ai-assistant/reviews/01-architecture.md`. Mỗi góp ý gồm: mã (`A01`...), mức độ (Critical / High / Medium / Low), mục SPEC liên quan, kịch bản lỗi cụ thể, đề xuất ngắn. Phân biệt điều đã kiểm chứng với điều phỏng đoán.

## Quyết định của Claude cho từng góp ý

Chưa có góp ý nào.

| Mã | Quyết định (ACCEPT / MODIFY / REJECT) | Lý do |
|---|---|---|

## Bàn giao từ Antigravity

Chưa có.
