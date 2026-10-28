import os
from pathlib import Path

import sqlite3
from flask import Flask, flash, jsonify, redirect, render_template, request, url_for
from dotenv import load_dotenv
from supabase import Client, create_client

BASE_DIR = Path(__file__).resolve().parent
DB_PATH = BASE_DIR / "materials.db"
load_dotenv(BASE_DIR / ".env")

SUPABASE_URL = os.getenv("SUPABASE_URL", "").strip()
SUPABASE_KEY = os.getenv("SUPABASE_KEY", "").strip()
SUPABASE_TABLE = os.getenv("SUPABASE_TABLE", "materials")

app = Flask(__name__)
app.secret_key = os.getenv("SECRET_KEY", "change-this-secret-key-before-deployment")

supabase_client: Client | None = None
if SUPABASE_URL and SUPABASE_KEY:
    supabase_client = create_client(SUPABASE_URL, SUPABASE_KEY)

# Extend this list when adding new chemical elements or searchable attributes.
CHEMICAL_FIELDS = ["carbon", "silicon", "manganese", "chromium", "nickel", "molybdenum", "phosphorus", "sulfur"]


def is_supabase_enabled():
    return supabase_client is not None


def connect_db():
    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row
    return conn


def match_material(row, query, standard_filter, material_type_filter):
    if query:
        haystack = " ".join(
            str(row.get(field, "") or "")
            for field in [
                "material_code",
                "material_name",
                "standard",
                "description",
                "carbon",
                "silicon",
                "manganese",
                "chromium",
                "nickel",
                "molybdenum",
            ]
        ).lower()
        if query.lower() not in haystack:
            return False
    if standard_filter and (str(row.get("standard") or "").lower() != standard_filter.lower()):
        return False
    if material_type_filter and (str(row.get("material_type") or "").lower() != material_type_filter.lower()):
        return False
    return True


def fetch_materials(query="", standard="", material_type=""):
    if is_supabase_enabled():
        response = supabase_client.table(SUPABASE_TABLE).select("*").order("material_code", desc=False).execute()
        rows = response.data if hasattr(response, "data") else []
        filtered = [row for row in rows if match_material(row, query, standard, material_type)]
        return filtered

    filters = []
    values = []
    if query:
        like = f"%{query}%"
        filters.append("""(material_code LIKE ? OR material_name LIKE ? OR standard LIKE ?
                       OR description LIKE ? OR carbon LIKE ? OR silicon LIKE ? OR manganese LIKE ?
                       OR chromium LIKE ? OR nickel LIKE ? OR molybdenum LIKE ?)""")
        values.extend([like] * 10)
    if standard:
        filters.append("standard LIKE ?")
        values.append(f"%{standard}%")
    if material_type:
        filters.append("material_type = ?")
        values.append(material_type)

    sql = "SELECT * FROM materials"
    if filters:
        sql += " WHERE " + " AND ".join(filters)
    sql += " ORDER BY material_code COLLATE NOCASE"
    with connect_db() as conn:
        rows = conn.execute(sql, values).fetchall()
        return [dict(row) for row in rows]


def fetch_standards():
    if is_supabase_enabled():
        response = supabase_client.table(SUPABASE_TABLE).select("standard").execute()
        rows = response.data if hasattr(response, "data") else []
        standards = sorted({row.get("standard") for row in rows if row.get("standard")})
        return standards

    with connect_db() as conn:
        return [
            row["standard"]
            for row in conn.execute(
                "SELECT DISTINCT standard FROM materials WHERE standard IS NOT NULL AND standard != '' ORDER BY standard"
            ).fetchall()
        ]


def insert_material(data):
    if is_supabase_enabled():
        response = supabase_client.table(SUPABASE_TABLE).insert(data).execute()
        return response
    with connect_db() as conn:
        fields = [
            "material_code",
            "material_name",
            "standard",
            "material_type",
            "description",
            "carbon",
            "silicon",
            "manganese",
            "chromium",
            "nickel",
            "molybdenum",
            "phosphorus",
            "sulfur",
            "tensile_strength",
            "yield_strength",
            "elongation",
            "hardness",
            "source_note",
        ]
        columns = ", ".join(fields)
        placeholders = ", ".join(["?"] * len(fields))
        conn.execute(f"INSERT INTO materials ({columns}) VALUES ({placeholders})", [data[f] for f in fields])
        conn.commit()
        return None


def delete_material_record(material_id):
    if is_supabase_enabled():
        response = supabase_client.table(SUPABASE_TABLE).delete().eq("id", material_id).execute()
        return response
    with connect_db() as conn:
        conn.execute("DELETE FROM materials WHERE id = ?", (material_id,))
        conn.commit()
        return None


