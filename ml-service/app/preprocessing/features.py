from typing import Iterable

from sklearn.preprocessing import OneHotEncoder, StandardScaler
from sklearn.compose import ColumnTransformer

CATEGORICAL_COLUMNS = ["category", "severity"]
NUMERIC_COLUMNS = [
    "source_ip_present",
    "metadata_field_count",
    "description_length",
]


def build_preprocessor() -> ColumnTransformer:
    return ColumnTransformer(
        transformers=[
            (
                "categorical",
                OneHotEncoder(handle_unknown="ignore"),
                CATEGORICAL_COLUMNS,
            ),
            ("numeric", StandardScaler(), NUMERIC_COLUMNS),
        ]
    )


def validate_feature_rows(rows: Iterable[dict[str, object]]) -> list[dict[str, object]]:
    required = set(CATEGORICAL_COLUMNS + NUMERIC_COLUMNS)
    validated: list[dict[str, object]] = []

    for index, row in enumerate(rows):
        if not isinstance(row, dict):
            raise ValueError(f"Feature row {index} must be an object")
        missing = required - set(row)
        if missing:
            raise ValueError(
                f"Feature row {index} is missing fields: {', '.join(sorted(missing))}"
            )
        if not isinstance(row["category"], str) or not row["category"].strip():
            raise ValueError(f"Feature row {index} has an invalid category")
        if not isinstance(row["severity"], str) or not row["severity"].strip():
            raise ValueError(f"Feature row {index} has an invalid severity")
        if not isinstance(row["source_ip_present"], bool):
            raise ValueError(f"Feature row {index} has an invalid source_ip_present")
        if not isinstance(row["metadata_field_count"], int) or row["metadata_field_count"] < 0:
            raise ValueError(f"Feature row {index} has invalid metadata_field_count")
        if not isinstance(row["description_length"], int) or not 0 <= row["description_length"] <= 5000:
            raise ValueError(f"Feature row {index} has invalid description_length")

        validated.append(dict(row))

    if not validated:
        raise ValueError("At least one feature row is required")

    return validated
