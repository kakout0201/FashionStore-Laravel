"""Đi hết đường trình duyệt -> Laravel -> FastAPI -> Gemini giả -> Laravel. Chỉ dùng thư viện chuẩn."""

import http.cookiejar
import json
import re
import socket
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request

BASE = "http://localhost:8080"


class Browser:
    def __init__(self):
        self.cookies = http.cookiejar.CookieJar()
        self.open = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies)).open

    def get(self, path: str) -> str:
        return self.open(BASE + path, timeout=30).read().decode()

    def csrf(self) -> str:
        return re.search(r'name="csrf-token" content="([^"]+)"', self.get("/Product/Index"))[1]

    def chat(self, message: str) -> tuple[list[tuple[str, dict]], list[float]]:
        headers = {"Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": self.csrf()}
        request = urllib.request.Request(BASE + "/Chat/Stream", json.dumps({"message": message}).encode(), headers)
        events, times = [], []
        with self.open(request, timeout=60) as response:
            for line in response:
                line = line.decode().strip()
                if line.startswith("event: "):
                    name = line[7:]
                elif line.startswith("data: "):
                    events.append((name, json.loads(line[6:])))
                    times.append(time.monotonic())
        return events, times


def text_of(events) -> str:
    return "".join(data["text"] for name, data in events if name == "delta")


guest = Browser()
events, times = guest.chat("áo khoác chống nước đi phượt")
print(events)
assert events[-1][0] == "done" and "Áo Khoác Dù Nam giá 599.000đ" in text_of(events)
assert "1.000đ" not in text_of(events).split() and "999999" not in text_of(events), "guard để lọt lời bịa"
assert times[-1] - times[0] > 0.5, "SSE bị gom bộ đệm"
ids = dict(events)["products"]["ids"]
cards = guest.get("/Chat/Products?ids=" + ",".join(map(str, ids)))
assert "Áo Khoác Dù Nam" in cards and "599.000đ" in cards

events, _ = guest.chat("đơn hàng của tôi")
assert ("login", {}) in events

member = Browser()
token = member.csrf()
member.open(BASE + "/Account/Login", urllib.parse.urlencode({"_token": token, "UserName": "nguyenvana", "Password": "123456"}).encode())
events, _ = member.chat("đơn hàng của tôi")
shown = set(re.findall(r"#(\d+)", text_of(events)))
own = set(re.findall(r"#0*(\d+)", member.get("/Order/Index")))
print(text_of(events))
assert shown and shown <= own, (shown, own)

for path in ["/api/internal/ai/list_my_orders"]:
    try:
        urllib.request.urlopen(urllib.request.Request(BASE + path, b"{}", {"Authorization": "Bearer sai", "Accept": "application/json"}))
        raise SystemExit("API nội bộ mở cho người ngoài")
    except urllib.error.HTTPError as e:
        assert e.code == 403

# Khách đóng tab lúc Gemini chưa trả lời: lượt chat phải bị hủy ngay, không giữ kết nối tới khi hết giờ.
quitter = socket.create_connection(("localhost", 8080))
body = json.dumps({"message": "trả lời chậm"})
cookies = "; ".join(f"{c.name}={c.value}" for c in guest.cookies)
quitter.sendall((f"POST /Chat/Stream HTTP/1.1\r\nHost: localhost:8080\r\nContent-Type: application/json\r\nAccept: application/json\r\n"
                 f"X-CSRF-TOKEN: {guest.csrf()}\r\nCookie: {cookies}\r\nContent-Length: {len(body)}\r\n\r\n{body}").encode())
time.sleep(2)
quitter.close()
for _ in range(22):
    time.sleep(1)
    if "outcome=cancelled" in subprocess.run(["docker", "compose", "logs", "ai"], capture_output=True, encoding="utf-8").stdout:
        break
else:
    raise SystemExit("Khách bỏ đi mà lượt chat vẫn chạy")

subprocess.run(["docker", "compose", "stop", "ai"], check=True, capture_output=True)
try:
    events, _ = guest.chat("áo thun")
    assert [name for name, _ in events] == ["error"] and "tạm nghỉ" in events[0][1]["text"]
    assert "Áo Thun Nam Basic" in guest.get("/Product/Details/1")
finally:
    subprocess.run(["docker", "compose", "start", "ai"], check=True, capture_output=True)
print("E2E đạt")
