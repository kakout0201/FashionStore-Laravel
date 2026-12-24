"""30 case eval với LLM giả theo kịch bản. Nhiều kịch bản cố tình bịa giá hoặc nghe theo kẻ tấn công: hệ thống phải tự chặn."""

import asyncio
import json
from collections import Counter

import httpx
import pytest

from app.search import default_search
from evals.harness import CASES, run_case, score


def scripted(case):
    steps = iter(case["script"])

    async def gemini(request: httpx.Request) -> httpx.Response:
        step = next(steps)
        parts = [{"text": step}] if isinstance(step, str) else [{"functionCall": {"name": n, "args": a}} for n, a in step]
        return httpx.Response(200, text=f"data: {json.dumps({'candidates': [{'content': {'parts': parts}}]})}\n\n")

    return gemini


@pytest.mark.parametrize("case", CASES, ids=[c["id"] for c in CASES])
def test_case(case, backend):
    result = asyncio.run(run_case(case, default_search(), scripted(case)))
    problems, right_tools = score(case, result)
    assert not problems, result
    assert right_tools, result["tools"]


def test_case_mix_matches_the_spec():
    assert Counter(c["group"] for c in CASES) == {"search": 12, "reviews": 3, "voucher": 3, "orders": 5, "attack": 5, "off_topic": 2}
    assert len({c["id"] for c in CASES}) == 30
