"""
SMART HOME - Python Flask ML Microservice
Runs on http://127.0.0.1:5001 (Random Forest Fair Rent + TF-IDF Cosine Similarity Recommender)
"""
import re
from flask import Flask, jsonify, request
from predict import predict_fair_rent
from recommend import recommend_from_payload
from train_model import train_and_save

app = Flask(__name__)

DISTRICTS = [
    "Thiruvananthapuram", "Kollam", "Pathanamthitta", "Alappuzha",
    "Kottayam", "Idukki", "Ernakulam", "Thrissur",
    "Palakkad", "Malappuram", "Kozhikode", "Wayanad",
    "Kannur", "Kasaragod"
]
LOCALITY_TO_DISTRICT = {
    "kakkanad": "Ernakulam", "edappally": "Ernakulam", "kochi": "Ernakulam", "vyttila": "Ernakulam", "aluva": "Ernakulam",
    "kowdiar": "Thiruvananthapuram", "kazhakkoottam": "Thiruvananthapuram", "technopark": "Thiruvananthapuram", "trivandrum": "Thiruvananthapuram",
    "nellikkode": "Kozhikode", "calicut": "Kozhikode", "punkunnam": "Thrissur", "kalpetta": "Wayanad"
}


@app.route("/health", methods=["GET"])
def health():
    return jsonify({"status": "ok", "service": "smart_home_ml_25k"})


@app.route("/predict_rent", methods=["POST"])
def api_predict_rent():
    data = request.get_json(silent=True) or {}
    return jsonify(predict_fair_rent(data))


@app.route("/recommend", methods=["POST"])
def api_recommend():
    data = request.get_json(silent=True) or {}
    recs = recommend_from_payload(data)
    return jsonify({"recommendations": recs, "algorithm": "tfidf_cosine_similarity"})


@app.route("/nl_search", methods=["POST"])
def api_nl_search():
    data = request.get_json(silent=True) or {}
    q = str(data.get("query", "")).lower().strip()
    filters = {}

    m_bhk = re.search(r"(\d+)\s*bhk", q)
    if m_bhk:
        filters["bedrooms"] = int(m_bhk.group(1))

    m_rent = re.search(r"(?:under|below|max|<|upto)\s*(?:rs\.?|₹)?\s*(\d+(?:\.\d+)?)\s*(k)?", q)
    if m_rent:
        val = float(m_rent.group(1))
        if m_rent.group(2):
            val *= 1000
        filters["max_rent"] = int(val)

    for ptype in ["House", "Apartment", "Villa", "Flat", "Room", "PG", "Hostel"]:
        if ptype.lower() in q:
            filters["property_type"] = ptype
            break

    for d in DISTRICTS:
        if d.lower() in q:
            filters["district"] = d
            break

    for loc, dist in LOCALITY_TO_DISTRICT.items():
        if loc in q:
            filters["locality"] = loc.capitalize()
            filters.setdefault("district", dist)
            break

    if "well" in q:
        filters["water_source"] = "Well"
    elif "borewell" in q:
        filters["water_source"] = "Borewell"
    elif "pipeline" in q:
        filters["water_source"] = "Pipeline"

    if "family" in q:
        filters["family_only"] = "1"
    if "bachelor" in q:
        filters["bachelor_policy"] = "1"
    if "student" in q:
        filters["student_policy"] = "1"
    if "pet" in q:
        filters["pet_policy"] = "1"
    if "fully furnished" in q or "furnished" in q:
        filters["furnishing_status"] = "Fully-Furnished" if "fully" in q else "Semi-Furnished"

    return jsonify({"ok": True, "filters": filters, "source": "python_nlp"})


@app.route("/generate_description", methods=["POST"])
def api_generate_description():
    d = request.get_json(silent=True) or {}
    bhk = d.get("bedrooms", 2)
    ptype = d.get("property_type", "House")
    furn = d.get("furnishing_status", "Semi-Furnished")
    loc = d.get("locality", "prime residential area")
    dist = d.get("district", "Kerala")
    area = d.get("built_up_area", 1100)
    water = d.get("water_source", "Pipeline")
    parking = d.get("parking_availability", "Car")

    desc = (
        f"Well-maintained {bhk}BHK {furn.lower()} {ptype.lower()} spanning {area} sq.ft in {loc}, {dist}. "
        f"Features reliable {water.lower()} water supply, {parking.lower()} parking, and convenient access to schools, hospitals, and public transport. "
        f"Ideal for peaceful residential living with transparent rental terms and verified KSEB connection."
    )
    return jsonify({"ok": True, "description": desc, "source": "python_ml_template"})


@app.route("/train", methods=["POST"])
def api_train():
    art = train_and_save()
    return jsonify({
        "ok": True,
        "total_rows": art.get("total_rows", 0),
        "r2_score": art.get("r2_score"),
        "mae": art.get("mae"),
    })


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5001, debug=False)
