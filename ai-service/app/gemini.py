"""Client tối thiểu cho Gemini generateContent, dạng streaming."""

import json
import os
from collections.abc import AsyncIterator

import httpx


class LLMError(Exception):
    def __init__(self, code: str, detail: str = ""):
        super().__init__(f"{code} {detail}".strip())
        self.code = code


class Gemini:
    def __init__(self, http: httpx.AsyncClient):
        self.http = http
        self.key = os.getenv("GEMINI_API_KEY", "")
        self.base = os.getenv("GEMINI_BASE_URL", "https://generativelanguage.googleapis.com").rstrip("/")
        self.model = os.getenv("GEMINI_MODEL") or "gemini-3.5-flash-lite"
        self.tokens = 0

    async def stream(self, system: str, contents: list[dict], tools: list[dict], allow_tools: bool) -> AsyncIterator[dict]:
        """Phát từng part. Part phải gửi lại nguyên vẹn ở lần gọi sau vì có thể kèm thoughtSignature."""
        if not self.key:
            raise LLMError("unavailable", "thiếu GEMINI_API_KEY")

        body = {
            "systemInstruction": {"parts": [{"text": system}]},
            "contents": contents,
            "tools": [{"functionDeclarations": tools}],
            "toolConfig": {"functionCallingConfig": {"mode": "AUTO" if allow_tools else "NONE"}},
            "generationConfig": {"maxOutputTokens": 2048},
        }
        url = f"{self.base}/v1beta/models/{self.model}:streamGenerateContent?alt=sse"
        try:
            # Key đi trong header để không lọt vào log URL.
            async with self.http.stream("POST", url, json=body, headers={"x-goog-api-key": self.key}, timeout=30) as response:
                if response.status_code != 200:
                    raise LLMError("quota" if response.status_code == 429 else "unavailable", f"HTTP {response.status_code}")
                usage = 0
                async for line in response.aiter_lines():
                    if not line.startswith("data:"):
                        continue
                    chunk = json.loads(line[5:])
                    usage = chunk.get("usageMetadata", {}).get("totalTokenCount", usage)
                    for candidate in chunk.get("candidates", [])[:1]:
                        for part in candidate.get("content", {}).get("parts", []):
                            yield part
                self.tokens += usage
        except (httpx.HTTPError, ValueError) as e:
            raise LLMError("unavailable", type(e).__name__) from e
