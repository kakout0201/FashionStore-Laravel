from fastapi import FastAPI

app = FastAPI(title="FashionStore AI Service")


@app.get("/healthz")
def healthz() -> dict[str, str]:
    return {"status": "ok"}
