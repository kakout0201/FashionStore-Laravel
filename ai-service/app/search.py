"""Xếp hạng sản phẩm Laravel đã lọc: gộp embedding với từ khóa không dấu bằng Reciprocal Rank Fusion."""

import os
import re
import unicodedata
from functools import lru_cache

import numpy as np

MODEL_DIR = os.getenv("MODEL_DIR", os.path.join(os.path.dirname(__file__), "..", "models"))
TOP_K = 5
RRF_K = 60
MAX_TOKENS = 256
BATCH = 16


def plain(text: str) -> str:
    """Chữ thường, không dấu."""
    text = unicodedata.normalize("NFD", text.lower().replace("đ", "d"))
    return "".join(c for c in text if unicodedata.category(c) != "Mn")


def words(text: str) -> set[str]:
    return set(re.findall(r"\w+", plain(text)))


class Embedder:
    def __init__(self, model_dir: str = MODEL_DIR):
        os.environ["ORT_DISABLE_TELEMETRY"] = "1"  # Mặc định onnxruntime gửi số liệu về Microsoft.
        import onnxruntime
        from tokenizers import Padding, Tokenizer, Truncation

        tokenizer = Tokenizer.from_file(os.path.join(model_dir, "tokenizer.json"))
        tokenizer.truncation = Truncation(max_length=MAX_TOKENS)
        tokenizer.padding = Padding(pad_id=1, pad_token="<pad>")
        self.tokenizer = tokenizer.compile()
        self.session = onnxruntime.InferenceSession(os.path.join(model_dir, "model.onnx"), providers=["CPUExecutionProvider"])
        self.inputs = {i.name for i in self.session.get_inputs()}

    def __call__(self, texts: list[str]) -> np.ndarray:
        return np.vstack([self._batch(texts[i : i + BATCH]) for i in range(0, len(texts), BATCH)])

    def _batch(self, texts: list[str]) -> np.ndarray:
        encoded = self.tokenizer.encode_batch(texts)
        ids = np.array([e.ids for e in encoded], dtype=np.int64)
        mask = np.array([e.attention_mask for e in encoded], dtype=np.int64)
        feed = {"input_ids": ids, "attention_mask": mask, "token_type_ids": np.zeros_like(ids)}
        hidden = self.session.run(None, {k: v for k, v in feed.items() if k in self.inputs})[0]
        # Trung bình các token thật, theo model card của E5.
        pooled = (hidden * mask[..., None]).sum(1) / mask.sum(1, keepdims=True)
        return pooled / np.linalg.norm(pooled, axis=1, keepdims=True)


class Search:
    def __init__(self, embed):
        self.embed = embed
        # shortcut: vector nằm trong RAM và không dọn, chuyển vào DB khi shop vượt 500 sản phẩm.
        self.vectors: dict[str, np.ndarray] = {}

    @staticmethod
    def passage(product: dict) -> str:
        return f"passage: {product['name']}. {product['category'] or ''}. {product['description'] or ''}"

    def rank(self, query: str, products: list[dict]) -> list[dict]:
        if not products:
            return []
        passages = [self.passage(p) for p in products]
        missing = list(dict.fromkeys(p for p in passages if p not in self.vectors))
        if missing:
            self.vectors.update(zip(missing, self.embed(missing)))

        cosine = np.stack([self.vectors[p] for p in passages]) @ self.embed([f"query: {query}"])[0]
        asked = words(query)
        # Khớp trong tên đáng giá gấp đôi khớp trong mô tả.
        hits = np.array([2 * len(asked & words(p["name"])) + len(asked & words(f"{p['category']} {p['description']}")) for p in products])

        score = np.zeros(len(products))
        for place, i in enumerate(np.argsort(-cosine, kind="stable")):
            score[i] += 1 / (RRF_K + place + 1)
        for i in np.flatnonzero(hits):
            # Bằng điểm thì cùng hạng, để thứ tự ProductID không ảnh hưởng.
            score[i] += 1 / (RRF_K + np.count_nonzero(hits > hits[i]) + 1)
        return [products[i] for i in np.argsort(-score, kind="stable")[:TOP_K]]


@lru_cache
def default_search() -> Search:
    return Search(Embedder())
