import json
import threading
import unittest
import urllib.request
from http.server import ThreadingHTTPServer

from app import CryptoEngine, hmac_sha256_hex, make_handler, sha256_hex


class CryptoServiceTest(unittest.TestCase):
    def setUp(self) -> None:
        self.engine = CryptoEngine(bytes.fromhex("0b" * 32))
        self.server = ThreadingHTTPServer(("127.0.0.1", 0), make_handler(self.engine))
        self.port = self.server.server_address[1]
        self.thread = threading.Thread(target=self.server.serve_forever, daemon=True)
        self.thread.start()

    def tearDown(self) -> None:
        self.server.shutdown()
        self.server.server_close()

    def _request(self, method: str, path: str, body: dict | None = None) -> dict:
        data = json.dumps(body).encode("utf-8") if body is not None else None
        req = urllib.request.Request(
            f"http://127.0.0.1:{self.port}{path}",
            data=data,
            method=method,
            headers={"Content-Type": "application/json"} if data is not None else {},
        )
        with urllib.request.urlopen(req, timeout=5) as resp:
            return json.loads(resp.read().decode("utf-8"))

    def test_sha256_nist_vectors(self) -> None:
        self.assertEqual(
            "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855",
            sha256_hex(b""),
        )
        self.assertEqual(
            "ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad",
            sha256_hex(b"abc"),
        )
        # RFC 4231 Test Case 2: HMAC-SHA256("Jefe", "what do ya want for nothing?")
        self.assertEqual(
            "5bdcc146bf60754e6a042426089575c75a003f089d2739839dec58b964ec3843",
            hmac_sha256_hex(b"Jefe", b"what do ya want for nothing?"),
        )

    def test_sign_and_verify_detects_tampering(self) -> None:
        health = self._request("GET", "/health")
        self.assertEqual("ok", health["status"])

        payload = {"cycle_id": 7, "recoltes": [{"quantite_kg": 120.5}], "ventes": [{"montant_total": 900000}]}
        signed = self._request("POST", "/sign", {"payload": payload})
        self.assertEqual("HMAC-SHA256 (from scratch)", signed["algorithm"])
        self.assertEqual(64, len(signed["sha256"]))
        self.assertEqual(64, len(signed["signature_hex"]))

        verified = self._request("POST", "/verify", {
            "payload": payload,
            "signature_hex": signed["signature_hex"],
        })
        self.assertTrue(verified["valid"])
        self.assertEqual(signed["sha256"], verified["sha256"])

        tampered = {"cycle_id": 7, "recoltes": [{"quantite_kg": 121.0}], "ventes": [{"montant_total": 900000}]}
        rejected = self._request("POST", "/verify", {
            "payload": tampered,
            "signature_hex": signed["signature_hex"],
        })
        self.assertFalse(rejected["valid"])
        self.assertNotEqual(signed["sha256"], rejected["sha256"])


if __name__ == "__main__":
    unittest.main()
