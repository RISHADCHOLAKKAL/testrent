"""
SMART HOME – Python Flask ML Microservice
Runs on http://127.0.0.1:5001
"""
from flask import Flask, jsonify, request
from predict import predict_fair_rent
from recommend import recommend_for_user
from train_model import train_and_save

app = Flask(__name__)


@app.route("/health", methods=["GET"])
def health():
    return jsonify({"status": "ok", "service": "smart_home_ml"})


@app.route("/predict_rent", methods=["POST"])
def api_predict_rent():
    data = request.get_json(silent=True) or {}
    result = predict_fair_rent(data)
    return jsonify(result)


@app.route("/recommend", methods=["POST"])
def api_recommend():
    data = request.get_json(silent=True) or {}
    user_id = int(data.get("user_id", 0))
    limit = int(data.get("limit", 4))
    recs = recommend_for_user(user_id, limit)
    return jsonify({"recommendations": recs, "algorithm": "tfidf_cosine_similarity"})


@app.route("/train", methods=["POST"])
def api_train():
    art = train_and_save()
    return jsonify({"ok": True, "db_rows": art["db_rows"], "is_preliminary": art["is_preliminary"]})


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5001, debug=False)

