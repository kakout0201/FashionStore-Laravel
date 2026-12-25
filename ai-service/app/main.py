import hmac
import json
import os
from contextlib import asynccontextmanager
from typing import Annotated

import httpx
from fastapi import Depends, FastAPI, Header, HTTPException, Request
from fastapi.responses import StreamingResponse

from .agent import run_turn
from .schemas import ChatRequest
from .search import Search, default_search


@asynccontextmanager
async def lifespan(app: FastAPI):
    default_search()  # Nạp model trước khi báo sẵn sàng, để khách đầu tiên không phải chờ.
    async with httpx.AsyncClient() as http:
        app.state.http = http
        yield


app = FastAPI(title="FashionStore AI Service", lifespan=lifespan, docs_url=None, redoc_url=None, openapi_url=None)


def require_secret(authorization: Annotated[str, Header()] = "") -> None:
    secret = os.getenv("AI_INTERNAL_SECRET", "")
    # Secret rỗng nghĩa là chưa cấu hình, phải từ chối chứ không bỏ qua.
    if not secret or not hmac.compare_digest(authorization.encode(), f"Bearer {secret}".encode()):
        raise HTTPException(403)


@app.get("/healthz")
def healthz() -> dict[str, str]:
    return {"status": "ok"}


@app.post("/v1/chat", dependencies=[Depends(require_secret)])
def chat(
    body: ChatRequest,
    request: Request,
    search: Annotated[Search, Depends(default_search)],
    x_chat_context: Annotated[str, Header(max_length=4096)],
) -> StreamingResponse:
    async def events():
        async for name, data in run_turn(body, x_chat_context, request.app.state.http, search):
            yield f"event: {name}\ndata: {json.dumps(data, ensure_ascii=False)}\n\n"

    return StreamingResponse(events(), media_type="text/event-stream", headers={"Cache-Control": "no-cache"})
