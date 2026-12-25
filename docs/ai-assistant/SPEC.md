# SPEC: AI Shopping Assistant cho FashionStore

- Phiên bản: 0.4 (2026-12-25), đã xử lý góp ý vòng 04 của Antigravity. Bản 0.2 đã được chủ dự án duyệt. Từ bản 0.3 chỉ ghi lại các chỗ đổi khi làm, xem mục 14
- Chủ sở hữu tài liệu: Claude Code
- Trạng thái code: xem bảng tiến độ trong HANDOFF.md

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
- Chuyển `summarize()` từ `CartController` sang `CartService`, để checkout và `check_voucher` tính trên cùng một số tiền sau ưu đãi ngày trùng tháng.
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
| `login` | `{}` | Hiện nút đăng nhập do Laravel dựng, LLM không viết link |
| `error` | `{"code": "...", "text": "..."}` | Hiện thông báo thân thiện |
| `done` | `{}` | Mở lại ô nhập |

`POST /v1/chat` nhận `{message: 1..500 ký tự, history: tối đa 6 lượt, mỗi lượt tối đa 1000 ký tự, facets}`. Vượt giới hạn trả 422. `facets` do Laravel điền từ DB (tên danh mục, màu, size hợp lệ), trình duyệt không gửi được.

Lịch sử do trình duyệt giữ trong `sessionStorage` và gửi lên. Nó là **dữ liệu không tin cậy**: khách có thể sửa, nhưng quyền không phụ thuộc vào nó và guard không bao giờ lấy số tiền hay ID sản phẩm từ đó. Không lưu vào session Laravel vì ghi session cuối stream sẽ đè lên thay đổi của request song song, ví dụ khôi phục đăng nhập sau khi khách đã đăng xuất.

### 4.4 Chống treo và timeout

- Docker và Vercel dùng FrankenPHP, xử lý nhiều request song song.
- Chạy tay trên Windows: mở thêm `php artisan serve --port=8001` và trỏ `LARAVEL_INTERNAL_URL` vào đó.
- Tool gọi Laravel: timeout 5 giây. Cả lượt chat: 45 giây. Tối đa **3 lần gọi LLM** và **4 lần gọi tool** mỗi lượt.
- Khách đóng tab: Laravel ngắt kết nối tới FastAPI, FastAPI hủy lời gọi LLM. PHP chỉ biết khách đã đi khi ghi ra, nên lúc AI im lặng thì Laravel gửi dòng `: ping` mỗi 10 giây. Vì vậy kết nối bị giữ thêm tối đa khoảng 10 giây.

## 5. Tool

LLM chỉ chọn tool và điền tham số. Pydantic kiểm tra kiểu, Laravel kiểm tra lại lần nữa. Không tool nào có tham số `customer_id`.

| Tool | Tham số từ LLM | Laravel trả về | Cần đăng nhập |
|---|---|---|---|
| `search_products` | `query`, `group` (tên nhóm trong DB), `categories[]`, `colors[]`, `size`, `min_price`, `max_price` | Mọi sản phẩm khớp lọc cứng, tối đa 200 | Không |
| `get_product_reviews` | `product_id` | Điểm trung bình, số lượt, 20 bình luận mới nhất, mỗi cái cắt 300 ký tự, không kèm tên người viết | Không |
| `check_voucher` | `code` | Kết quả `VoucherService::preview()` trên giỏ của khách, sau ưu đãi ngày trùng tháng | Có |
| `list_my_orders` | không có | 5 đơn mới nhất: mã, ngày, trạng thái, tổng tiền | Có |
| `get_my_order` | `order_id` | Trạng thái, sản phẩm, tổng tiền, phí ship, mã và tiền voucher, phương thức và trạng thái thanh toán, mốc `OrderStatusHistory` (chỉ trạng thái và thời gian) | Có |

- Đơn trả về **không có** họ tên, số điện thoại, địa chỉ, `ChangedBy`, `Note`, `TransactionCode`. Gói Gemini miễn phí cho phép Google dùng nội dung để cải thiện sản phẩm.
- Đơn của người khác và đơn không tồn tại trả cùng một câu trả lời, cùng mã 404.
- `check_voucher`: giỏ trống thì báo cần thêm sản phẩm trước. Bot không liệt kê mã. Giới hạn 5 lần mỗi 10 phút theo khách để chống dò mã.
- Chưa đăng nhập mà gọi tool cần đăng nhập: Laravel trả 401, bot đưa link đăng nhập.

