import asyncio
import json

import httpx
import numpy as np
import pytest

from app.agent import run_turn
from app.schemas import ChatRequest
from app.search import Search

FACETS = {
    "groups": ["Thời trang Nam", "Thời trang Nữ"],
    "categories": ["Áo thun Nam", "Áo khoác Nam", "Áo thun Nữ"],
    "colors": ["Đen", "Trắng"],
    "sizes": ["S", "M", "L"],
}
TEE = {"id": 1, "name": "Áo Thun Nam Basic", "category": "Áo thun Nam", "description": "Cotton", "price": 199000,
       "colors": ["Đen"], "sizes": ["M"], "rating": 4.5, "reviews_count": 2}


def call(name, **args):
    return {"functionCall": {"name": name, "args": args}, "thoughtSignature": "sig-" + name}


class Backend:
    """Đóng vai cả Gemini (theo kịch bản) lẫn Laravel, ở mức HTTP."""

    def __init__(self):
        self.replies, self.llm_requests, self.tool_requests = [], [], []
        self.tools = {"search_products": (200, {"products": [TEE]})}
        self.llm_status, self.llm_delay = 200, 0

    async def __call__(self, request: httpx.Request) -> httpx.Response:
        body = json.loads(request.content)
        if request.url.host == "gemini.test":
            self.llm_requests.append((request, body))
            await asyncio.sleep(self.llm_delay)
            if self.llm_status != 200:
                return httpx.Response(self.llm_status, json={"error": {"message": "key AIza-bi-mat"}})
            parts = self.replies.pop(0)
            parts = [{"text": parts}] if isinstance(parts, str) else parts
            chunks = [{"candidates": [{"content": {"parts": [p]}}], "usageMetadata": {"totalTokenCount": 10}} for p in parts]
            return httpx.Response(200, text="".join(f"data: {json.dumps(c)}\r\n\r\n" for c in chunks))
        name = request.url.path.rsplit("/", 1)[1]
        self.tool_requests.append((name, body, request))
        result = self.tools[name]
        if isinstance(result, Exception):
            raise result
        return httpx.Response(result[0], json=result[1])

    def ask(self, message="áo thun", **fields) -> list[tuple[str, dict]]:
        async def go():
            async with httpx.AsyncClient(transport=httpx.MockTransport(self)) as http:
                search = Search(lambda texts: np.ones((len(texts), 2)))
                request = ChatRequest(message=message, facets=FACETS, **fields)
                return [event async for event in run_turn(request, "context-token", http, search)]

        return asyncio.run(go())

    def sent_to_llm(self) -> str:
        return json.dumps([body["contents"] for _, body in self.llm_requests], ensure_ascii=False)


def text_of(events) -> str:
    return "".join(data["text"] for name, data in events if name == "delta")


@pytest.fixture
def backend(monkeypatch):
    monkeypatch.setenv("GEMINI_API_KEY", "test-key")
    monkeypatch.setenv("GEMINI_BASE_URL", "http://gemini.test")
    monkeypatch.setenv("LARAVEL_INTERNAL_URL", "http://laravel.test")
    monkeypatch.setenv("AI_INTERNAL_SECRET", "secret")
    return Backend()
