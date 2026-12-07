#!/usr/bin/env python3
r"""
Copy ALL tables and ALL of their columns from PostgreSQL → SQLite.
Run from the project root (where .env lives).

- Tables are discovered automatically from PostgreSQL (public schema).
- Only tables that already exist in SQLite are copied (schema comes from migrations).
- Columns that exist in Postgres but not in SQLite are reported and skipped.
- Values are converted: datetime/date/time -> text, bool -> 0/1, Decimal -> float,
  dict/list (json/jsonb) -> JSON text, UUID/bytes handled explicitly.
"""
import os, sys, json, sqlite3, datetime, decimal, uuid
import psycopg2

# Windows consoles default to cp1252 and choke on the emoji below.
try:
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
except Exception:
    pass

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
ENV_PATH = os.path.join(os.path.dirname(BASE_DIR), ".env")

try:
    from dotenv import load_dotenv
except ImportError:  # python-dotenv not installed — use a minimal parser instead
    def load_dotenv(path=None, override=False):
        path = path or ENV_PATH
        if not os.path.exists(path):
            return False
        with open(path, encoding="utf-8") as fh:
            for line in fh:
                line = line.strip()
                if not line or line.startswith("#") or "=" not in line:
                    continue
                key, _, value = line.partition("=")
                key, value = key.strip(), value.strip().strip('"').strip("'")
                if override or key not in os.environ:
                    os.environ[key] = value
        return True

# Tables to skip (sqlite/runtime internals that must not be overwritten).
SKIP_TABLES = {"sqlite_sequence", "sqlite_stat1"}


def convert(value):
    """Convert a psycopg2 value to something sqlite3 can bind."""
    if value is None:
        return None
    if isinstance(value, bool):
        return int(value)
    if isinstance(value, (datetime.datetime, datetime.date, datetime.time)):
        return value.isoformat(sep=" ") if isinstance(value, datetime.datetime) else value.isoformat()
    if isinstance(value, (datetime.timedelta,)):
        return str(value)
    if isinstance(value, decimal.Decimal):
        return float(value)
    if isinstance(value, uuid.UUID):
        return str(value)
    if isinstance(value, (dict, list)):
        return json.dumps(value, ensure_ascii=False)
    if isinstance(value, memoryview):
        return bytes(value)
    if isinstance(value, (bytes, bytearray)):
        return sqlite3.Binary(bytes(value))
    return value


load_dotenv(ENV_PATH)

PG = dict(
    host=os.environ.get('DB_HOST'),
    port=os.environ.get('DB_PORT'),
    dbname=os.environ.get('DB_DATABASE'),
    user=os.environ.get('DB_USERNAME'),
    password=os.environ.get('DB_PASSWORD')
)

SQLITE_PATH = os.path.join(BASE_DIR, "database.sqlite")

# ─── connect ───
pg_conn = psycopg2.connect(**PG)
pg_cur = pg_conn.cursor()

sqlite_conn = sqlite3.connect(SQLITE_PATH)
sqlite_conn.execute("PRAGMA foreign_keys = OFF")
sqlite_cur = sqlite_conn.cursor()

# ─── discover PostgreSQL tables (public schema) ───
pg_cur.execute("""
    SELECT tablename
    FROM pg_tables
    WHERE schemaname = 'public'
    ORDER BY tablename
""")
pg_tables = [r[0] for r in pg_cur.fetchall() if r[0] not in SKIP_TABLES]

# ─── discover SQLite tables ───
sqlite_cur.execute("SELECT name FROM sqlite_master WHERE type = 'table'")
sqlite_tables = {r[0] for r in sqlite_cur.fetchall() if not r[0].startswith("sqlite_")}

copied_tables = []
skipped_tables = []

# ─── copy each table ───
for tbl in pg_tables:
    if tbl not in sqlite_tables:
        skipped_tables.append(tbl)
        print(f"⚠️  {tbl}: not present in SQLite (run migrations first), skipping")
        continue

    # SQLite columns (target schema)
    sqlite_cur.execute(f'PRAGMA table_info("{tbl}")')
    sqlite_cols = [c[1] for c in sqlite_cur.fetchall()]
    if not sqlite_cols:
        print(f"⚠️  {tbl}: no columns in SQLite, skipping")
        continue

    # PostgreSQL columns (source data)
    pg_cur.execute("""
        SELECT column_name
        FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = %s
        ORDER BY ordinal_position
    """, (tbl,))
    pg_cols = [r[0] for r in pg_cur.fetchall()]

    # copy only columns present in both
    cols = [c for c in sqlite_cols if c in pg_cols]
    if not cols:
        print(f"⚠️  {tbl}: no common columns, skipping")
        continue

    missing = [c for c in pg_cols if c not in sqlite_cols]
    if missing:
        print(f"ℹ️  {tbl}: columns in Postgres but not in SQLite (skipped): {', '.join(missing)}")

    col_list = ", ".join(f'"{c}"' for c in cols)
    ph = ", ".join("?" for _ in cols)
    sql = f'INSERT INTO "{tbl}" ({col_list}) VALUES ({ph})'

    # fetch from Postgres
    pg_cur.execute(f'SELECT {col_list} FROM "{tbl}"')
    rows = [tuple(convert(v) for v in row) for row in pg_cur.fetchall()]

    if not rows:
        sqlite_cur.execute(f'DELETE FROM "{tbl}"')
        sqlite_conn.commit()
        print(f"⏭  {tbl}: empty in Postgres (SQLite cleared)")
        continue

    # clear old data
    sqlite_cur.execute(f'DELETE FROM "{tbl}"')

    # bulk insert
    sqlite_cur.executemany(sql, rows)
    sqlite_conn.commit()
    copied_tables.append(tbl)
    print(f"✅  {tbl}: {len(rows)} row(s), {len(cols)} column(s) copied")

# ─── keep AUTOINCREMENT sequences in sync with max(id) ───
sqlite_cur.execute("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'sqlite_sequence'")
if sqlite_cur.fetchone():
    for tbl in copied_tables:
        sqlite_cur.execute(f'PRAGMA table_info("{tbl}")')
        info = sqlite_cur.fetchall()
        if not any(c[1] == "id" for c in info):
            continue
        sqlite_cur.execute(f'SELECT COALESCE(MAX("id"), 0) FROM "{tbl}"')
        max_id = sqlite_cur.fetchone()[0]
        sqlite_cur.execute("SELECT 1 FROM sqlite_sequence WHERE name = ?", (tbl,))
        if sqlite_cur.fetchone():
            sqlite_cur.execute("UPDATE sqlite_sequence SET seq = ? WHERE name = ?", (max_id, tbl))
        else:
            sqlite_cur.execute("INSERT INTO sqlite_sequence (name, seq) VALUES (?, ?)", (tbl, max_id))
    sqlite_conn.commit()

sqlite_conn.execute("PRAGMA foreign_keys = ON")

pg_conn.close()
sqlite_conn.close()

print(f"Done. Copied tables: {len(copied_tables)}; skipped (missing in SQLite): {len(skipped_tables)}.")
if skipped_tables:
    print("Skipped:", ", ".join(skipped_tables))
