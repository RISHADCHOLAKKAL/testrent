"""
Hazard Condition Prediction Module (trained on kerala_hazard_air_quality_50000.csv)
"""
import os
import joblib
import pandas as pd
from train_hazard_model import HAZARD_MODEL_PATH, train_hazard_and_save

DISTRICT_CENTROIDS = {
    "thiruvananthapuram": (8.5241, 76.9366),
    "kollam": (8.8932, 76.6141),
    "pathanamthitta": (9.2648, 76.7870),
    "alappuzha": (9.4981, 76.3388),
    "kottayam": (9.5916, 76.5222),
    "idukki": (9.9189, 77.1025),
    "ernakulam": (10.0159, 76.3419),
    "thrissur": (10.5276, 76.2144),
    "palakkad": (10.7867, 76.6548),
    "malappuram": (11.0510, 76.0711),
    "kozhikode": (11.2588, 75.7804),
    "wayanad": (11.6854, 76.1320),
    "kannur": (11.8745, 75.3704),
    "kasaragod": (12.4996, 74.9869),
}


def load_or_train_hazard():
    if not os.path.exists(HAZARD_MODEL_PATH):
        return train_hazard_and_save()
    return joblib.load(HAZARD_MODEL_PATH)


def predict_hazard(features: dict) -> dict:
    artifact = load_or_train_hazard()
    clf = artifact["pipeline"]
    loc_lookup = artifact.get("loc_lookup", {})
    dist_lookup = artifact.get("dist_lookup", {})

    district = str(features.get("district", "Ernakulam")).strip()
    locality = str(features.get("locality", "")).strip()
    default_lat, default_lng = DISTRICT_CENTROIDS.get(district.lower(), (10.0159, 76.3419))

    lat = features.get("latitude")
    lng = features.get("longitude")
    lat = float(lat) if lat not in (None, "", 0, "0") else default_lat
    lng = float(lng) if lng not in (None, "", 0, "0") else default_lng

    row = pd.DataFrame([{
        "district": district,
        "locality": locality,
        "latitude": lat,
        "longitude": lng,
    }])

    prob_hazard = float(clf.predict_proba(row)[0][1])
    is_hazard = prob_hazard >= 0.50

    stats = loc_lookup.get((district.lower(), locality.lower())) or dist_lookup.get(district.lower()) or {}
    factors = []
    if stats:
        if float(stats.get("flood_risk_score", 0)) >= 6:
            factors.append(f"Elevated Flood Risk (Score {stats['flood_risk_score']}/10)")
        if float(stats.get("landslide_risk_score", 0)) >= 6:
            factors.append(f"Elevated Landslide Risk (Score {stats['landslide_risk_score']}/10)")
        if float(stats.get("aqi", 0)) > 100 or float(stats.get("air_quality_score", 10)) <= 4:
            factors.append(f"Air Quality Concern (AQI {stats.get('aqi', '-')})")

    # Also incorporate explicit property-level reported risks if present
    flood_rep = str(features.get("flood_risk", "Unknown"))
    landslide_rep = str(features.get("landslide_risk", "Unknown"))
    if flood_rep == "High":
        is_hazard = True
        prob_hazard = max(prob_hazard, 0.88)
        factors.append("Property reported High Flood Risk")
    if landslide_rep == "High":
        is_hazard = True
        prob_hazard = max(prob_hazard, 0.90)
        factors.append("Property reported High Landslide Risk")

    if not factors:
        factors.append("No major flood, landslide, or air quality hazard detected" if not is_hazard else "Combined spatial & regional hazard profile")

    return {
        "ok": True,
        "is_hazard": is_hazard,
        "hazard_label": "Under Hazard Risk" if is_hazard else "Safe / Low Hazard Risk",
        "risk_probability": round(prob_hazard * 100, 1),
        "risk_factors": factors,
        "model_accuracy": artifact.get("test_accuracy"),
        "model_source": "kerala_hazard_rf_50k",
    }
