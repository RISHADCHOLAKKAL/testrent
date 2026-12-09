"""
Smart Content-Based Property Recommendation Engine using TF-IDF & Cosine Similarity
"""
import json
import sys
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity


def recommend_from_payload(payload: dict) -> list:
    props_list = payload.get("properties") or []
    query_tokens = [str(t).strip() for t in (payload.get("query_tokens") or []) if str(t).strip()]
    fav_ids = set(int(x) for x in (payload.get("favorite_ids") or []))
    limit = max(1, int(payload.get("limit") or 4))

    if not props_list:
        return []

    props = pd.DataFrame(props_list)
    for col in ["district", "locality", "property_type", "furnishing_status", "water_source"]:
        if col not in props.columns:
            props[col] = ""
        props[col] = props[col].fillna("").astype(str)
    if "bedrooms" not in props.columns:
        props["bedrooms"] = 2
    if "views_count" not in props.columns:
        props["views_count"] = 0

    props["profile_text"] = (
        props["district"] + " " +
        props["locality"] + " " +
        props["property_type"] + " " +
        props["bedrooms"].astype(str) + "bhk " +
        props["furnishing_status"] + " " +
        props["water_source"]
    ).str.strip()

    if fav_ids:
        fav_rows = props[props["id"].astype(int).isin(fav_ids)]
        if not fav_rows.empty:
            query_tokens.extend(fav_rows["profile_text"].tolist())

    if not query_tokens:
        top = props.sort_values("views_count", ascending=False).head(limit)
        return [
            {"property_id": int(r["id"]), "match_score": 75, "reason": "Popular verified listing"}
            for _, r in top.iterrows()
        ]

    corpus = props["profile_text"].tolist() + [" ".join(query_tokens)]
    vectorizer = TfidfVectorizer()
    matrix = vectorizer.fit_transform(corpus)
    sims = cosine_similarity(matrix[-1], matrix[:-1]).flatten()

    props["sim"] = sims
    props = props.sort_values(["sim", "views_count"], ascending=False).head(limit)

    results = []
    for _, r in props.iterrows():
        score = min(98, max(60, int(round(float(r["sim"]) * 100))))
        results.append({
            "property_id": int(r["id"]),
            "match_score": score,
            "reason": f"TF-IDF match for {r['district']} {r['property_type']}",
        })
    return results


if __name__ == "__main__":
    raw = sys.stdin.read().strip()
    if not raw and len(sys.argv) > 1:
        raw = sys.argv[1]
    data = json.loads(raw) if raw else {}
    print(json.dumps({"recommendations": recommend_from_payload(data), "algorithm": "tfidf_cosine_similarity"}))
