"""
Train Hazard Condition Classifier using kerala_hazard_air_quality_50000.csv.
Predicts whether a property (district, locality, latitude, longitude) is under ANY hazard risk (1) or safe (0).
"""
import os
import joblib
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder

BASE_DIR = os.path.dirname(__file__)
DATASET_PATH = os.path.join(BASE_DIR, "kerala_hazard_air_quality_50000.csv")
MODEL_DIR = os.path.join(BASE_DIR, "models")
HAZARD_MODEL_PATH = os.path.join(MODEL_DIR, "hazard_model.joblib")


def derive_hazard_target(df: pd.DataFrame) -> pd.Series:
    """1 = Property is under ANY hazard risk (Flood >= 6 OR Landslide >= 6 OR AQI > 100 OR Air Quality Score <= 4)."""
    return (
        (df["flood_risk_score"] >= 6)
        | (df["landslide_risk_score"] >= 6)
        | (df["aqi"] > 100)
        | (df["air_quality_score"] <= 4)
    ).astype(int)


def train_hazard_and_save():
    os.makedirs(MODEL_DIR, exist_ok=True)
    df = pd.read_csv(DATASET_PATH)

    df["is_hazard"] = derive_hazard_target(df)

    cat_cols = ["district", "locality"]
    num_cols = ["latitude", "longitude"]

    preprocessor = ColumnTransformer(
        transformers=[
            ("cat", OneHotEncoder(handle_unknown="ignore"), cat_cols),
            ("num", "passthrough", num_cols),
        ]
    )

    clf = Pipeline([
        ("prep", preprocessor),
        ("clf", RandomForestClassifier(n_estimators=100, max_depth=14, random_state=42, n_jobs=-1)),
    ])

    X = df[cat_cols + num_cols]
    y = df["is_hazard"]

    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
    clf.fit(X_train, y_train)
    test_acc = float(clf.score(X_test, y_test))

    # Build district & locality baseline averages for factor explanation
    loc_stats = (
        df.groupby(["district", "locality"], as_index=False)[["flood_risk_score", "landslide_risk_score", "aqi", "air_quality_score"]]
        .mean()
        .round(1)
        .to_dict(orient="records")
    )
    loc_lookup = {(r["district"].lower(), r["locality"].lower()): r for r in loc_stats}

    dist_stats = (
        df.groupby("district", as_index=False)[["flood_risk_score", "landslide_risk_score", "aqi", "air_quality_score"]]
        .mean()
        .round(1)
        .to_dict(orient="records")
    )
    dist_lookup = {r["district"].lower(): r for r in dist_stats}

    artifact = {
        "pipeline": clf,
        "dataset_rows": len(df),
        "test_accuracy": round(test_acc, 4),
        "loc_lookup": loc_lookup,
        "dist_lookup": dist_lookup,
    }
    joblib.dump(artifact, HAZARD_MODEL_PATH)
    print(f"Saved hazard classifier to {HAZARD_MODEL_PATH} (rows={len(df)}, test_acc={test_acc:.4f})")
    return artifact


if __name__ == "__main__":
    train_hazard_and_save()
