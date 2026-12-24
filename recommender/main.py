from fastapi import FastAPI, HTTPException

from engine import recommend_movies

from schemas import (
    RecommendationRequest,
    RecommendationResponse
)


app = FastAPI(
    title="Liakos Movies Recommender",
    description="Content-based movie recommendation API",
    version="1.0.0"
)


@app.get("/health")
def health() -> dict[str, str]:

    return {
        "service": "recommender",
        "status": "ok"
    }


@app.post(
    "/recommend",
    response_model=RecommendationResponse
)
def recommend(
    request: RecommendationRequest
) -> RecommendationResponse:

    try:

        results = recommend_movies(
            movies=request.movies,
            movie_id=request.movie_id,
            top_n=request.top_n
        )

        return RecommendationResponse(
            movie_id=request.movie_id,
            recommendations=results
        )

    except LookupError:

        raise HTTPException(
            status_code=404,
            detail="Movie not found."
        )