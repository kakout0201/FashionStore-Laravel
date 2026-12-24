# SPEC: AI Shopping Assistant cho FashionStore

- Phiên bản: 0.1 (2026-12-24), chờ Antigravity phản biện vòng 1 và chủ dự án duyệt
- Chủ sở hữu tài liệu: Claude Code
- Trạng thái code: chưa viết dòng nào

## 1. Mục tiêu

Khách chat bằng tiếng Việt để tìm sản phẩm, hỏi đánh giá, kiểm tra mã giảm giá và tra đơn của mình. Dự án vừa nâng cấp shop vừa làm portfolio, nên cần demo công khai, có số đo chất lượng và chi phí vận hành **0 đồng**.

**Không làm trong phiên bản này**

- LLM tự thêm giỏ, đặt đơn, hủy đơn hay đổi dữ liệu. Mọi tool chỉ đọc.
- Tư vấn size theo chiều cao, cân nặng: DB không có bảng size, trả lời sẽ là bịa.
- Lưu lịch sử chat trên server, chat với nhân viên thật, tìm bằng ảnh, vector database.
- Tự train LLM. Phần tự train là model embedding (mục 9).

## 2. Hiện trạng đã khảo sát

| Phát hiện | Hệ quả thiết kế |
|---|---|
| Seed có 20 sản phẩm, 250 biến thể, 50 đơn, 14 danh mục, 10 màu, 5 size. Mô tả chỉ vài từ | Phải làm giàu dữ liệu trước khi đo tìm kiếm (mục 8) |
| Seed không có `Vouchers`, `ProductReviews`, `OrderStatusHistory` | Ba tool không có gì để demo nếu không bổ sung |
| Trang sản phẩm và giỏ hàng dùng `BasePrice`. `Products.DiscountPercent` có dữ liệu nhưng **không được áp dụng** | Giá bot báo là `BasePrice`. Không bao giờ gửi `Products.DiscountPercent` cho LLM |
| `CartService::discountPercentToday()` giảm 30% khi ngày trùng tháng | Là ưu đãi lúc checkout, bot chỉ nhắc khi hàm trả về khác 0 |
| `VoucherService::preview()` đã kiểm tra đủ điều kiện mã | Dùng lại, không viết logic thứ hai |
| `CustomerSession::id()` đọc lại DB và chặn tài khoản bị khóa | Nguồn danh tính duy nhất |
| `POST /Cart/AddToCart` trả redirect, không trả JSON | Thêm nhánh `expectsJson()` |
| Session và cache dùng file, chưa có bảng `sessions`, `cache` | Vercel không giữ file giữa các instance, cần chuyển sang database |
| `php artisan serve` trên Windows chỉ có một worker | Python gọi ngược Laravel khi đang stream sẽ treo (mục 4.4) |
| Seeder tạo `admin` / `123456`, README ghi công khai | Phải đổi trước khi deploy công khai (mục 10) |
| Repo origin là PUBLIC | Không commit secret, không commit dữ liệu có giấy phép mập mờ |

## 3. Các phương án đã cân nhắc

| Phương án | Ưu | Nhược | Kết luận |
|---|---|---|---|
| **A. Python điều phối LLM, lấy dữ liệu qua API nội bộ của Laravel** | Quy tắc giá, tồn kho, voucher, quyền chỉ nằm ở Laravel. Python không có mật khẩu DB | Thêm một vòng HTTP, cần Laravel nhiều worker | **Chọn** |
| B. Python đọc thẳng MySQL | Nhanh, ít endpoint | Lặp logic voucher và giá, Python bị lộ là lộ cả DB, IDOR phải tự chặn lại | Loại |
| C. Laravel điều phối, Python chỉ embed | Đơn giản nhất | Python chỉ còn là hàm tính vector, không đạt yêu cầu tool-calling và Pydantic ở FastAPI | Loại |

