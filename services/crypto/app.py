import base64
import binascii
import hashlib
import json
import os
import secrets
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from typing import Any

from cryptography.exceptions import InvalidTag
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

ALGORITHM = "AES-256-GCM"
NONCE_SIZE = 12
TAG_SIZE = 16
AAD = b"rizipisciculture:cycle-traceability:v1"


def canonical_bytes(payload: Any) -> bytes:
    return json.dumps(payload, sort_keys=True, separators=(",", ":"), ensure_ascii=False).encode("utf-8")


def sha256_hex(message: bytes) -> str:
    return hashlib.sha256(message).hexdigest()


def load_or_create_key() -> bytes:
    env_hex = os.environ.get("CRYPTO_AES_KEY_HEX")
    if env_hex:
        key = bytes.fromhex(env_hex)
        if len(key) != 32:
            raise ValueError("CRYPTO_AES_KEY_HEX must contain exactly 32 bytes.")
        return key

    key_dir = Path(os.environ.get("CRYPTO_KEY_DIR", str(Path(__file__).resolve().parent / "keys")))
    key_dir.mkdir(parents=True, exist_ok=True)
    key_path = key_dir / "aes_256_key.hex"

    if key_path.exists():
        key = bytes.fromhex(key_path.read_text(encoding="utf-8").strip())
        if len(key) != 32:
            raise ValueError(f"{key_path} must contain exactly 32 bytes.")
        return key

    key = secrets.token_bytes(32)
    key_path.write_text(key.hex(), encoding="utf-8")
    try:
        os.chmod(key_path, 0o600)
    except OSError:
        pass
    return key


class CryptoEngine:
    def __init__(self, secret_key: bytes) -> None:
        if len(secret_key) != 32:
            raise ValueError("AES-256-GCM requires a 32-byte key.")
        self.aes = AESGCM(secret_key)
        self.key_id = sha256_hex(secret_key)[:16]

    def encrypt_payload(self, payload: Any) -> dict[str, str]:
        data = canonical_bytes(payload)
        nonce = secrets.token_bytes(NONCE_SIZE)
        encrypted = self.aes.encrypt(nonce, data, AAD)
        ciphertext, tag = encrypted[:-TAG_SIZE], encrypted[-TAG_SIZE:]

        return {
            "algorithm": ALGORITHM,
            "sha256": sha256_hex(data),
            "ciphertext": base64.b64encode(ciphertext).decode("ascii"),
            "nonce": base64.b64encode(nonce).decode("ascii"),
            "tag": base64.b64encode(tag).decode("ascii"),
            "key_id": self.key_id,
        }

    def verify_payload(self, payload: Any, ciphertext: str, nonce: str, tag: str) -> dict[str, Any]:
        current_data = canonical_bytes(payload)
        result: dict[str, Any] = {
            "valid": False,
            "algorithm": ALGORITHM,
            "sha256_actuel": sha256_hex(current_data),
            "sha256_scelle": None,
        }

        try:
            nonce_bytes = base64.b64decode(nonce, validate=True)
            ciphertext_bytes = base64.b64decode(ciphertext, validate=True)
            tag_bytes = base64.b64decode(tag, validate=True)
            if len(nonce_bytes) != NONCE_SIZE or len(tag_bytes) != TAG_SIZE:
                return result
            sealed_data = self.aes.decrypt(nonce_bytes, ciphertext_bytes + tag_bytes, AAD)
        except (binascii.Error, InvalidTag, ValueError):
            return result

        result["valid"] = secrets.compare_digest(current_data, sealed_data)
        result["sha256_scelle"] = sha256_hex(sealed_data)

        return result


def make_handler(engine: CryptoEngine) -> type[BaseHTTPRequestHandler]:
    class CryptoHandler(BaseHTTPRequestHandler):
        def log_message(self, format: str, *args: Any) -> None:  # noqa: A002
            return

        def _send_json(self, status: int, body: dict[str, Any]) -> None:
            raw = json.dumps(body, ensure_ascii=False).encode("utf-8")
            self.send_response(status)
            self.send_header("Content-Type", "application/json; charset=utf-8")
            self.send_header("Content-Length", str(len(raw)))
            self.end_headers()
            self.wfile.write(raw)

        def _read_json(self) -> dict[str, Any] | None:
            try:
                length = int(self.headers.get("Content-Length", "0"))
            except ValueError:
                length = 0
            if length <= 0 or length > 2_000_000:
                self._send_json(400, {"error": "Invalid or missing request body."})
                return None
            try:
                parsed = json.loads(self.rfile.read(length).decode("utf-8"))
            except (UnicodeDecodeError, json.JSONDecodeError):
                self._send_json(400, {"error": "Malformed JSON body."})
                return None
            if not isinstance(parsed, dict):
                self._send_json(400, {"error": "JSON body must be an object."})
                return None
            return parsed

        def do_GET(self) -> None:  # noqa: N802
            if self.path == "/health":
                self._send_json(200, {
                    "status": "ok",
                    "algorithm": ALGORITHM,
                    "key_id": engine.key_id,
                })
                return
            self._send_json(404, {"error": "Not found"})

        def do_POST(self) -> None:  # noqa: N802
            body = self._read_json()
            if body is None:
                return

            if self.path == "/encrypt":
                if "payload" not in body:
                    self._send_json(422, {"error": "Missing 'payload' field."})
                    return
                self._send_json(200, engine.encrypt_payload(body["payload"]))
                return

            if self.path == "/verify":
                fields = ("ciphertext", "nonce", "tag")
                if "payload" not in body or any(not isinstance(body.get(field), str) for field in fields):
                    self._send_json(422, {
                        "error": "Fields 'payload', 'ciphertext', 'nonce' and 'tag' are required.",
                    })
                    return
                self._send_json(200, engine.verify_payload(
                    body["payload"],
                    body["ciphertext"],
                    body["nonce"],
                    body["tag"],
                ))
                return

            self._send_json(404, {"error": "Not found"})

    return CryptoHandler


def main() -> None:
    host = os.environ.get("CRYPTO_HOST", "127.0.0.1")
    port = int(os.environ.get("CRYPTO_PORT", "8090"))
    engine = CryptoEngine(load_or_create_key())
    server = ThreadingHTTPServer((host, port), make_handler(engine))
    print(f"RiziPisciculture Crypto Service ({ALGORITHM}) listening on http://{host}:{port}", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
