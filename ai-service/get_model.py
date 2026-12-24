"""Tải model embedding (118 MB, giấy phép MIT) vào models/. Chạy một lần trước khi test hoặc khi build image."""

import hashlib
import sys
import urllib.request
from pathlib import Path

BASE = "https://huggingface.co/intfloat/multilingual-e5-small/resolve/614241f622f53c4eeff9890bdc4f31cfecc418b3/onnx/"
FILES = {
    "model.onnx": ("model_qint8_avx512_vnni.onnx", "dd476dd0c2514e9b9be83aeb3853fac0763e0bdf4a71645407587d77c48a2d88"),
    "tokenizer.json": ("tokenizer.json", "0b44a9d7b51c3c62626640cda0e2c2f70fdacdc25bbbd68038369d14ebdf4c39"),
}


def digest(path: Path) -> str:
    with path.open("rb") as f:
        return hashlib.file_digest(f, "sha256").hexdigest()


folder = Path(sys.argv[1] if len(sys.argv) > 1 else Path(__file__).parent / "models")
folder.mkdir(parents=True, exist_ok=True)
for name, (remote, sha256) in FILES.items():
    target = folder / name
    if target.exists() and digest(target) == sha256:
        continue
    partial = target.with_suffix(".part")
    urllib.request.urlretrieve(BASE + remote, partial)
    if digest(partial) != sha256:
        partial.unlink()
        sys.exit(f"{name}: sai SHA-256, đã xóa file tải về")
    partial.replace(target)
    print(f"{name}: xong")
