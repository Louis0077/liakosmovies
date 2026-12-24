import re

from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

from schemas import Movie, RecommendationItem

def clean_feature(text: str) -> str:

    text = text.lower().strip()

    text = re.sub(r"[\W_]+", "", text)

    return text

def clean_list(values: list[str]) -> list[str]:

    return [
        clean_feature(value)
        for value in values
        if value
    ]

def create_tags(movie: Movie) -> str:

    movie_genres = movie.genres or [movie.genre]

    genres = " ".join(
        clean_list(movie_genres)
    )

    keywords = " ".join(
        clean_list(movie.keywords)
    )

    cast = " ".join(
        clean_list(movie.cast_members)
    )

    director = clean_feature(movie.director)

    description = movie.description.lower()

    tags = " ".join([
        genres,
        keywords,
        cast,
        director,
        description
    ])

    return tags.strip()
def recommend_movies(
    movies: list[Movie],
    movie_id: int,
    top_n: int = 5
) -> list[RecommendationItem]:

    movie_index = next(
        (
            index
            for index, movie in enumerate(movies)
            if movie.movie_id == movie_id
        ),
        None
    )

    if movie_index is None:
        raise LookupError("Movie not found.")

    if len(movies) < 2:
        return []

    tags = [
        create_tags(movie)
        for movie in movies
    ]

    vectorizer = TfidfVectorizer(
        stop_words="english"
    )

    try:
        vectors = vectorizer.fit_transform(tags)

    except ValueError as error:

        if "empty vocabulary" in str(error):
            return []

        raise

    scores = cosine_similarity(
        vectors[movie_index],
        vectors
    ).flatten()

    ranked_movies = sorted(
        enumerate(scores),
        key=lambda item: (
            -item[1],
            movies[item[0]].movie_id
        )
    )

    recommendations = []

    for index, score in ranked_movies:

        if index == movie_index:
            continue

        if score <= 0:
            continue

        recommendations.append(
            RecommendationItem(
                movie_id=movies[index].movie_id,
                similarity=round(float(score), 6)
            )
        )

        if len(recommendations) >= top_n:
            break

    return recommendations