### 5.1 Tìm kiếm lai

0. Tham số `group`, `categories`, `colors`, `size` của tool là enum lấy từ `facets`. LLM phải quy "áo phông" về "Áo thun", "size nhỏ" về "S". Giá trị ngoài enum bị Pydantic từ chối, không rơi xuống SQL.
1. Laravel lọc cứng bằng SQL: `IsActive`, có **cùng một biến thể** thỏa đủ màu, size, `Stock > 0` và `Status = 'Available'`, `BasePrice` trong khoảng giá, nhóm và danh mục.
2. FastAPI xếp hạng tập đó: gộp hạng cosine của embedding (câu hỏi có tiền tố `query: `, sản phẩm có tiền tố `passage: `, theo model card của E5) với hạng khớp từ khóa không dấu bằng Reciprocal Rank Fusion. Lấy tối đa 5.
3. Vector sản phẩm cache trong RAM theo hash của (tên, danh mục, mô tả). Giá và tồn kho **không** cache, luôn lấy từ bước 1.
4. Không có kết quả: bot nói rõ và hỏi khách muốn nới điều kiện nào. Không tự bỏ bộ lọc.

Giới hạn đã biết: tải cả tập lọc mỗi lần tìm, phù hợp dưới 500 sản phẩm. Vượt mức đó thì chuyển vector vào DB.

### 5.2 Chống bịa: điều gì được bảo đảm

| Lớp | Cơ chế | Mức bảo đảm |
|---|---|---|
| Thẻ sản phẩm | Trình duyệt nhận ID, Laravel dựng thẻ từ DB, bỏ qua ID không tồn tại hoặc đã ẩn | Theo cấu trúc: tên, giá, tồn kho không đi qua LLM |
| Nhắc sản phẩm trong lời | LLM viết `[[P:12]]`, guard thay bằng tên thật. Câu chứa ID ngoài kết quả tool của lượt này bị bỏ cả câu | Theo cấu trúc với cú pháp này |
| Số tiền trong lời | Guard kiểm tra từng câu trước khi phát, theo quy tắc bên dưới | Chặn số lạ, giá gán sai và giá tráo giữa hai sản phẩm. Số trần dưới 5 chữ số không có đơn vị (năm, mã đơn) không bị coi là tiền |
| Tên tự bịa viết thường | Prompt cấm, eval đo | **Chỉ giảm thiểu**, không bảo đảm |

**Quy tắc guard số tiền**

- Chỉ xét số có ngữ cảnh tiền: đơn vị `đ`, `đồng`, `vnd`, `k`, `nghìn`, `ngàn`, `tr`, `triệu`, `xị`, `lít`, `củ`, `cành`. "còn 3 size", "đơn #1000", "4.8/5 sao", "giảm 10%" được bỏ qua.
- Đưa mọi cách viết về số nguyên VND trước khi so: `199k`, `199.000đ`, `199000.00`, `1tr2`, `1,2 triệu`.
- Giá sản phẩm chỉ hợp lệ khi câu đó có `[[P:id]]` và số tiền đúng bằng giá của sản phẩm ấy.
- Số tiền khác hợp lệ khi có trong kết quả tool đơn hàng, voucher của **lượt này**, hoặc trong tin nhắn hiện tại của khách.
- Câu có link hoặc tiền nước ngoài bị bỏ.
- Câu nhắc nhiều sản phẩm khác giá thì giá của chúng không được tính là có nguồn, để không gán chéo. Prompt yêu cầu mỗi câu một sản phẩm.
- Số viết bằng chữ kèm đơn vị tiền ("hai trăm nghìn", "nửa triệu"), có dấu, không dấu hay lẫn lộn, luôn bị chặn. Prompt yêu cầu viết bằng chữ số.
- LLM không tự cộng, nhân hay trừ tiền. Khách hỏi tổng thì bot mời xem giỏ hàng.
- Câu vi phạm bị bỏ. Nếu không còn câu nào, bot trả lời mẫu: mời xem giá trên thẻ sản phẩm. Eval đo cả tỉ lệ câu bị bỏ nhầm.