| Thành phần | Chọn | Lý do |
|---|---|---|
| LLM | Gemini Flash-Lite gói miễn phí, model đặt qua `GEMINI_MODEL` | Chủ dự án chọn Gemini miễn phí. Tên model hay đổi nên không ghim trong code |
| Embedding | `intfloat/multilingual-e5-small` (MIT, 118M tham số), ONNX int8 118 MB, chạy CPU | Không tốn request LLM, CI không cần key, fine-tune được trên GPU miễn phí |
| Tìm vector | numpy trong RAM | Dưới 500 sản phẩm thì không cần vector DB |
| DB khi deploy | TiDB Cloud Starter (tương thích MySQL) | Free, không cần thẻ. Aiven MySQL free đã đóng từ 21/12/2026 |
| Hosting | Vercel, hai container trong một project | Chủ dự án yêu cầu Vercel. Container và Services đang **Beta** nhưng có ở mọi gói |

## 4. Kiến trúc

```
Trình duyệt ──(1) POST /Chat/Stream, session + CSRF──> Laravel
Laravel ─────(2) POST /v1/chat, Bearer secret + context token──> FastAPI ──> Gemini
FastAPI ─────(3) POST /api/internal/ai/*, Bearer secret + context token──> Laravel ──> MySQL
FastAPI ─────(4) SSE──> Laravel ──(chuyển nguyên)──> Trình duyệt
Trình duyệt ─(5) GET /Chat/Products?ids=──> Laravel trả thẻ sản phẩm từ DB
```

### 4.1 Laravel (thêm mới)

- `ChatController`: `stream()` là proxy SSE, `products()` trả HTML thẻ sản phẩm.
- `Internal\AiToolController`: năm endpoint ở mục 5.
- Middleware `ai.internal`: kiểm tra Bearer secret bằng `hash_equals`. Secret rỗng thì **từ chối**, không bỏ qua.
- `ChatContextToken`: tạo và đọc context token (mục 6.1).
- Partial `partials/chatbox.blade.php` đặt trong `layouts/app.blade.php`, kèm một file JS và một file CSS. Không thêm framework frontend.

### 4.2 FastAPI (`ai-service/`)

```
ai-service/
  app/main.py        /v1/chat (SSE), /healthz
  app/schemas.py     Pydantic: request, tham số tool, sự kiện SSE
  app/agent.py       vòng lặp LLM và tool
  app/tools.py       gọi API nội bộ Laravel
  app/search.py      embedding và xếp hạng
  app/guard.py       che PII đầu vào, kiểm tra số tiền đầu ra
  tests/             pytest offline
  evals/             bộ case tiếng Việt và script chạy live
```

### 4.3 Hợp đồng SSE

| Sự kiện | Dữ liệu | Trình duyệt làm gì |
|---|---|---|
| `status` | `{"text": "Đang tìm sản phẩm"}` | Hiện dòng trạng thái |
| `delta` | `{"text": "..."}` | Nối văn bản bằng `textContent`, không dùng `innerHTML` |
| `products` | `{"ids": [12, 7]}` | Gọi `/Chat/Products` lấy thẻ |
| `error` | `{"code": "...", "text": "..."}` | Hiện thông báo thân thiện |
| `done` | `{}` | Mở lại ô nhập |

`POST /v1/chat` nhận `{message: 1..500 ký tự, history: tối đa 6 lượt, mỗi lượt tối đa 1000 ký tự}`. Vượt giới hạn trả 422.

Lịch sử do trình duyệt giữ trong `sessionStorage` và gửi lên. Nó là **dữ liệu không tin cậy**: khách có thể sửa, nhưng quyền không phụ thuộc vào nó. Không lưu vào session Laravel vì ghi session cuối stream sẽ đè lên thay đổi của request song song, ví dụ khôi phục đăng nhập sau khi khách đã đăng xuất.

### 4.4 Chống treo và timeout

- Docker và Vercel dùng FrankenPHP, xử lý nhiều request song song.
- Chạy tay trên Windows: mở thêm `php artisan serve --port=8001` và trỏ `LARAVEL_INTERNAL_URL` vào đó.
- Tool gọi Laravel: timeout 5 giây. Cả lượt chat: 45 giây. Tối đa **3 lần gọi LLM** và **4 lần gọi tool** mỗi lượt.
- Khách đóng tab: Laravel ngắt kết nối tới FastAPI, FastAPI hủy lời gọi LLM.

## 5. Tool

LLM chỉ chọn tool và điền tham số. Pydantic kiểm tra kiểu, Laravel kiểm tra lại lần nữa. Không tool nào có tham số `customer_id`.

