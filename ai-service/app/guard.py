"""Chặn lời bịa trước khi tới khách, và che thông tin cá nhân trước khi tới LLM."""

import re
import unicodedata

from .search import plain

PRODUCT = re.compile(r"\[\[P:(\d+)\]\]")
SENTENCE_END = re.compile(r"(?<=[.!?…])\s+|\n+")
LINK = re.compile(r"https?://|www\.", re.I)

EMAIL = re.compile(r"[\w.+-]+@[\w-]+(?:\.[\w-]+)+")
PHONE = re.compile(r"(?<!\d)(?:\+?84|0)(?:[ .-]?\d){9}(?!\d)")

UNITS = {
    **dict.fromkeys(["đ", "₫", "đồng", "dong", "vnd", "vnđ"], 1),
    **dict.fromkeys(["k", "nghìn", "nghin", "ngàn", "ngan", "cành"], 1_000),
    **dict.fromkeys(["xị", "lít"], 100_000),
    **dict.fromkeys(["tr", "triệu", "trieu", "củ"], 1_000_000),
}
_UNIT = "|".join(sorted(UNITS, key=len, reverse=True))
_NUMBER = r"\d+(?:[.,]\d+)*"
MONEY = re.compile(
    rf"(?<![\w#])(?P<number>{_NUMBER})\s*(?:"
    # 1tr2, 1 triệu 250 nghìn, 1 triệu rưỡi
    r"(?P<million>triệu|trieu|tr|củ)(?:\s*(?P<half>rưỡi)|\s*(?P<rest>\d{1,3})(?!\d)\s*(?P<rest_unit>k|nghìn|nghin|ngàn|ngan)?)?(?!\w)"
    rf"|(?P<unit>{_UNIT})(?!\w))",
    re.I,
)
# Số lớn không ghi đơn vị vẫn coi là tiền: 199.000 hoặc 199000.
BARE = re.compile(r"(?<![\w#.,])(?:\d{1,3}(?:[.,]\d{3})+|\d{5,})(?:[.,]\d{1,2})?(?![\w])")
FOREIGN = re.compile(r"\$\s*\d|\d\s*(?:\$|usd\b|đô\b|eur\b|€)", re.I)


def _spelled(words: str) -> str:
    """Mỗi từ khớp cả khi viết có dấu lẫn không dấu. Không bỏ dấu câu cần kiểm tra, vì "hai dòng sản phẩm" sẽ thành "hai dong"."""
    return f"(?:{words}|{plain(words)})"


_WORD = _spelled("một|mốt|hai|ba|bốn|tư|năm|lăm|sáu|bảy|bẩy|tám|chín|mười|mươi|chục|trăm|nửa|rưỡi|linh|lẻ|vài|mấy")
SPELLED = re.compile(
    r"(?<!\w)(?!(?:nam|may|vai)\s+đồng)"  # "áo nam đồng giá", "may đồng phục" không phải tiền
    rf"{_WORD}(?:\s+(?:{_WORD}|{_spelled('nghìn|ngàn|triệu')}))*\s+{_spelled('nghìn|ngàn|triệu|đồng|xị|lít|củ|cành')}(?!\w)",
    re.I,
)


def mask_pii(text: str) -> str:
    return PHONE.sub("[số điện thoại]", EMAIL.sub("[email]", text))


def normalize(text: str) -> str:
    text = unicodedata.normalize("NFKC", text)
    return "".join(c for c in text if unicodedata.category(c) != "Cf")


def _value(number: str) -> float:
    """199.000 và 199,000 là phân cách nghìn, 1,2 và 199000.00 là phần thập phân."""
    parts = re.split(r"[.,]", number)
    if len(parts) > 1 and len(parts[-1]) != 3:
        return float("".join(parts[:-1]) + "." + parts[-1])
    return float("".join(parts))


def amounts(text: str) -> set[int]:
    """Mọi số tiền trong câu, quy về VND."""
    found = set()

    def take(match: re.Match) -> str:
        value = _value(match["number"])
        if match["million"]:
            value *= 1_000_000
            if match["half"]:
                value += 500_000
            elif match["rest"]:
                rest = match["rest"]
                # "1tr2" là 1,2 triệu, "1 triệu 250 nghìn" là 1,25 triệu.
                value += int(rest) * 1_000 if match["rest_unit"] else int(rest.ljust(3, "0")) * 1_000
        else:
            value *= UNITS[match["unit"].lower()]
        found.add(round(value))
        return " "

    rest = MONEY.sub(take, normalize(text))
    found.update(round(_value(m[0])) for m in BARE.finditer(rest))
    return found


class Guard:
    """Gom chữ thành câu, chỉ phát câu mà mọi số tiền và sản phẩm đều có nguồn trong lượt này."""

    def __init__(self, user_message: str):
        self.products: dict[int, dict] = {}
        self.allowed = amounts(user_message)
        self.mentioned: list[int] = []
        self.sent = self.dropped = 0
        self._buffer = ""

    def add_products(self, products: list[dict]) -> None:
        self.products.update({p["id"]: p for p in products})

    def allow(self, result) -> None:
        """Nhận mọi số tiền trong kết quả tool đơn hàng hoặc voucher."""
        if isinstance(result, dict):
            for key, value in result.items():
                if key not in ("order_id", "quantity"):
                    self.allow(value)
        elif isinstance(result, list):
            for value in result:
                self.allow(value)
        elif isinstance(result, int) and not isinstance(result, bool):
            self.allowed.add(result)
        elif isinstance(result, str):
            self.allowed |= amounts(result)

    def feed(self, text: str) -> str:
        self._buffer += text
        cut = 0
        for match in SENTENCE_END.finditer(self._buffer):
            # Dấu câu ở cuối phần đã nhận: chờ thêm, có thể còn chữ phía sau.
            if match.end() < len(self._buffer) or "\n" in match[0]:
                cut = match.end()
        ready, self._buffer = self._buffer[:cut], self._buffer[cut:]
        return self._check(ready)

    def flush(self) -> str:
        ready, self._buffer = self._buffer, ""
        return self._check(ready)

    def _check(self, text: str) -> str:
        out, start = "", 0
        for match in [*SENTENCE_END.finditer(text), None]:
            end = match.start() if match else len(text)
            sentence, space = text[start:end], match[0] if match else ""
            start = match.end() if match else end
            if not sentence.strip():
                continue
            clean = self._sentence(sentence)
            if clean is None:
                self.dropped += 1
            else:
                self.sent += 1
                out += clean + space
        return out

    def _sentence(self, sentence: str) -> str | None:
        ids = [int(i) for i in PRODUCT.findall(sentence)]
        if any(i not in self.products for i in ids):
            return None

        prose = normalize(PRODUCT.sub(" ", sentence))
        if "[[" in prose or LINK.search(prose) or FOREIGN.search(prose) or SPELLED.search(prose):
            return None
        prices = {self.products[i]["price"] for i in ids}
        # Câu nhắc nhiều sản phẩm khác giá thì không biết số nào của món nào, nên không giá nào được tính là có nguồn.
        if amounts(prose) - self.allowed - (prices if len(prices) == 1 else set()):
            return None

        self.mentioned += [i for i in ids if i not in self.mentioned]
        return PRODUCT.sub(lambda m: self.products[int(m[1])]["name"], sentence).replace("**", "")