def init_db():
    if is_supabase_enabled():
        return
    with connect_db() as conn:
        conn.execute("""
        CREATE TABLE IF NOT EXISTS materials (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            material_code TEXT NOT NULL UNIQUE,
            material_name TEXT NOT NULL,
            standard TEXT,
            material_type TEXT,
            description TEXT,
            carbon TEXT,
            silicon TEXT,
            manganese TEXT,
            chromium TEXT,
            nickel TEXT,
            molybdenum TEXT,
            phosphorus TEXT,
            sulfur TEXT,
            tensile_strength TEXT,
            yield_strength TEXT,
            elongation TEXT,
            hardness TEXT,
            source_note TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
        """)
        count = conn.execute("SELECT COUNT(*) FROM materials").fetchone()[0]
        if count == 0:
            conn.executemany(
                """
                INSERT INTO materials
                (material_code, material_name, standard, material_type, description,
                 carbon, silicon, manganese, chromium, nickel, molybdenum,
                 phosphorus, sulfur, tensile_strength, yield_strength, elongation,
                 hardness, source_note)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                """,
                [
                    (
                        "SA GRADE C",
                        "SA-210 Grade C (Seamless Boiler Tube)",
                        "ASME SA-210 / ASTM A210",
                        "Carbon Steel",
                        "Seamless medium-carbon steel boiler and superheater tube.",
                        "0.35 max",
                        "0.10 min",
                        "0.29–1.06",
                        "—",
                        "—",
                        "—",
                        "0.035 max",
                        "0.035 max",
                        "485 MPa min",
                        "275 MPa min",
                        "30% min",
                        "179 HBW max",
                        "Example record based on uploaded ASTM A210/A210M-19; confirm ASME edition and units.",
                    ),
                    (
                        "SA-210 GRADE A-1",
                        "SA-210 Grade A-1 (Seamless Boiler Tube)",
                        "ASME SA-210 / ASTM A210",
                        "Carbon Steel",
                        "Seamless medium-carbon steel boiler and superheater tube.",
                        "0.27 max",
                        "0.10 min",
                        "0.93 max",
                        "—",
                        "—",
                        "—",
                        "0.035 max",
                        "0.035 max",
                        "415 MPa min",
                        "255 MPa min",
                        "30% min",
                        "143 HBW max",
                        "Example record based on uploaded ASTM A210/A210M-19; confirm ASME edition and units.",
                    ),
                    (
                        "T5",
                        "Grade T5 (Alloy Steel Tube)",
                        "ASTM A213/A213M-13",
                        "Alloy Steel",
                        "Seamless ferritic alloy-steel boiler, superheater and heat-exchanger tube.",
                        "0.15 max",
                        "0.50 max",
                        "0.30–0.60",
                        "4.00–6.00",
                        "—",
                        "0.45–0.65",
                        "0.025 max",
                        "0.025 max",
                        "—",
                        "—",
                        "—",
                        "—",
                        "Example record based on uploaded ASTM A213/A213M-13; verify against the applicable current edition.",
                    ),
                ],
            )
        conn.commit()


def ensure_extra_column(column_name, column_type="TEXT"):
    """Programmatically add a column if it does not exist. Use trusted names only."""
    allowed_types = {"TEXT", "INTEGER", "REAL", "NUMERIC"}
    if column_type.upper() not in allowed_types:
        raise ValueError("Unsupported column type")
    if not column_name.replace("_", "").isalnum():
        raise ValueError("Invalid column name")
    with connect_db() as conn:
        columns = {row["name"] for row in conn.execute("PRAGMA table_info(materials)")}
        if column_name not in columns:
            conn.execute(f'ALTER TABLE materials ADD COLUMN "{column_name}" {column_type.upper()}')
            conn.commit()


@app.route("/")
def index():
    q = request.args.get("q", "").strip()
    standard = request.args.get("standard", "").strip()
    material_type = request.args.get("material_type", "").strip()
    rows = fetch_materials(q, standard, material_type)
    standards = fetch_standards()

    selected_id = request.args.get("selected", type=int)
    selected = next((row for row in rows if row.get("id") == selected_id), rows[0] if rows else None)
    return render_template(
        "index.html",
        materials=rows,
        selected=selected,
        q=q,
        standards=standards,
        chosen_standard=standard,
        chosen_type=material_type,
    )


@app.route("/materials/add", methods=["POST"])
def add_material():
    fields = ["material_code", "material_name", "standard", "material_type", "description"] + CHEMICAL_FIELDS + [
        "tensile_strength", "yield_strength", "elongation", "hardness", "source_note"
    ]
    data = {field: request.form.get(field, "").strip() or None for field in fields}
    if not data["material_code"] or not data["material_name"]:
        flash("กรุณากรอกรหัสวัสดุและชื่อวัสดุ", "error")
        return redirect(url_for("index"))

    try:
        insert_material(data)
        flash("เพิ่มข้อมูลวัสดุเรียบร้อยแล้ว", "success")
    except Exception:
        if is_supabase_enabled():
            flash("ไม่สามารถเพิ่มข้อมูลวัสดุได้ กรุณาตรวจสอบข้อมูลและสิทธิ์ Supabase", "error")
        else:
            flash("รหัสวัสดุนี้มีอยู่แล้ว กรุณาใช้รหัสอื่น", "error")
    return redirect(url_for("index", q=data["material_code"]))


@app.route("/materials/<int:material_id>/delete", methods=["POST"])
def delete_material_route(material_id):
    delete_material_record(material_id)
    flash("ลบข้อมูลแล้ว", "success")
    return redirect(url_for("index"))


@app.route("/admin/add-column", methods=["POST"])
def add_column():
    name = request.form.get("column_name", "").strip().lower()
    kind = request.form.get("column_type", "TEXT").upper()
    try:
        ensure_extra_column(name, kind)
        flash(f"เพิ่มคอลัมน์ {name} แล้ว (หรือมีอยู่แล้ว)", "success")
    except ValueError as exc:
        flash(f"ไม่สามารถเพิ่มคอลัมน์ได้: {exc}", "error")
    return redirect(url_for("index"))


@app.route("/api/materials")
def api_materials():
    q = request.args.get("q", "").strip()
    rows = fetch_materials(q)
    return jsonify(rows)


if __name__ == "__main__":
    init_db()
    app.run(debug=True)