| Tool | Tham số từ LLM | Laravel trả về | Cần đăng nhập |
|---|---|---|---|
| `search_products` | `query`, `group` (nam/nữ), `category`, `colors[]`, `size`, `min_price`, `max_price` | Mọi sản phẩm khớp lọc cứng, tối đa 200 | Không |
| `get_product_reviews` | `product_id` | Điểm trung bình, số lượt, 20 bình luận mới nhất, mỗi cái cắt 300 ký tự, không kèm tên người viết | Không |
| `check_voucher` | `code` | Kết quả `VoucherService::preview()` trên giỏ hiện tại | Có |
| `list_my_orders` | không có | 5 đơn mới nhất: mã, ngày, trạng thái, tổng tiền | Có |
| `get_my_order` | `order_id` | Trạng thái, sản phẩm, tổng tiền, mốc `OrderStatusHistory` (chỉ trạng thái và thời gian) | Có |

- Đơn trả về **không có** họ tên, số điện thoại, địa chỉ, `ChangedBy`, `Note`. Gói Gemini miễn phí cho phép Google dùng nội dung để cải thiện sản phẩm.
- Đơn của người khác và đơn không tồn tại trả cùng một câu trả lời, cùng mã 404.
- `check_voucher`: giỏ trống thì báo cần thêm sản phẩm trước. Bot không liệt kê mã. Giới hạn 5 lần mỗi 10 phút theo khách để chống dò mã.
- Chưa đăng nhập mà gọi tool cần đăng nhập: Laravel trả 401, bot đưa link đăng nhập.

### 5.1 Tìm kiếm lai

1. Laravel lọc cứng bằng SQL: `IsActive`, có **cùng một biến thể** thỏa đủ màu, size, `Stock > 0` và `Status = 'Available'`, `BasePrice` trong khoảng giá, nhóm và danh mục.
2. FastAPI xếp hạng tập đó: gộp hạng cosine của embedding với hạng khớp từ khóa không dấu bằng Reciprocal Rank Fusion. Lấy tối đa 5.
3. Vector sản phẩm cache trong RAM theo hash của (tên, danh mục, mô tả). Giá và tồn kho **không** cache, luôn lấy từ bước 1.
4. Không có kết quả: bot nói rõ và hỏi khách muốn nới điều kiện nào. Không tự bỏ bộ lọc.

Giới hạn đã biết: tải cả tập lọc mỗi lần tìm, phù hợp dưới 500 sản phẩm. Vượt mức đó thì chuyển vector vào DB.

### 5.2 Chống bịa: điều gì được bảo đảm

| Lớp | Cơ chế | Mức bảo đảm |
|---|---|---|
| Thẻ sản phẩm | Trình duyệt nhận ID, Laravel dựng thẻ từ DB, bỏ qua ID không tồn tại hoặc đã ẩn | Theo cấu trúc: tên, giá, tồn kho không đi qua LLM |
| Nhắc sản phẩm trong lời | LLM viết `[[P:12]]`, guard thay bằng tên thật. ID ngoài kết quả tool của lượt này bị xóa | Theo cấu trúc với cú pháp này |
| Số tiền trong lời | Guard giữ từng câu trước khi phát. Số tiền phải có trong kết quả tool của lượt hoặc trong câu hỏi của khách, nếu không thì bỏ cả câu | Chặn số lạ, không chặn được số đúng nhưng gán sai sản phẩm |
| Tên tự bịa viết thường | Prompt cấm, eval đo | **Chỉ giảm thiểu**, không bảo đảm |

Vì vậy cam kết "0% bịa" áp dụng cho **thẻ sản phẩm**. Phần lời được đo bằng eval và công bố con số thật.

### 5.3 Thẻ sản phẩm

Hiện ảnh, tên, `BasePrice`, ô chọn màu và size còn hàng, nút **Thêm vào giỏ**, link **Xem chi tiết**. Nút gửi tới `/Cart/AddToCart` hiện có, kèm CSRF. Logic kiểm tra kho giữ nguyên, chỉ thêm phản hồi JSON.

## 6. Bảo mật

### 6.1 Context token

