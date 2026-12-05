"""
Train Fair Rent Prediction Model using MySQL data (with explicit demonstration fallback when DB rows < 20).
"""
import os
import joblib
import pandas as pd
import mysql.connector
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import RandomForestRegressor
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder

MODEL_DIR = os.path.join(os.path.dirname(__file__), "models")
MODEL_PATH = os.path.join(MODEL_DIR, "rent_model.joblib")

DB_CONFIG = {
    "host": "127.0.0.1",
    "user": "root",
    "password": "",
    "database": "smart_home_db",
}


def fetch_db_properties():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        query = """
            SELECT p.district, p.property_type, p.bedrooms, p.bathrooms, p.built_up_area,
                   p.furnishing_status, p.parking_availability AS parking, p.water_source,
                   p.monthly_rent,
                   (SELECT COUNT(*) FROM property_amenities pa WHERE pa.property_id = p.id) AS amenities_count
            FROM properties p
            WHERE p.listing_type = 'rent' AND p.monthly_rent > 0
        """
        df = pd.read_sql(query, conn)
        conn.close()
        return df
    except Exception as exc:
        print(f"DB fetch warning: {exc}")
        return pd.DataFrame()


def demo_baseline_dataframe():
    """Clearly labeled demonstration training rows used only when DB has < 20 listings."""
    rows = [
        ("Ernakulam", "Apartment", 3, 3, 1450, "Semi-Furnished", "Car", "Pipeline", 8, 24000),
        ("Ernakulam", "House", 2, 2, 1100, "Unfurnished", "Both", "Well", 4, 16500),
        ("Ernakulam", "Flat", 1, 1, 600, "Fully-Furnished", "Two-Wheeler", "Pipeline", 6, 13000),
        ("Thiruvananthapuram", "Villa", 3, 3, 2100, "Fully-Furnished", "Both", "Multiple", 10, 35000),
        ("Thiruvananthapuram", "Flat", 1, 1, 620, "Fully-Furnished", "Two-Wheeler", "Borewell", 7, 11500),
        ("Thiruvananthapuram", "Apartment", 2, 2, 1150, "Semi-Furnished", "Car", "Pipeline", 6, 18000),
        ("Kozhikode", "Apartment", 2, 2, 1020, "Semi-Furnished", "Car", "Pipeline", 6, 14000),
        ("Kozhikode", "House", 3, 2, 1500, "Unfurnished", "Car", "Well", 4, 19000),
        ("Thrissur", "PG", 1, 1, 280, "Fully-Furnished", "Two-Wheeler", "Well", 4, 6500),
        ("Thrissur", "House", 2, 2, 1050, "Unfurnished", "Car", "Well", 3, 12500),
        ("Kottayam", "House", 3, 2, 1400, "Semi-Furnished", "Car", "Well", 5, 15500),
        ("Kollam", "Flat", 2, 2, 950, "Unfurnished", "Two-Wheeler", "Pipeline", 4, 11000),
    ]
    cols = [
        "district", "property_type", "bedrooms", "bathrooms", "built_up_area",
        "furnishing_status", "parking", "water_source", "amenities_count", "monthly_rent"
    ]
    return pd.DataFrame(rows, columns=cols)


def train_and_save():
    os.makedirs(MODEL_DIR, exist_ok=True)
    db_df = fetch_db_properties()
    db_count = len(db_df)
    is_preliminary = db_count < 20

    if db_count >= 20:
        train_df = db_df
    elif db_count > 0:
        train_df = pd.concat([db_df, demo_baseline_dataframe()], ignore_index=True)
    else:
        train_df = demo_baseline_dataframe()

    cat_cols = ["district", "property_type", "furnishing_status", "parking", "water_source"]
    num_cols = ["bedrooms", "bathrooms", "built_up_area", "amenities_count"]

    preprocessor = ColumnTransformer(
        transformers=[
            ("cat", OneHotEncoder(handle_unknown="ignore"), cat_cols),
            ("num", "passthrough", num_cols),
        ]
    )

    pipeline = Pipeline([
        ("prep", preprocessor),
        ("reg", RandomForestRegressor(n_estimators=120, random_state=42)),
    ])

    X = train_df[cat_cols + num_cols]
    y = train_df["monthly_rent"].astype(float)
    pipeline.fit(X, y)

    artifact = {
        "pipeline": pipeline,
        "db_rows": db_count,
        "is_preliminary": is_preliminary,
    }
    joblib.dump(artifact, MODEL_PATH)
    print(f"Saved model to {MODEL_PATH} (db_rows={db_count}, preliminary={is_preliminary})")
    return artifact


if __name__ == "__main__":
    train_and_save()

