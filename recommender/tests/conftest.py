import pytest

from fastapi.testclient import TestClient

from main import app
from schemas import Movie


@pytest.fixture
def sample_movies():

    return [

        Movie(
            movie_id=1,
            title="Interstellar",
            genres=["Science Fiction", "Adventure"],
            keywords=["space", "astronaut", "gravity"],
            cast_members=["Matthew McConaughey"],
            director="Christopher Nolan",
            description="Space exploration and astronauts"
        ),

        Movie(
            movie_id=2,
            title="The Martian",
            genres=["Science Fiction", "Adventure"],
            keywords=["space", "astronaut", "mars"],
            cast_members=["Matt Damon"],
            director="Ridley Scott",
            description="An astronaut explores space and Mars"
        ),

        Movie(
            movie_id=3,
            title="Gladiator",
            genres=["Drama", "Action"],
            keywords=["rome", "war", "battle"],
            cast_members=["Russell Crowe"],
            director="Ridley Scott",
            description="A Roman general fights for revenge"
        ),

        Movie(
            movie_id=4,
            title="Inception",
            genres=["Science Fiction", "Action"],
            keywords=["dream", "reality", "mind"],
            cast_members=["Leonardo DiCaprio"],
            director="Christopher Nolan",
            description="A thief enters dreams"
        ),

        Movie(
            movie_id=5,
            title="Ratatouille",
            genres=["Animation", "Comedy"],
            keywords=["cooking", "food", "paris"],
            cast_members=["Patton Oswalt"],
            director="Brad Bird",
            description="A rat dreams of becoming a chef"
        )
    ]


@pytest.fixture
def client():

    with TestClient(app) as test_client:
        yield test_client


@pytest.fixture
def sample_payload(sample_movies):

    return {
        "movie_id": 1,
        "top_n": 5,

        "movies": [
            movie.model_dump()
            for movie in sample_movies
        ]
    }