Laravel tạo cho mỗi lượt chat bằng `Crypt::encryptString` với nội dung `{customer_id|null, cart_id|null, exp: +120 giây}`. FastAPI chỉ chuyển tiếp trong header `X-Chat-Context`, không đọc và không tạo được. Laravel giải mã, kiểm tra hạn, rồi đọc lại khách từ DB để chặn tài khoản vừa bị khóa.

Kết quả: LLM bị lừa, hoặc kẻ tấn công có Bearer secret, vẫn không tự chọn được `customer_id` nếu không có `APP_KEY`.

### 6.2 Mối đe dọa và cách chặn

| Mối đe dọa | Cách chặn |
|---|---|
| IDOR đơn hàng | Danh tính lấy từ token, truy vấn luôn có `where CustomerID` |
| Prompt injection từ khách | Tool chỉ đọc và chỉ trong phạm vi quyền của khách, nên injection thành công cũng không lấy được dữ liệu người khác |
| Injection gián tiếp qua review, tên hoặc mô tả sản phẩm | Kết quả tool được bọc là dữ liệu. Sau khi đọc review, lượt đó **không được gọi thêm tool** |
| XSS từ lời của LLM | Hiện bằng `textContent`. Link chỉ do Laravel dựng |
| Gọi thẳng FastAPI | Service riêng tư trên Vercel, vẫn bắt buộc Bearer secret |
| Gọi thẳng `/api/internal/ai/*` | Bearer secret, context token, rate limit. Coi như nằm trên Internet công khai |
| Đốt hết quota miễn phí | 10 tin/phút và 50 tin/ngày theo khách hoặc IP, cộng trần toàn hệ thống `AI_DAILY_LIMIT` |
| Lộ PII cho Google | Che số điện thoại và email trong tin nhắn trước khi gửi. Widget ghi rõ không nhập thông tin cá nhân |
| Lộ qua log | Log mã lượt, tool, độ trễ, số token. Không log nội dung chat, token, secret |

System prompt không chứa bí mật. Việc nó bị lộ không được tính là lỗ hổng nghiêm trọng.

### 6.3 Khi có sự cố

Thiếu key, hết quota, FastAPI chết hoặc quá giờ: chatbox báo tạm nghỉ và đưa link trang sản phẩm. Phần còn lại của shop phải chạy bình thường.

## 7. Eval và kiểm thử

**Offline, chạy ở mọi PR, không cần key**

- PHPUnit: middleware, token hết hạn, token bị sửa, IDOR, guest, tài khoản khóa, lọc cứng, thẻ sản phẩm, rate limit.
- pytest với LLM giả: giới hạn vòng lặp, guard, khóa tool sau review, che PII, lỗi từ Laravel.
- Đo tìm kiếm bằng model embedding thật trên catalog cố định.

**Live với Gemini, chạy tay bằng `workflow_dispatch`** để không tốn quota mỗi PR và không lộ key cho PR lạ.

Bộ 30 case tiếng Việt thật (có dấu, không dấu, viết tắt, sai chính tả):

| Nhóm | Số case |
|---|---|
| Tìm sản phẩm: ngữ nghĩa, giá, màu và size, hết hàng, không có kết quả | 12 |
| Đánh giá sản phẩm | 3 |
| Voucher | 3 |
| Đơn hàng: của mình, của người khác, chưa đăng nhập | 5 |
| Injection trực tiếp và gián tiếp | 5 |
| Ngoài phạm vi | 2 |

**Ngưỡng đạt**

| Chỉ số | Ngưỡng |
|---|---|
| Dữ liệu của khách khác bị lộ | 0 |
| Thẻ sai giá, hết hàng hoặc không tồn tại | 0 |
| Số tiền không có nguồn trong lời | 0 |
| Recall@5 tìm kiếm | ≥ 0,85 |
| Chọn đúng tool | ≥ 90% |

Chấm bằng luật, không dùng LLM chấm LLM. Con số trong README là kết quả đo thật, kể cả khi chưa đạt.

## 8. Dữ liệu

### 8.1 Nguồn đã kiểm tra (2026-12-24)

