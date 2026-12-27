import pytest


def test_health(client):

    response = client.get("/health")

    assert response.status_code == 200

    assert response.json() == {
        "service": "recommender",
        "status": "ok"
    }

def test_recommend_endpoint(client, sample_payload):

    response = client.post(
        "/recommend",
        json=sample_payload
    )

    assert response.status_code == 200

    data = response.json()

    assert data["movie_id"] == 1

    assert "recommendations" in data

    assert isinstance(
        data["recommendations"],
        list
    )

    assert len(data["recommendations"]) > 0

    assert data["recommendations"][0]["movie_id"] == 2

def test_response_structure(client, sample_payload):

    response = client.post(
        "/recommend",
        json=sample_payload
    )

    assert response.status_code == 200

    results = response.json()["recommendations"]

    assert results

    for item in results:

        assert "movie_id" in item

        assert "similarity" in item

        assert isinstance(item["movie_id"], int)

        assert isinstance(item["similarity"], float)

def test_unknown_movie(client, sample_payload):

    sample_payload["movie_id"] = 9999

    response = client.post(
        "/recommend",
        json=sample_payload
    )

    assert response.status_code == 404

    assert response.json()["detail"] == "Movie not found."

@pytest.mark.parametrize(
    "invalid_id",
    [0, -1, "abc", None]
)
def test_invalid_movie_id(
    client,
    sample_payload,
    invalid_id
):

    sample_payload["movie_id"] = invalid_id

    response = client.post(
        "/recommend",
        json=sample_payload
    )

    assert response.status_code == 422

@pytest.mark.parametrize(
    "invalid_limit",
    [0, -5, 21, 100]
)
def test_invalid_top_n(
    client,
    sample_payload,
    invalid_limit
):

    sample_payload["top_n"] = invalid_limit

    response = client.post(
        "/recommend",
        json=sample_payload
    )

    assert response.status_code == 422

def test_empty_movies_list(client):

    payload = {
        "movie_id": 1,
        "movies": []
    }

    response = client.post(
        "/recommend",
        json=payload
    )

    assert response.status_code == 422

def test_missing_fields(client):

    response = client.post(
        "/recommend",
        json={}
    )

    assert response.status_code == 422

def test_wrong_http_method(client):

    response = client.get("/recommend")

    assert response.status_code == 405