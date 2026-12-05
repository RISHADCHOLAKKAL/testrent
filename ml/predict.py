"""
Fair Rent Prediction Module
"""
import os
import joblib
import pandas as pd
from train_model import MODEL_PATH, train_and_save


def load_or_train():
    if not os.path.exists(MODEL_PATH):
        return train_and_save()
    return joblib.load(MODEL_PATH)


def predict_fair_rent(features: dict) -> dict:
    artifact = load_or_train()
    pipeline = artifact["pipeline"]
    is_preliminary = bool(artifact.get("is_preliminary", True))
    db_rows = int(artifact.get("db_rows", 0))

    row = pd.DataFrame([{
        "district": features.get("district", "Ernakulam"),
        "property_type": features.get("property_type", "Apartment"),
        "bedrooms": int(features.get("bedrooms", 2)),
        "bathrooms": int(features.get("bathrooms", 2)),
        "built_up_area": int(features.get("built_up_area", 1000)),
        "furnishing_status": features.get("furnishing_status", "Semi-Furnished"),
        "parking": features.get("parking", "Car"),
        "water_source": features.get("water_source", "Pipeline"),
        "amenities_count": int(features.get("amenities_count", 4)),
    }])

    pred = float(pipeline.predict(row)[0])
    pred = max(2500.0, round(pred, -2))
    margin = 0.14 if is_preliminary else 0.10

    confidence = (
        f"Preliminary (trained on {db_rows} DB listings + demo baseline)"
        if is_preliminary
        else f"High (trained on {db_rows} DB listings)"
    )

    return {
        "predicted_rent": pred,
        "min_range": round(pred * (1 - margin), -2),
        "max_range": round(pred * (1 + margin), -2),
        "confidence": confidence,
        "is_preliminary": is_preliminary,
        "model_source": "scikit_learn_rf",
    }

