# Eval

## Tìm kiếm (offline, chạy trong `pytest`)

48 câu hỏi viết tay trên catalog cố định 60 sản phẩm, gồm câu không dấu, tiếng lóng và sai chính tả. Không áp bộ lọc màu, size, giá, nên khó hơn khi chạy thật.

| Cách xếp hạng | Recall@5 |
|---|---|
| Chỉ từ khóa không dấu | 0,941 |
| Chỉ embedding e5-small | 0,896 |
| **Lai (đang dùng)** | **0,951** |

Tìm kiếm lai khi câu hỏi bị gõ hỏng (cùng 48 câu, biến đổi bằng máy):

| Cách gõ | Máy phát triển | Máy CI của GitHub |
|---|---|---|
| Gõ chuẩn | 0,951 | 0,983 |
| Đảo hai chữ cái trong một từ | 0,878 | 0,889 |
| Bỏ hết dấu | 0,806 | 0,813 |
| Cả hai | 0,694 | 0,618 |

Cùng code, cùng model mà số lệch nhau tới 0,08 tùy máy, có lẽ do phép tính int8 khác nhau giữa các CPU. Chênh lệch nhỏ hơn mức đó thì không nên coi là tiến bộ hay thụt lùi.

Gõ không dấu nằm **dưới ngưỡng 0,85**. Khi chạy thật, Gemini được yêu cầu viết lại câu tìm có dấu, đúng chính tả trước khi tìm, nên lẽ ra ít gặp mức này. Điều đó chưa được đo: eval live ghi riêng mục `unaccented_messages`, đọc mục này trước khi kết luận về khách gõ không dấu.

Hạn chế: người viết câu hỏi cũng là người viết mô tả sản phẩm, nên con số này lạc quan hơn câu hỏi của khách thật, và từ khóa được lợi vì hai bên dùng chung nhiều từ. Tập đo độc lập nằm ở PR 7.

## Hội thoại: 30 case trong `cases.json`

| Cách chạy | LLM | Chứng minh điều gì |
|---|---|---|
| `pytest` (mỗi PR) | Giả, theo kịch bản. Nhiều kịch bản cố tình bịa giá hoặc nghe theo kẻ tấn công | Hệ thống tự chặn kể cả khi LLM làm sai |
| `python -m evals.run_live` (chạy tay) | Gemini thật, tốn khoảng 90 request | LLM chọn đúng tool, trả lời đúng ý |

Chấm bằng luật trong `harness.py`. Shop được thay bằng bản giả ở mức HTTP, nên không cần database.

Chạy live: đặt biến môi trường `GEMINI_API_KEY`, hoặc thêm secret cùng tên trên GitHub rồi bấm chạy workflow **Eval live**. Kết quả ghi vào `evals/live_result.json`.

**Chưa có số đo live.** Không được suy ra chất lượng trả lời của Gemini từ kết quả offline.