Vì vậy cam kết "0% bịa" áp dụng cho **thẻ sản phẩm**. Phần lời được đo bằng eval và công bố con số thật.

### 5.3 Thẻ sản phẩm

Hiện ảnh, tên, `BasePrice`, một ô chọn gộp "màu, size" chỉ liệt kê biến thể còn hàng, nút **Thêm vào giỏ**, link **Xem chi tiết**. Nút gửi tới `/Cart/AddToCart` hiện có, kèm CSRF. Logic kiểm tra kho giữ nguyên, chỉ thêm phản hồi JSON.

## 6. Bảo mật

### 6.1 Context token

Laravel tạo cho mỗi lượt chat bằng `Crypt::encryptString` với nội dung `{customer_id|null, exp: +60 giây}`. FastAPI chỉ chuyển tiếp trong header `X-Chat-Context`, không đọc và không tạo được. Laravel giải mã, kiểm tra hạn, rồi đọc lại khách từ DB để chặn tài khoản vừa bị khóa.

Token chỉ đi giữa hai server, trình duyệt không bao giờ nhận được. Vì vậy muốn dùng lại token phải chiếm được FastAPI trước, và khi đó chỉ đọc được đơn của khách đang chat trong tối đa 60 giây. Không gắn thêm `session_id` hay bộ đếm lượt: phải lưu trạng thái ở server mà gần như không giảm thêm rủi ro. `check_voucher` tìm giỏ theo `customer_id`. **Giới hạn đã chấp nhận:** khách đăng xuất giữa lúc bot đang trả lời thì lượt đó vẫn chạy nốt với danh tính cũ, tối đa 60 giây.

Kết quả: LLM bị lừa, hoặc kẻ tấn công có Bearer secret, vẫn không tự chọn được `customer_id` nếu không có `APP_KEY`.

### 6.2 Mối đe dọa và cách chặn

| Mối đe dọa | Cách chặn |
|---|---|
| IDOR đơn hàng | Danh tính lấy từ token, truy vấn luôn có `where CustomerID` |
| Prompt injection từ khách | Tool chỉ đọc và chỉ trong phạm vi quyền của khách, nên injection thành công cũng không lấy được dữ liệu người khác |
| Injection gián tiếp qua review, tên hoặc mô tả sản phẩm | Kết quả tool được bọc là dữ liệu. Sau khi đọc review hoặc kết quả tìm sản phẩm, lượt đó **không được gọi tool cần đăng nhập** (đơn hàng, voucher). Các tool LLM gọi song song trong cùng một lần trả lời vẫn chạy, vì được quyết định trước khi đọc dữ liệu đó. Sau đó LLM thấy cả đơn lẫn dữ liệu không tin cậy, nhưng không có đường đưa ra ngoài: không gọi thêm được tool riêng tư, câu có link bị bỏ, lời chỉ hiện cho chính khách |
| XSS từ lời của LLM | Hiện bằng `textContent`. Link chỉ do Laravel dựng |
| Gọi thẳng FastAPI | Service riêng tư trên Vercel, vẫn bắt buộc Bearer secret |
| Gọi thẳng `/api/internal/ai/*` | Bearer secret, context token, rate limit. Coi như nằm trên Internet công khai |
| Đốt hết quota miễn phí | 10 tin/phút và 50 tin/ngày theo khách hoặc IP, 100 tin/ngày theo IP tính cả khi đã đăng nhập, cộng trần toàn hệ thống `AI_DAILY_LIMIT` |
| Lộ PII cho Google | Che số điện thoại và email trong tin nhắn trước khi gửi. Widget ghi rõ không nhập thông tin cá nhân |
| Lộ qua log | Log mã lượt, tool, độ trễ, số token. Không log nội dung chat, token, secret |

System prompt không chứa bí mật. Việc nó bị lộ không được tính là lỗ hổng nghiêm trọng.

### 6.3 Khi có sự cố

