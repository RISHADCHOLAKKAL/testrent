"""
Smart Content-Based Property Recommendation Engine using TF-IDF & Cosine Similarity
"""
import mysql.connector
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

DB_CONFIG = {
    "host": "127.0.0.1",
    "user": "root",
    "password": "",
    "database": "smart_home_db",
}


def recommend_for_user(user_id: int, limit: int = 4) -> list:
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        props = pd.read_sql(
            """
            SELECT id, title, district, locality, property_type, bedrooms, monthly_rent, furnishing_status, water_source, views_count
            FROM properties
            WHERE is_expired_hidden = 0 AND approval_status = 'approved'
              AND lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
            """,
            conn,
        )
        if props.empty:
            conn.close()
            return []

        favs = pd.read_sql("SELECT property_id FROM favorites WHERE user_id = %s", conn, params=(user_id,))
        searches = pd.read_sql(
            "SELECT district, property_type, bhk, max_rent FROM search_logs WHERE user_id = %s ORDER BY created_at DESC LIMIT 5",
            conn,
            params=(user_id,),
        )
        conn.close()
    except Exception:
        return []

    props["profile_text"] = (
        props["district"].fillna("") + " " +
        props["locality"].fillna("") + " " +
        props["property_type"].fillna("") + " " +
        props["bedrooms"].astype(str) + "bhk " +
        props["furnishing_status"].fillna("") + " " +
        props["water_source"].fillna("")
    )

    query_tokens = []
    if not searches.empty:
        for _, s in searches.iterrows():
            if s["district"]:
                query_tokens.append(str(s["district"]))
            if s["property_type"]:
                query_tokens.append(str(s["property_type"]))
            if pd.notna(s["bhk"]):
                query_tokens.append(f"{int(s['bhk'])}bhk")

    fav_ids = set(favs["property_id"].tolist()) if not favs.empty else set()
    if fav_ids:
        fav_rows = props[props["id"].isin(fav_ids)]
        query_tokens.extend(fav_rows["profile_text"].tolist())

    if not query_tokens:
        top = props.sort_values("views_count", ascending=False).head(limit)
        return [
            {"property_id": int(r["id"]), "match_score": 75, "reason": "Popular verified listing"}
            for _, r in top.iterrows()
        ]

    vectorizer = TfidfVectorizer()
    matrix = vectorizer.fit_transform(props["profile_text"].tolist() + [" ".join(query_tokens)])
    sims = cosine_similarity(matrix[-1], matrix[:-1]).flatten()
    props["sim"] = sims
    props = props.sort_values(["sim", "views_count"], ascending=False).head(limit)

    results = []
    for _, r in props.iterrows():
        score = min(98, max(60, int(round(float(r["sim"]) * 100))))
        results.append({
            "property_id": int(r["id"]),
            "match_score": score,
            "reason": f"Matches your interest in {r['district']} {r['property_type']}",
        })
    return results

