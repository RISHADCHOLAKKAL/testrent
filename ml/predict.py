"""
Fair Rent Prediction CLI (powered by kerala_rental_dataset_25000.csv)
"""
import json
import os
import sys
import joblib
import pandas as pd
from train_model import MODEL_PATH, train_and_save


def load_model():
    if not os.path.exists(MODEL_PATH):
        return train_and_save()
    return joblib.load(MODEL_PATH)


def predict_fair_rent(features: dict) -> dict:
    artifact = load_model()
    pipeline = artifact["pipeline"]
    total_rows = int(artifact.get("total_rows", 25000))
    r2 = artifact.get("r2_score")
    mae = artifact.get("mae")

    parking_val = str(features.get("parking") or features.get("parking_availability") or "None").strip() or "None"

    row = pd.DataFrame([{
        "district": str(features.get("district") or "Ernakulam").strip(),
        "property_type": str(features.get("property_type") or "Apartment").strip(),
        "bedrooms": int(features.get("bedrooms") or 2),
        "bathrooms": int(features.get("bathrooms") or 2),
        "built_up_area": int(features.get("built_up_area") or 1000),
        "furnishing_status": str(features.get("furnishing_status") or "Semi-Furnished").strip(),
        "parking": parking_val,
        "water_source": str(features.get("water_source") or "Pipeline").strip(),
        "amenities_count": int(features.get("amenities_count") or 4),
    }])

    pred = max(2500.0, round(float(pipeline.predict(row)[0]), -2))
    metrics_note = f", R²={r2}" if r2 is not None else ""

    return {
        "predicted_rent": pred,
        "min_range": round(pred * 0.90, -2),
        "max_range": round(pred * 1.10, -2),
        "confidence": f"High (trained on {total_rows:,} Kerala rental records{metrics_note})",
        "is_preliminary": False,
        "total_rows": total_rows,
        "r2_score": r2,
        "mae": mae,
        "model_source": "scikit_learn_rf_25k",
    }


if __name__ == "__main__":
    raw = sys.stdin.read().strip()
    if not raw and len(sys.argv) > 1:
        raw = sys.argv[1]
    payload = json.loads(raw) if raw else {}
    print(json.dumps(predict_fair_rent(payload)))