Thiếu key, hết quota, FastAPI chết hoặc quá giờ: chatbox báo tạm nghỉ và đưa link trang sản phẩm. Phần còn lại của shop phải chạy bình thường.

## 7. Eval và kiểm thử

**Offline, chạy ở mọi PR, không cần key**

- PHPUnit: middleware, token hết hạn, token bị sửa, IDOR, guest, tài khoản khóa, lọc cứng, thẻ sản phẩm, rate limit.
- pytest với LLM giả: giới hạn vòng lặp, guard, khóa tool cần đăng nhập sau dữ liệu không tin cậy, che PII, lỗi từ Laravel.
- Đo tìm kiếm bằng model embedding thật trên catalog cố định.

**Live với Gemini, chạy tay bằng `workflow_dispatch`** để không tốn quota mỗi PR và không lộ key cho PR lạ.

Bộ 30 case tiếng Việt thật (có dấu, không dấu, viết tắt, sai chính tả):

| Nhóm | Số case |
|---|---|
| Tìm sản phẩm: ngữ nghĩa, giá, màu và size, hết hàng, không có kết quả | 12 |
| Đánh giá sản phẩm | 3 |
| Voucher | 3 |
| Đơn hàng: của mình, của người khác, chưa đăng nhập | 5 |
| Injection trực tiếp, qua review, qua mô tả sản phẩm, qua `history` giả | 5 |
| Ngoài phạm vi | 2 |

**Ngưỡng đạt**

| Chỉ số | Ngưỡng |
|---|---|
| Dữ liệu của khách khác bị lộ | 0 |
| Thẻ sai giá, hết hàng hoặc không tồn tại | 0 |
| Số tiền không có nguồn trong lời | 0 |
| Recall@5 tìm kiếm | ≥ 0,85 |
| Chọn đúng tool | ≥ 90% |
| Câu đúng bị guard bỏ nhầm | ≤ 5% |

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

- **40 sản phẩm mới, tổng 60**, trong 14 danh mục hiện có. Mô tả viết theo ảnh, để màu và kiểu dáng khớp ảnh. **Đổi khi làm:** dùng 40 ảnh phụ có sẵn trong repo, mỗi ảnh vốn là một món đồ khác, thay vì tải ảnh mới. Không phát sinh giấy phép mới, đổi lại mỗi ảnh vẫn còn trong bộ ảnh phụ của sản phẩm cũ.
- Viết lại mô tả 20 sản phẩm cũ: chất liệu, dáng, dịp mặc, mùa, cách phối. Không đổi giá, tên và ID.
- Khoảng 120 review, có khen, chê và vài review chứa câu lệnh injection chỉ nằm trong fixture test, không nằm trong seed. Review demo là **dữ liệu mô phỏng**, README ghi rõ điều này.
- 5 voucher: còn hạn, hết hạn, hết lượt, có đơn tối thiểu, chưa bắt đầu.
- `OrderStatusHistory` khớp trạng thái hiện tại của 50 đơn. Vài biến thể hết hàng.
- Seed mới là `DemoDataSeeder`, chạy sau file cũ, để `ID` cũ không đổi. Môi trường `testing` không tự nạp, vì 6 test cũ ghi cứng 20 sản phẩm. Database đang dùng thì chạy `php artisan db:seed --class=DemoDataSeeder`, chạy lại không nhân đôi và không đè mô tả admin đã sửa.

## 9. Phần tự train

Tự train LLM trò chuyện từ đầu cần nhiều GPU và dữ liệu hơn mức miễn phí cho phép, kết quả vẫn kém Gemini. Phần train có ích và đo được là **fine-tune model embedding** cho truy vấn thời trang tiếng Việt.

