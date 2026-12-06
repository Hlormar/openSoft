#!/usr/bin/env python3
r"""
Copy selected tables from PostgreSQL → SQLite.
Run from the project root (where .env lives).
"""
import os, sys, sqlite3, psycopg2
from dotenv import load_dotenv

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
ENV_PATH = os.path.join(BASE_DIR, ".env")

TABLES = ["migrations", "users", "Fractions", "website_dates"]


load_dotenv()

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
sqlite_cur = sqlite_conn.cursor()

# ─── copy each table ───
for tbl in TABLES:
    # columns (skip sqlite internal ones)
    sqlite_cur.execute(f'PRAGMA table_info("{tbl}")')
    cols = [c[1] for c in sqlite_cur.fetchall()]
    if not cols:
        print(f"⚠️  {tbl}: no columns in SQLite, skipping")
        continue

    col_list = ", ".join(f'"{c}"' for c in cols)
    ph = ", ".join("?" for _ in cols)
    sql = f'INSERT INTO "{tbl}" ({col_list}) VALUES ({ph})'

    # fetch from Postgres
    pg_cur.execute(f'SELECT {col_list} FROM "{tbl}"')
    rows = pg_cur.fetchall()

    if not rows:
        print(f"⏭  {tbl}: empty in Postgres")
        continue

    # clear old data
    sqlite_cur.execute(f'DELETE FROM "{tbl}"')

    # bulk insert
    sqlite_cur.executemany(sql, rows)
    sqlite_conn.commit()
    print(f"✅  {tbl}: {len(rows)} row(s) copied")

pg_conn.close()
sqlite_conn.close()
print("Done.")