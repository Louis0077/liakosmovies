from fastapi import FastAPI

app = FastAPI(title="Liakos Movies Recommender")


@app.get("/health")
def health() -> dict[str, str]:
    """Confirm that the API can receive and answer requests."""
    return {"service": "recommender", "status": "ok"}
