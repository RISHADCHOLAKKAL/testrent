"""
Train Fair Rent Prediction Model from ml/kerala_rental_dataset_25000.csv.
"""
import json
import os
import joblib
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import RandomForestRegressor
from sklearn.metrics import mean_absolute_error, r2_score
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder

BASE_DIR = os.path.dirname(__file__)
DATASET_PATH = os.path.join(BASE_DIR, "kerala_rental_dataset_25000.csv")
MODEL_DIR = os.path.join(BASE_DIR, "models")
MODEL_PATH = os.path.join(MODEL_DIR, "rent_model.joblib")
STATS_PATH = os.path.join(MODEL_DIR, "dataset_stats.json")

CAT_COLS = ["district", "property_type", "furnishing_status", "parking", "water_source"]
NUM_COLS = ["bedrooms", "bathrooms", "built_up_area", "amenities_count"]


def load_dataset() -> pd.DataFrame:
    if not os.path.exists(DATASET_PATH):
        raise FileNotFoundError(f"Dataset not found: {DATASET_PATH}")
    df = pd.read_csv(DATASET_PATH, keep_default_na=False)
    for col in CAT_COLS:
        df[col] = df[col].fillna("None" if col == "parking" else "Unknown").astype(str).str.strip()
    for col in NUM_COLS + ["monthly_rent"]:
        df[col] = pd.to_numeric(df[col], errors="coerce")
    df = df.dropna(subset=NUM_COLS + ["monthly_rent"])
    return df[(df["monthly_rent"] > 0) & (df["built_up_area"] > 0)]


def build_pipeline() -> Pipeline:
    preprocessor = ColumnTransformer(
        transformers=[
            ("cat", OneHotEncoder(handle_unknown="ignore"), CAT_COLS),
            ("num", "passthrough", NUM_COLS),
        ]
    )
    return Pipeline([
        ("prep", preprocessor),
        ("reg", RandomForestRegressor(
            n_estimators=80,
            max_depth=18,
            min_samples_leaf=3,
            random_state=42,
            n_jobs=-1,
        )),
    ])


def export_dataset_stats(df: pd.DataFrame) -> None:
    df = df.copy()
    df["psf"] = df["monthly_rent"] / df["built_up_area"].clip(lower=1)

    by_d_pt_f = {
        f"{d}|{pt}|{f}": {
            "avg_rent": round(float(grp["monthly_rent"].mean()), 2),
            "avg_psf": round(float(grp["psf"].mean()), 4),
            "count": int(len(grp)),
        }
        for (d, pt, f), grp in df.groupby(["district", "property_type", "furnishing_status"])
    }
    by_d_pt = {
        f"{d}|{pt}": {
            "avg_rent": round(float(grp["monthly_rent"].mean()), 2),
            "avg_psf": round(float(grp["psf"].mean()), 4),
            "count": int(len(grp)),
        }
        for (d, pt), grp in df.groupby(["district", "property_type"])
    }
    by_district = {
        str(d): {
            "avg_rent": round(float(grp["monthly_rent"].mean()), 2),
            "avg_psf": round(float(grp["psf"].mean()), 4),
            "count": int(len(grp)),
        }
        for d, grp in df.groupby("district")
    }

    with open(STATS_PATH, "w", encoding="utf-8") as fh:
        json.dump({
            "rows": int(len(df)),
            "global_avg_psf": round(float(df["psf"].mean()), 4),
            "by_district_type_furnishing": by_d_pt_f,
            "by_district_type": by_d_pt,
            "by_district": by_district,
        }, fh)


def train_and_save():
    os.makedirs(MODEL_DIR, exist_ok=True)
    df = load_dataset()
    total_rows = len(df)
    X = df[CAT_COLS + NUM_COLS]
    y = df["monthly_rent"].astype(float)

    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42)
    eval_pipe = build_pipeline()
    eval_pipe.fit(X_train, y_train)
    preds = eval_pipe.predict(X_test)
    r2 = round(float(r2_score(y_test, preds)), 4)
    mae = round(float(mean_absolute_error(y_test, preds)), 2)

    pipeline = build_pipeline()
    pipeline.fit(X, y)
    export_dataset_stats(df)

    artifact = {
        "pipeline": pipeline,
        "total_rows": total_rows,
        "r2_score": r2,
        "mae": mae,
    }
    joblib.dump(artifact, MODEL_PATH, compress=3)
    print(f"Saved model to {MODEL_PATH} (rows={total_rows}, r2={r2}, mae={mae})")
    return artifact


if __name__ == "__main__":
    train_and_save()