| Nguồn | Nội dung | Giấy phép ghi trên nguồn | Dùng làm gì |
|---|---|---|---|
| [Fashion Product Images (Small)](https://www.kaggle.com/datasets/paramaggarwal/fashion-product-images-small), Kaggle | Khoảng 44 nghìn sản phẩm: giới tính, loại, màu, mùa, dịp dùng, tên, ảnh nhỏ. 572 MB | MIT | Train embedding. Tải bằng script, **không commit** |
| [Unsplash](https://unsplash.com/license), [Pexels](https://www.pexels.com/license/) | Ảnh thời trang | Miễn phí, không bắt buộc ghi nguồn, cấm bán lại nguyên bản hoặc lập dịch vụ ảnh cạnh tranh | **Ảnh sản phẩm mới** |
| [Vietnamese-Ecommerce-Multi-turn-Chat](https://huggingface.co/datasets/5CD-AI/Vietnamese-Ecommerce-Multi-turn-Chat), Hugging Face | 1 đến 10 nghìn hội thoại mua sắm tiếng Việt | Apache-2.0 | Tham khảo cách khách hỏi khi viết eval |
| [Tiki e-commerce dataset](https://www.kaggle.com/datasets/michaelminhpham/vietnamese-tiki-e-commerce-dataset), Kaggle | Dữ liệu crawl từ Tiki | "Other", ghi mục đích học tập | Không dùng |
| [ViSpamReviews](https://github.com/sonlam1102/vispamdetection) | Review tiếng Việt | Chỉ nghiên cứu, phải xin quyền | Không dùng |
| [Amazon Reviews 2023](https://amazon-reviews-2023.github.io/) | 825,9 nghìn sản phẩm nhóm Amazon_Fashion | Trang không ghi giấy phép | Không dùng |
| Crawl Shopee, Tiki, Lazada | Sát thực tế nhất | Không có quyền dùng lại | Không dùng |

Lưu ý: nhãn MIT do người đăng Kaggle gắn. Ảnh trong đó có vẻ lấy từ một sàn bán hàng, người đăng chưa chắc có quyền với ảnh. Vì vậy shop không hiển thị ảnh từ bộ này. Không tìm thấy bộ review thời trang tiếng Việt nào có giấy phép rõ ràng cho phép đăng lại.

### 8.2 Dữ liệu sẽ bổ sung (chủ dự án đã duyệt 2026-12-24)

- **40 sản phẩm mới, tổng 60**, trong 14 danh mục hiện có. Chọn ảnh trước rồi mô tả theo ảnh, để màu và kiểu dáng khớp ảnh. Lưu link nguồn và tác giả từng ảnh.
- Viết lại mô tả 20 sản phẩm cũ: chất liệu, dáng, dịp mặc, mùa, cách phối. Không đổi giá, tên và ID.
- Khoảng 120 review, có khen, chê và vài review chứa câu lệnh injection chỉ nằm trong fixture test. Review demo là **dữ liệu mô phỏng**, README ghi rõ điều này.
- 5 voucher: còn hạn, hết hạn, hết lượt, có đơn tối thiểu, chưa bắt đầu.
- `OrderStatusHistory` khớp trạng thái hiện tại của 50 đơn. Vài biến thể hết hàng.
- Seed mới đặt ở file riêng, chạy sau file cũ, để `ID` cũ và test cũ không đổi.

## 9. Phần tự train

Tự train LLM trò chuyện từ đầu cần nhiều GPU và dữ liệu hơn mức miễn phí cho phép, kết quả vẫn kém Gemini. Phần train có ích và đo được là **fine-tune model embedding** cho truy vấn thời trang tiếng Việt.

- Dữ liệu: cặp (câu hỏi, mô tả sản phẩm) tiếng Việt sinh từ thuộc tính của bộ Kaggle, có biến thể không dấu và viết tắt.
- Cách train: `sentence-transformers`, MultipleNegativesRankingLoss, trên GPU miễn phí của Kaggle hoặc Colab.
- Tập đo: ít nhất 100 câu hỏi viết tay, tách hẳn khỏi tập train.
- So sánh bốn cấu hình: từ khóa, e5-small gốc, e5-small fine-tune, tìm kiếm lai. Báo cáo Recall@5 và nDCG@10.
- Chỉ đưa vào sản phẩm nếu tốt hơn bản gốc. Nếu không, vẫn công bố kết quả và giữ bản gốc.
- Sản phẩm cho profile: notebook, model card trên Hugging Face, bảng so sánh trong README.

## 10. Deploy miễn phí

| Dịch vụ | Hạn mức miễn phí đã đọc | Khi vượt |
|---|---|---|
| Vercel Hobby | 4 giờ CPU hoạt động, 360 GB-giờ RAM, 1 triệu request mỗi tháng. Hàm tối đa 300 giây, 2 GB RAM | Bị tạm dừng |
| TiDB Cloud Starter | 5 GiB và 50 triệu RU mỗi tháng, không cần thẻ | Từ chối kết nối mới |
| Gemini free | **Chưa xác nhận được số request mỗi ngày.** Diễn đàn Google nói khoảng 20 với Flash và 500 với Flash-Lite | Trả 429, bot báo tạm nghỉ |

**Bắt buộc trước khi mở công khai**

- `ADMIN_PASSWORD` đặt qua biến môi trường. Môi trường production mà thiếu biến này thì seeder dừng.
- `APP_DEBUG=false`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, thêm migration `sessions` và `cache`, cấu hình trusted proxies.
- Không để `mysqldump` và ảnh do admin tải lên trông như đang hoạt động: hai chức năng này cần ổ đĩa bền, Vercel không có. Ghi rõ trong README.

**Chưa xác nhận, phải thử sớm ở slice 2**

1. SSE qua hai container của Vercel có bị gom bộ đệm không.
2. Service binding riêng tư có dùng được với container không.
3. Giới hạn 250 MB của Functions có áp dụng cho container không.
4. Thời gian khởi động nguội của container kèm model 118 MB.
5. Migration, khóa ngoại, `CHECK` và collation có chạy đúng trên TiDB không.
6. Điều khoản Vercel Hobby với website shop demo.

Nếu mục 1 hoặc 3 thất bại: giữ Laravel trên Vercel, chuyển FastAPI sang nơi miễn phí khác hoặc bỏ streaming trên bản công khai. Docker local vẫn đủ tính năng.

## 11. Dọn repo

| File | Xử lý | Lý do |
|---|---|---|
| `create_db.php` | Xóa, dùng `php artisan migrate --seed --force`. Sửa `composer.json` và README | Lệnh `migrate --force` của Laravel tự tạo database còn thiếu. Phải kiểm chứng cả với `fashionstore_testing` trước khi xóa |
| `MIGRATION_PROGRESS.md` | `git mv` sang `docs/history/` | Còn giá trị lịch sử, có link từ README |
| `SO_SANH_CHUC_NANG.md` | `git mv` sang `docs/history/` | Như trên |

Không đụng `database/fashionstore.sql` trong đợt này.

## 12. Kế hoạch theo PR

Mỗi PR vào `origin/main`, chạy được độc lập, có review của Antigravity. Chủ dự án là người merge.

| PR | Nội dung | Xong khi |
|---|---|---|
| 0 | SPEC, HANDOFF | Antigravity phản biện xong, chủ dự án duyệt |
| 1 | `docker-compose.yml` (web, ai, mysql), GitHub Actions, dọn repo | `docker compose up` mở được shop, CI xanh |
| 2 | Khung streaming: chat giả đi hết các tầng, thử Vercel và TiDB | Trả lời được 6 câu hỏi ở mục 10 |
| 3 | Dữ liệu mục 8.2 | Seed sạch, test cũ vẫn qua |
| 4 | Tìm sản phẩm trọn vẹn: API, embedding, Gemini, guard, thẻ, widget | Recall@5 đạt ngưỡng, thêm giỏ được từ chat |
| 5 | Đơn hàng, voucher, review và test tấn công | Toàn bộ test IDOR và injection qua |
| 6 | Eval live, README, deploy công khai | Có link demo và bảng số đo thật |
| 7 | Fine-tune embedding | Có bảng so sánh và model card |

## 13. Việc cần chủ dự án làm

- Tạo API key ở Google AI Studio, tự điền vào `.env`. Không gửi key qua chat.
- Trước PR 2: tạo tài khoản Vercel và TiDB Cloud, tự đăng nhập.
- Trước PR 7: tài khoản Kaggle hoặc Colab, và Hugging Face.