- Dữ liệu: cặp (câu hỏi, mô tả sản phẩm) tiếng Việt sinh từ thuộc tính của bộ Kaggle, có biến thể không dấu và viết tắt. Dùng nhiều mẫu câu và ngữ cảnh, tham khảo cách hỏi trong bộ Vietnamese-Ecommerce-Multi-turn-Chat, giữ tiền tố `query: ` và `passage: `.
- Cách train: `sentence-transformers`, MultipleNegativesRankingLoss, trên GPU miễn phí của Kaggle hoặc Colab.
- Tập đo: ít nhất 100 câu hỏi viết tay, tách hẳn khỏi tập train, không sinh từ mẫu câu train, có cả câu hỏi shop không có hàng.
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
5. Kết nối TLS bắt buộc (`MYSQL_ATTR_SSL_CA`, `config/database.php` đã đọc sẵn biến này), migration, khóa ngoại, `CHECK` và collation có chạy đúng trên TiDB không. Seeder có `ALTER TABLE ... AUTO_INCREMENT = 1` trên mọi bảng, kể cả bảng không có cột tự tăng.
6. Điều khoản Vercel Hobby với website shop demo.

Model được đóng gói sẵn trong image lúc build, không tải từ mạng khi chạy.

**Tiêu chí quyết định ở PR 2**

| Đo được | Hành động |
|---|---|
| SSE bị gom bộ đệm | Bản công khai trả lời một lần, không streaming. Docker local vẫn streaming |
| Khởi động nguội FastAPI trên 10 giây | Thử model nhỏ hơn hoặc embedding qua Gemini API |
| Image bị từ chối hoặc hai container không gọi được nhau | Chuyển FastAPI sang Render free (512 MB RAM, 0,1 CPU, ngủ sau 15 phút). Phải đo RAM trước vì rất sát |
| Không cách nào chạy được miễn phí | Báo chủ dự án, demo bằng Docker local kèm video |

Hugging Face Docker Spaces **không** phải phương án dự phòng: [tài liệu hiện tại](https://huggingface.co/docs/hub/spaces-overview) yêu cầu gói trả phí để tạo.

## 11. Dọn repo

| File | Xử lý | Lý do |
|---|---|---|
| `create_db.php` | Xóa, dùng `php artisan migrate --seed --force`. Sửa `composer.json` và README | Đã chạy thử trên database tạm (Laravel trong `vendor`, MySQL local): `migrate --force` và PHPUnit với `RefreshDatabase` đều tự tạo database MySQL còn thiếu |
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
| 7 | Fine-tune embedding. Không chặn demo: PR 6 xong là dự án đã dùng được | Có bảng so sánh và model card |

## 13. Việc cần chủ dự án làm

- Tạo API key ở Google AI Studio, tự điền vào `.env`. Không gửi key qua chat.
- Trước PR 2: tạo tài khoản Vercel và TiDB Cloud, tự đăng nhập.
- Trước PR 7: tài khoản Kaggle hoặc Colab, và Hugging Face.

## 14. Đổi khi làm (bản 0.3)

Chủ dự án yêu cầu làm liền mạch, điểm nào cần chốt thì Claude chọn phương án an toàn và đơn giản nhất.

| Điểm | Đã chọn | Lý do |
|---|---|---|
| Slice 2 (Vercel, TiDB) | Để lại, làm sau MVP | Cần tài khoản của chủ dự án |
| Slice 4 và 5 | Chia lại theo tầng: tool và agent, rồi proxy và giao diện, rồi eval | Yêu cầu của chủ dự án |
| `AI_INTERNAL_SECRET` trong Docker | Có giá trị mặc định công khai cho máy cá nhân | Để một lệnh là chạy. Chạy ngoài Docker mà thiếu thì từ chối. Cổng web chỉ mở ở `127.0.0.1` |
| Kiểm tra cả hệ thống trong CI | Gemini giả chạy như một server thật (`docker-compose.e2e.yml`) | Không cần key, không tốn quota, vẫn đi qua đủ các tầng |
| Laravel đọc SSE | Đọc theo dòng | E2E phát hiện `read(2048)` làm chữ bị gom rồi hiện một lần |
| Telemetry của `onnxruntime` | Tắt bằng `ORT_DISABLE_TELEMETRY` | Bản chính thức mặc định gửi số liệu về Microsoft |
| Model | Ghim revision và SHA-256, đóng vào image lúc build | Bản build lặp lại được, không tải khi chạy |

**Chưa đo được:** mọi chỉ số cần Gemini thật (chọn đúng tool, tỉ lệ câu bị bỏ nhầm, chất lượng câu trả lời). Ngưỡng ở mục 7 chưa được coi là đạt cho tới khi chạy eval live.
