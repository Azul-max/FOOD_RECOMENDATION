import sys
import unittest
from pathlib import Path

import pandas as pd

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "engine"))
from data_access import merge_favorites_with_feedback  # noqa: E402


class FavoritePersonalizationTest(unittest.TestCase):
    def test_favorites_become_likes_and_duplicates_are_removed(self):
        favorites = pd.DataFrame(
            [(1, 10), (1, 10), (1, 11)], columns=["user_id", "restaurant_id"]
        )
        feedback = pd.DataFrame(columns=["user_id", "restaurant_id", "feedback_type"])

        merged = merge_favorites_with_feedback(favorites, feedback)

        self.assertEqual(
            merged.to_dict("records"),
            [
                {"user_id": 1, "restaurant_id": 10, "feedback_type": "like"},
                {"user_id": 1, "restaurant_id": 11, "feedback_type": "like"},
            ],
        )

    def test_explicit_feedback_overrides_favorite_signal(self):
        favorites = pd.DataFrame([(1, 10)], columns=["user_id", "restaurant_id"])
        feedback = pd.DataFrame(
            [(1, 10, "dislike"), (1, 11, "like")],
            columns=["user_id", "restaurant_id", "feedback_type"],
        )

        merged = merge_favorites_with_feedback(favorites, feedback)

        self.assertEqual(
            merged.to_dict("records"),
            [
                {"user_id": 1, "restaurant_id": 10, "feedback_type": "dislike"},
                {"user_id": 1, "restaurant_id": 11, "feedback_type": "like"},
            ],
        )


if __name__ == "__main__":
    unittest.main()
