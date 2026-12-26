import pytest

from engine import (
    clean_feature,
    clean_list,
    create_tags,
    recommend_movies
)

from schemas import Movie


@pytest.mark.parametrize(
    "original, expected",
    [
        ("Christopher Nolan", "christophernolan"),
        ("Science Fiction", "sciencefiction"),
        ("Time Travel", "timetravel"),
        ("Robert Downey Jr.", "robertdowneyjr"),
        ("  ACTION  ", "action"),
        ("", "")
    ]
)
def test_clean_feature(original, expected):

    assert clean_feature(original) == expected

def test_clean_list():

    values = [
        "Science Fiction",
        "Time Travel",
        "Action",
        ""
    ]

    expected = [
        "sciencefiction",
        "timetravel",
        "action"
    ]

    assert clean_list(values) == expected

def test_create_tags(sample_movies):

    movie = sample_movies[0]

    tags = create_tags(movie)

    assert "sciencefiction" in tags
    assert "adventure" in tags
    assert "space" in tags
    assert "astronaut" in tags
    assert "christophernolan" in tags
    assert "matthewmcconaughey" in tags

def test_create_tags_with_basic_genre():

    movie = Movie(
        movie_id=10,
        title="Example Movie",
        genre="Science Fiction"
    )

    tags = create_tags(movie)

    assert "sciencefiction" in tags

def test_create_tags_empty():

    movie = Movie(
        movie_id=10,
        title="Empty Movie"
    )

    assert create_tags(movie) == ""

def test_most_similar_movie(sample_movies):

    recommendations = recommend_movies(
        movies=sample_movies,
        movie_id=1,
        top_n=5
    )

    assert len(recommendations) > 0

    assert recommendations[0].movie_id == 2

def test_exclude_selected_movie(sample_movies):

    recommendations = recommend_movies(
        sample_movies,
        movie_id=1
    )

    recommended_ids = [
        movie.movie_id
        for movie in recommendations
    ]

    assert 1 not in recommended_ids

def test_recommendation_limit(sample_movies):

    recommendations = recommend_movies(
        sample_movies,
        movie_id=1,
        top_n=1
    )

    assert len(recommendations) == 1

def test_similarity_range(sample_movies):

    recommendations = recommend_movies(
        sample_movies,
        movie_id=1
    )

    assert recommendations

    for movie in recommendations:

        assert 0 < movie.similarity <= 1

def test_recommendations_sorted(sample_movies):

    recommendations = recommend_movies(
        sample_movies,
        movie_id=1
    )

    scores = [
        movie.similarity
        for movie in recommendations
    ]

    assert len(scores) >= 2

    assert scores == sorted(
        scores,
        reverse=True
    )

def test_unique_recommendations(sample_movies):

    recommendations = recommend_movies(
        sample_movies,
        movie_id=1
    )

    ids = [
        movie.movie_id
        for movie in recommendations
    ]

    assert len(ids) == len(set(ids))

def test_movie_not_found(sample_movies):

    with pytest.raises(LookupError):

        recommend_movies(
            sample_movies,
            movie_id=999
        )

def test_single_movie():

    movies = [
        Movie(
            movie_id=1,
            title="Interstellar",
            genre="Sci-Fi"
        )
    ]

    results = recommend_movies(
        movies,
        movie_id=1
    )

    assert results == []

def test_empty_vocabulary():

    movies = [
        Movie(
            movie_id=1,
            title="Movie A"
        ),

        Movie(
            movie_id=2,
            title="Movie B"
        )
    ]

    recommendations = recommend_movies(
        movies,
        movie_id=1
    )

    assert recommendations == []

def test_no_common_features():

    movies = [
        Movie(
            movie_id=1,
            title="Space Movie",
            keywords=["astronaut", "galaxy"]
        ),

        Movie(
            movie_id=2,
            title="Cooking Movie",
            keywords=["cooking", "kitchen"]
        )
    ]

    recommendations = recommend_movies(
        movies,
        movie_id=1
    )

    assert recommendations == []