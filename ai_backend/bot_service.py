import os
import sys
from urllib.parse import urlparse, unquote

try:
    sys.stdout.reconfigure(encoding="utf-8")
    sys.stderr.reconfigure(encoding="utf-8")
except Exception:
    pass

try:
    import psycopg
except ImportError:
    psycopg = None


def get_database_url() -> str:
    return (
        os.environ.get("DATABASE_URL")
        or os.environ.get("POSTGRES_URL")
        or ""
    ).strip()


def fetch_gemini_api_key_from_db(database_url: str) -> str:
    if not database_url or psycopg is None:
        return ""
    try:
        parsed = urlparse(database_url)
        conn_kwargs = {}
        if parsed.hostname:
            conn_kwargs["host"] = parsed.hostname
        if parsed.port:
            conn_kwargs["port"] = parsed.port
        if parsed.path and parsed.path != "/":
            conn_kwargs["dbname"] = unquote(parsed.path.lstrip("/"))
        if parsed.username:
            conn_kwargs["user"] = unquote(parsed.username)
        if parsed.password:
            conn_kwargs["password"] = unquote(parsed.password)

        with psycopg.connect(**conn_kwargs) as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT COALESCE(NULLIF(gemini_api_key, ''), NULLIF(setting_value, ''))
                    FROM settings
                    WHERE (gemini_api_key IS NOT NULL AND gemini_api_key <> '')
                       OR setting_key = 'gemini_api_key'
                    ORDER BY id DESC
                    LIMIT 1
                    """
                )
                row = cur.fetchone()
                if row and row[0]:
                    return str(row[0]).strip()
    except Exception as exc:
        print(f"Warning: could not read gemini_api_key from PostgreSQL: {exc}", file=sys.stderr)
    return ""


def get_gemini_api_key() -> str:
    env_key = (
        os.environ.get("GEMINI_API_KEY")
        or os.environ.get("GOOGLE_API_KEY")
        or ""
    ).strip()
    if env_key:
        return env_key
    return fetch_gemini_api_key_from_db(get_database_url())


def format_thai_reply(text: str) -> str:
    clean_text = (text or "").strip()
    if not clean_text:
        return "ขออภัย ยังไม่มีข้อมูลคำตอบสำหรับคำถามนี้ครับ"
    return clean_text.encode("utf-8", errors="replace").decode("utf-8")


def main() -> None:
    database_url = get_database_url()
    gemini_api_key = get_gemini_api_key()

    sample_message = format_thai_reply("พร้อมให้บริการผู้ช่วย BCatMart บน PostgreSQL แล้วครับ")
    print(sample_message)
    print(f"DB configured: {bool(database_url)} | Gemini key loaded: {bool(gemini_api_key)}")


if __name__ == "__main__":
    main()