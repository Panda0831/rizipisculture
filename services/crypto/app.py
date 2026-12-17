import json
import os
import secrets
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from typing import Any

ALGORITHM = "HMAC-SHA256 (from scratch)"

# Constantes initiales FIPS 180-4 (premiers 32 bits des parties fractionnaires des racines carrées des 8 premiers nombres premiers)
_H0 = (
    0x6A09E667, 0xBB67AE85, 0x3C6EF372, 0xA54FF53A,
    0x510E527F, 0x9B05688C, 0x1F83D9AB, 0x5BE0CD19,
)

# Constantes de tour FIPS 180-4 (racines cubiques des 64 premiers nombres premiers)
_K = (
    0x428A2F98, 0x71374491, 0xB5C0FBCF, 0xE9B5DBA5, 0x3956C25B, 0x59F111F1, 0x923F82A4, 0xAB1C5ED5,
    0xD807AA98, 0x12835B01, 0x243185BE, 0x550C7DC3, 0x72BE5D74, 0x80DEB1FE, 0x9BDC06A7, 0xC19BF174,
    0xE49B69C1, 0xEFBE4786, 0x0FC19DC6, 0x240CA1CC, 0x2DE92C6F, 0x4A7484AA, 0x5CB0A9DC, 0x76F988DA,
    0x983E5152, 0xA831C66D, 0xB00327C8, 0xBF597FC7, 0xC6E00BF3, 0xD5A79147, 0x06CA6351, 0x14292967,
    0x27B70A85, 0x2E1B2138, 0x4D2C6DFC, 0x53380D13, 0x650A7354, 0x766A0ABB, 0x81C2C92E, 0x92722C85,
    0xA2BFE8A1, 0xA81A664B, 0xC24B8B70, 0xC76C51A3, 0xD192E819, 0xD6990624, 0xF40E3585, 0x106AA070,
    0x19A4C116, 0x1E376C08, 0x2748774C, 0x34B0BCB5, 0x391C0CB3, 0x4ED8AA4A, 0x5B9CCA4F, 0x682E6FF3,
    0x748F82EE, 0x78A5636F, 0x84C87814, 0x8CC70208, 0x90BEFFFA, 0xA4506CEB, 0xBEF9A3F7, 0xC67178F2,
)

_MASK32 = 0xFFFFFFFF


def _rotr(x: int, n: int) -> int:
    return ((x >> n) | (x << (32 - n))) & _MASK32


def sha256_bytes(message: bytes) -> bytes:
    """Implémentation FIPS 180-4 de SHA-256 sans aucun module cryptographique."""
    bit_len = len(message) * 8
    padded = bytearray(message)
    padded.append(0x80)
    while (len(padded) % 64) != 56:
        padded.append(0x00)
    padded.extend(bit_len.to_bytes(8, "big"))

    h0, h1, h2, h3, h4, h5, h6, h7 = _H0

    for offset in range(0, len(padded), 64):
        chunk = padded[offset:offset + 64]
        w = [int.from_bytes(chunk[i:i + 4], "big") for i in range(0, 64, 4)]

        for i in range(16, 64):
            s0 = _rotr(w[i - 15], 7) ^ _rotr(w[i - 15], 18) ^ (w[i - 15] >> 3)
            s1 = _rotr(w[i - 2], 17) ^ _rotr(w[i - 2], 19) ^ (w[i - 2] >> 10)
            w.append((w[i - 16] + s0 + w[i - 7] + s1) & _MASK32)

        a, b, c, d, e, f, g, h = h0, h1, h2, h3, h4, h5, h6, h7

        for i in range(64):
            s1 = _rotr(e, 6) ^ _rotr(e, 11) ^ _rotr(e, 25)
            ch = (e & f) ^ ((~e) & g)
            temp1 = (h + s1 + ch + _K[i] + w[i]) & _MASK32
            s0 = _rotr(a, 2) ^ _rotr(a, 13) ^ _rotr(a, 22)
            maj = (a & b) ^ (a & c) ^ (b & c)
            temp2 = (s0 + maj) & _MASK32

            h = g
            g = f
            f = e
            e = (d + temp1) & _MASK32
            d = c
            c = b
            b = a
            a = (temp1 + temp2) & _MASK32

        h0 = (h0 + a) & _MASK32
        h1 = (h1 + b) & _MASK32
        h2 = (h2 + c) & _MASK32
        h3 = (h3 + d) & _MASK32
        h4 = (h4 + e) & _MASK32
        h5 = (h5 + f) & _MASK32
        h6 = (h6 + g) & _MASK32
        h7 = (h7 + h) & _MASK32

    return b"".join(val.to_bytes(4, "big") for val in (h0, h1, h2, h3, h4, h5, h6, h7))


