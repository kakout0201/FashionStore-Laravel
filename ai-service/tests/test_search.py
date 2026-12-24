"""Đo xếp hạng bằng model embedding thật trên catalog cố định 60 sản phẩm. Cần chạy get_model.py trước."""

import json
from pathlib import Path

import numpy as np
import pytest

from app.search import TOP_K, Search, default_search, plain

EVALS = Path(__file__).parent.parent / "evals"
CATALOG = json.loads((EVALS / "catalog.json").read_text("utf-8"))
CASES = json.loads((EVALS / "search_cases.json").read_text("utf-8"))


def recall(rank) -> tuple[float, list]:
    total, misses = 0, []
    for case in CASES:
        found = {p["id"] for p in rank(case["q"])} & set(case["want"])
        total += len(found) / len(case["want"])
        if len(found) < len(case["want"]):
            misses.append((case["q"], sorted(set(case["want"]) - found)))
    return total / len(CASES), misses


def typo(text: str) -> str:
    """Đảo hai chữ cái ở giữa từ dài nhất, kiểu gõ nhanh hay gặp."""
    parts = text.split()
    i = max(range(len(parts)), key=lambda k: len(parts[k]))
    word, m = parts[i], len(parts[i]) // 2
    parts[i] = word[: m - 1] + word[m] + word[m - 1] + word[m + 1 :]
    return " ".join(parts)


@pytest.mark.parametrize("name, change, minimum", [
    ("gõ chuẩn", str, 0.85),  # Ngưỡng của SPEC. Ba dòng dưới chỉ chống tụt, chừa biên vì điểm model int8 lệch theo CPU.
    ("không dấu", plain, 0.75),
    ("sai chính tả một từ", typo, 0.80),
    ("không dấu và sai một từ", lambda q: typo(plain(q)), 0.55),
])
def test_recall_at_5(name, change, minimum):
    search = default_search()
    score, misses = recall(lambda q: search.rank(change(q), CATALOG))
    print(f"\n{name}: Recall@{TOP_K} = {score:.3f} trên {len(CASES)} câu. Thiếu: {misses}")
    assert score >= minimum


def test_vectors_are_cached_until_the_text_changes():
    calls = []

    def embed(texts):
        calls.append(len(texts))
        return np.ones((len(texts), 2))

    search, products = Search(embed), [dict(p) for p in CATALOG[:3]]
    search.rank("áo", products)
    products[0]["price"] = 1  # Đổi giá không được dùng vector hay giá cũ.
    assert next(p for p in search.rank("áo", products) if p["id"] == 1)["price"] == 1
    products[0]["description"] = "mới"
    search.rank("áo", products)
    assert calls == [3, 1, 1, 1, 1]
    assert search.rank("áo", []) == []


@pytest.mark.parametrize("text, expected", [("Áo Khoác ĐỎ", "ao khoac do"), ("quần", "quan")])
def test_plain(text, expected):
    assert plain(text) == expected
