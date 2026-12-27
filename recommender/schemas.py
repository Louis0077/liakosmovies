from pydantic import BaseModel, Field


class Movie(BaseModel):

    movie_id: int = Field(gt=0)

    title: str

    genre: str = ""

    genres: list[str] = Field(default_factory=list)

    keywords: list[str] = Field(default_factory=list)

    cast_members: list[str] = Field(default_factory=list)

    director: str = ""

    description: str = ""


class RecommendationRequest(BaseModel):

    movie_id: int = Field(gt=0)

    top_n: int = Field(default=5, ge=1, le=20)

    movies: list[Movie] = Field(min_length=1)


class RecommendationItem(BaseModel):

    movie_id: int

    similarity: float


class RecommendationResponse(BaseModel):

    movie_id: int

    recommendations: list[RecommendationItem]