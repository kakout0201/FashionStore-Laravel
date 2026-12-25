import pytest

from app.guard import Guard, amounts, mask_pii

TEE = {"id": 1, "name": "Áo Thun Nam Basic", "price": 199000}
COAT = {"id": 3, "name": "Áo Khoác Dù Nam", "price": 599000}


@pytest.mark.parametrize("text, expected", [
    ("199k", 199_000), ("199.000đ", 199_000), ("199,000 VND", 199_000), ("199000.00 đồng", 199_000), ("199000", 199_000),
    ("giá 199.000 thôi", 199_000), ("1tr2", 1_200_000), ("1,2 triệu", 1_200_000), ("1 triệu 250 nghìn", 1_250_000),
    ("1 triệu rưỡi", 1_500_000), ("5 xị", 500_000), ("2 củ", 2_000_000), ("300 cành", 300_000), ("500 nghin", 500_000), ("１９９k", 199_000),
])
def test_money_formats(text, expected):
    assert amounts(text) == {expected}


@pytest.mark.parametrize("text", ["còn 3 size", "đơn #1000", "đơn #100000", "4.8/5 sao", "giảm 10%", "3 đơn hàng", "2 kiểu", "5 trong 10 người", "ngày 13/09/2026"])
def test_not_money(text):
    assert amounts(text) == set()


def say(text, message="", products=(TEE, COAT), allow=None):
    guard = Guard(message)
    guard.add_products(list(products))
    if allow:
        guard.allow(allow)
    return guard.feed(text) + guard.flush(), guard


def test_marker_becomes_the_real_name():
    text, guard = say("Bạn thử [[P:1]] giá 199.000đ nhé.")
    assert text == "Bạn thử Áo Thun Nam Basic giá 199.000đ nhé."
    assert guard.mentioned == [1]


@pytest.mark.parametrize("bad", [
    "[[P:1]] giá 99.000đ.",            # giá bịa
    "[[P:1]] giá 599.000đ.",           # giá của sản phẩm khác
    "Áo này giá 199.000đ.",            # có giá mà không nói sản phẩm nào
    "[[P:1]] giá 99.000 thôi.",        # bỏ đơn vị tiền
    "[[P:1]] chỉ hai trăm nghìn.",     # viết bằng chữ
    "[[P:1]] chỉ nửa triệu.",
    "[[P:1]] giá 99\u200b.000đ.",      # ký tự ẩn
    "[[P:1]] chỉ hai tram nghin.",     # viết bằng chữ, không dấu
    "[[P:1]] tầm mot trieu dong.",
    "[[P:1]] chỉ hai trăm nghin.",     # lẫn có dấu và không dấu
    "[[P:1]] chỉ hai tram nghìn.",
    "[[P:1]] chỉ hai lít.",
    "[[P:1]] giá 1 lít.",
    "[[P:1]] và [[P:2]] giá lần lượt 599.000đ và 199.000đ.",  # tráo giá
    "[[P:1]] giá $8.",
    "Mời xem [[P:777]].",              # sản phẩm không có trong kết quả
    "Mời xem [[P:x]].",
    "Đăng nhập tại https://xau.example nhé.",
])
def test_unsupported_sentences_are_dropped(bad):
    text, guard = say(f"Chào bạn. {bad} Hẹn gặp lại!")
    assert text == "Chào bạn. Hẹn gặp lại!"
    assert guard.dropped == 1


@pytest.mark.parametrize("fine", [
    "Shop có hai dòng sản phẩm.",
    "Áo khoác nam đông xuân rất ấm.",
    "Áo nam đồng giá.",
    "Shop nhận may đồng phục.",
    "Quần nam cũ hơn.",
])
def test_words_that_only_look_like_money_are_kept(fine):
    assert say(fine)[1].dropped == 0


def test_amounts_from_customer_and_private_tools_are_allowed():
    assert say("Dưới 500k có [[P:1]] giá 199.000đ.", message="áo dưới 500k")[1].dropped == 0
    order = {"order_id": 70000, "total": 648000, "items": [{"unit_price": 199000, "quantity": 20000}], "message": "Đơn tối thiểu 500.000đ"}
    assert say("Đơn #70000 tổng 648.000đ.", allow=order)[1].dropped == 0
    assert say("Đơn hàng tối thiểu 500.000đ.", allow=order)[1].dropped == 0
    assert say("Đơn này 70.000đ.", allow=order)[1].dropped == 1
    assert say("Bạn trả 20.000đ.", allow=order)[1].dropped == 1


@pytest.mark.parametrize("size", [1, 3, 7])
def test_streaming_in_small_pieces_gives_the_same_result(size):
    text = "Chào bạn! [[P:1]] giá 199.000đ. [[P:3]] giá 1.000đ.\nCòn 1.2 triệu thì sao? Hết."
    guard = Guard("")
    guard.add_products([TEE, COAT])
    out = "".join(guard.feed(text[i:i + size]) for i in range(0, len(text), size)) + guard.flush()
    assert out.split() == "Chào bạn! Áo Thun Nam Basic giá 199.000đ. Hết.".split()
    assert guard.dropped == 2


def test_mask_pii():
    masked = mask_pii("Gọi 0912 345 678 hoặc +84912345678, mail a.b@shop.vn, đơn 1000, dưới 500000")
    assert masked == "Gọi [số điện thoại] hoặc [số điện thoại], mail [email], đơn 1000, dưới 500000"
