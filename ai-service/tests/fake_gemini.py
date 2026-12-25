"""Gemini giả chạy như một server thật, để thử cả hệ thống trong Docker và CI mà không cần key, không tốn quota."""

import asyncio
import json
import re

from fastapi import FastAPI, Request
from fastapi.responses import StreamingResponse

app = FastAPI()


def decide(contents: list[dict]) -> list[dict]:
    last = contents[-1]["parts"]
    if "functionResponse" in last[0]:
        result = last[0]["functionResponse"]["response"]["result"]
        if "error" in result:
            return [{"text": result["error"]}]
        if "orders" in result:
            return [{"text": f"Đơn #{o['order_id']} {o['status']}, tổng {o['total']}. "} for o in result["orders"]] or [{"text": "Bạn chưa có đơn nào."}]
        found = result.get("du_lieu") or []
        return [{"text": f"{p['ma']} giá {p['price']}. "} for p in found[:3]] + [{"text": "Riêng [[P:999999]] chỉ 1.000đ."}] if found else [{"text": "Shop chưa có món này."}]
    message = last[0]["text"]
    if re.search("đơn", message):
        return [{"functionCall": {"name": "list_my_orders", "args": {}}}]
    return [{"functionCall": {"name": "search_products", "args": {"query": message}}}]


@app.post("/v1beta/models/{model}")
async def generate(request: Request) -> StreamingResponse:
    contents = (await request.json())["contents"]
    if "chậm" in contents[-1]["parts"][0].get("text", ""):
        await asyncio.sleep(25)
    parts = decide(contents)

    async def events():
        for part in parts:
            yield f"data: {json.dumps({'candidates': [{'content': {'role': 'model', 'parts': [part]}}]})}\r\n\r\n"
            await asyncio.sleep(0.3)

    return StreamingResponse(events(), media_type="text/event-stream")