def sha256_hex(message: bytes) -> str:
    return sha256_bytes(message).hex()


def hmac_sha256_hex(key: bytes, message: bytes) -> str:
    """Implémentation RFC 2104 de HMAC-SHA256 basée sur sha256_bytes."""
    block_size = 64
    if len(key) > block_size:
        key = sha256_bytes(key)
    key = key.ljust(block_size, b"\x00")

    o_key_pad = bytes(b ^ 0x5C for b in key)
    i_key_pad = bytes(b ^ 0x36 for b in key)

    inner = sha256_bytes(i_key_pad + message)
    return sha256_bytes(o_key_pad + inner).hex()


def constant_time_equals(a: str, b: str) -> bool:
    if len(a) != len(b):
        return False
    diff = 0
    for ca, cb in zip(a.encode("utf-8"), b.encode("utf-8")):
        diff |= ca ^ cb
    return diff == 0


def canonical_bytes(payload: Any) -> bytes:
    """Sérialisation JSON déterministe."""
    return json.dumps(payload, sort_keys=True, separators=(",", ":"), ensure_ascii=False).encode("utf-8")


def load_or_create_secret() -> bytes:
    env_hex = os.environ.get("CRYPTO_HMAC_SECRET_HEX")
    if env_hex:
        return bytes.fromhex(env_hex)

    key_dir = Path(os.environ.get("CRYPTO_KEY_DIR", str(Path(__file__).resolve().parent / "keys")))
    key_dir.mkdir(parents=True, exist_ok=True)
    key_path = key_dir / "hmac_secret.hex"

    if key_path.exists():
        return bytes.fromhex(key_path.read_text(encoding="utf-8").strip())

    secret = secrets.token_bytes(32)
    key_path.write_text(secret.hex(), encoding="utf-8")
    try:
        os.chmod(key_path, 0o600)
    except OSError:
        pass
    return secret


class CryptoEngine:
    def __init__(self, secret_key: bytes) -> None:
        self.secret_key = secret_key

    def key_fingerprint(self) -> str:
        return sha256_hex(self.secret_key)[:16]

    def sign_payload(self, payload: Any) -> dict[str, str]:
        data = canonical_bytes(payload)
        return {
            "algorithm": ALGORITHM,
            "sha256": sha256_hex(data),
            "signature_hex": hmac_sha256_hex(self.secret_key, data),
            "key_id": self.key_fingerprint(),
        }

    def verify_payload(self, payload: Any, signature_hex: str) -> dict[str, Any]:
        data = canonical_bytes(payload)
        expected = hmac_sha256_hex(self.secret_key, data)
        return {
            "valid": constant_time_equals(expected, signature_hex.lower()),
            "algorithm": ALGORITHM,
            "sha256": sha256_hex(data),
        }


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
            length = int(self.headers.get("Content-Length", "0"))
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
                    "key_id": engine.key_fingerprint(),
                })
                return
            self._send_json(404, {"error": "Not found"})

        def do_POST(self) -> None:  # noqa: N802
            body = self._read_json()
            if body is None:
                return

            if self.path == "/sign":
                if "payload" not in body:
                    self._send_json(422, {"error": "Missing 'payload' field."})
                    return
                self._send_json(200, engine.sign_payload(body["payload"]))
                return

            if self.path == "/verify":
                if "payload" not in body or not isinstance(body.get("signature_hex"), str):
                    self._send_json(422, {"error": "Fields 'payload' and 'signature_hex' are required."})
                    return
                self._send_json(200, engine.verify_payload(body["payload"], body["signature_hex"]))
                return

            self._send_json(404, {"error": "Not found"})

    return CryptoHandler


def main() -> None:
    host = os.environ.get("CRYPTO_HOST", "127.0.0.1")
    port = int(os.environ.get("CRYPTO_PORT", "8090"))
    engine = CryptoEngine(load_or_create_secret())
    server = ThreadingHTTPServer((host, port), make_handler(engine))
    print(f"RiziPisciculture Crypto Service ({ALGORITHM}) listening on http://{host}:{port}", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
