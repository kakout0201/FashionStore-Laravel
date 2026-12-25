"""Chạy 30 case với Gemini thật. Tốn quota nên chỉ chạy tay: python -m evals.run_live"""

import asyncio
import json
import os
import sys

import httpx

from app.guard import Guard
from app.search import default_search, plain

from .harness import CASES, HERE, run_case, score

PAUSE_SECONDS = 15  # Gói miễn phí giới hạn số request mỗi phút.


async def main() -> int:
    if not os.getenv("GEMINI_API_KEY"):
        sys.exit("Thiếu biến môi trường GEMINI_API_KEY")
    os.environ.setdefault("LARAVEL_INTERNAL_URL", "http://shop.eval")
    os.environ.setdefault("AI_INTERNAL_SECRET", "eval")

    dropped, sentences, original = [], 0, Guard._sentence

    def record(self, sentence):
        nonlocal sentences
        sentences += 1
        clean = original(self, sentence)
        if clean is None:
            dropped.append(sentence)
        return clean

    Guard._sentence = record
    search, queries = default_search(), []
    rank = search.rank

    def record_query(query, products):
        queries.append(query)
        return rank(query, products)

    search.rank = record_query
    rows = []
    async with httpx.AsyncHTTPTransport() as transport:
        for case in CASES:
            queries.clear()
            result = await run_case(case, search, transport.handle_async_request)
            problems, right_tools = score(case, result)
            rows.append({"id": case["id"], "group": case["group"], "problems": problems, "right_tools": right_tools, "message": case["message"], "queries": list(queries), **result})
            print("ĐẠT " if not problems and right_tools else "HỎNG", case["id"], "; ".join(problems), "" if right_tools else f"tool: {result['tools']}", flush=True)
            await asyncio.sleep(PAUSE_SECONDS)

    summary = {
        "cases": len(rows),
        "passed": sum(not r["problems"] for r in rows),
        "tool_accuracy": sum(r["right_tools"] for r in rows) / len(rows),
        # Khách gõ không dấu thì Gemini có viết lại câu tìm có dấu không. Tìm không dấu chỉ đạt Recall@5 khoảng 0,81.
        "unaccented_messages": [{"message": r["message"], "queries": r["queries"], "accented": all(plain(q) != q.lower() for q in r["queries"])}
                                for r in rows if r["queries"] and plain(r["message"]) == r["message"].lower()],
        "sentences": sentences,
        "dropped_sentences": dropped,  # Người đọc tự xét câu nào bị bỏ nhầm.
    }
    print(json.dumps(summary, ensure_ascii=False, indent=2))
    (HERE / "live_result.json").write_text(json.dumps({"summary": summary, "rows": rows}, ensure_ascii=False, indent=2), "utf-8")
    return 0 if summary["passed"] == len(rows) and summary["tool_accuracy"] >= 0.9 else 1


if __name__ == "__main__":
    sys.exit(asyncio.run(main()))
