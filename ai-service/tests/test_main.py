import numpy as np
import pytest
from fastapi.testclient import TestClient

from app.main import app, default_search
from app.search import Search

from conftest import FACETS

HEADERS = {"Authorization": "Bearer secret", "X-Chat-Context": "t"}
BODY = {"message": "chào", "facets": FACETS}


@pytest.fixture
def client(backend, monkeypatch):
    monkeypatch.setenv("GEMINI_API_KEY", "")
    app.dependency_overrides[default_search] = lambda: Search(lambda texts: np.ones((len(texts), 2)))
    with TestClient(app) as client:
        yield client
    app.dependency_overrides.clear()


def test_healthz(client):
    assert client.get("/healthz").json() == {"status": "ok"}


def test_chat_streams_sse(client):
    response = client.post("/v1/chat", json=BODY, headers=HEADERS)
    assert response.headers["content-type"].startswith("text/event-stream")
    assert response.text.startswith('event: error\ndata: {"code": "unavailable"') and response.text.endswith("\n\n")


@pytest.mark.parametrize("auth", ["", "Bearer sai", "secret", "Bearer "])
def test_chat_needs_the_secret(client, auth):
    assert client.post("/v1/chat", json=BODY, headers=HEADERS | {"Authorization": auth}).status_code == 403


def test_chat_is_closed_without_a_configured_secret(client, monkeypatch):
    monkeypatch.setenv("AI_INTERNAL_SECRET", "")
    assert client.post("/v1/chat", json=BODY, headers=HEADERS | {"Authorization": "Bearer "}).status_code == 403


@pytest.mark.parametrize("change", [
    {"message": ""}, {"message": "   "}, {"message": "a" * 501},
    {"history": [{"role": "user", "text": "a"}] * 7}, {"history": [{"role": "user", "text": "a" * 1001}]}, {"history": [{"role": "system", "text": "a"}]},
])
def test_chat_rejects_oversized_or_malformed_input(client, change):
    assert client.post("/v1/chat", json=BODY | change, headers=HEADERS).status_code == 422
