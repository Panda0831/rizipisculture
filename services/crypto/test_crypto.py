import json
import threading
import unittest
import urllib.request
from http.server import ThreadingHTTPServer

from app import ALGORITHM, CryptoEngine, make_handler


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

    def test_aes_gcm_encrypts_payload_and_verifies_unchanged_data(self) -> None:
        health = self._request("GET", "/health")
        self.assertEqual("ok", health["status"])
        self.assertEqual(ALGORITHM, health["algorithm"])

        payload = {
            "cycle_id": 7,
            "recoltes": [{"quantite_kg": 120.5}],
            "ventes": [{"montant_total": 900000}],
        }
        sealed = self._request("POST", "/encrypt", {"payload": payload})
        self.assertEqual(ALGORITHM, sealed["algorithm"])
        self.assertEqual(64, len(sealed["sha256"]))
        self.assertTrue(sealed["ciphertext"])
        self.assertTrue(sealed["nonce"])
        self.assertTrue(sealed["tag"])

        verified = self._request("POST", "/verify", {
            "payload": payload,
            "ciphertext": sealed["ciphertext"],
            "nonce": sealed["nonce"],
            "tag": sealed["tag"],
        })
        self.assertTrue(verified["valid"])
        self.assertEqual(sealed["sha256"], verified["sha256_actuel"])
        self.assertEqual(sealed["sha256"], verified["sha256_scelle"])

    def test_aes_gcm_detects_changed_payload_and_ciphertext(self) -> None:
        payload = {"cycle_id": 7, "effectif": 42}
        sealed = self._request("POST", "/encrypt", {"payload": payload})

        changed_payload = self._request("POST", "/verify", {
            "payload": {"cycle_id": 7, "effectif": 41},
            "ciphertext": sealed["ciphertext"],
            "nonce": sealed["nonce"],
            "tag": sealed["tag"],
        })
        self.assertFalse(changed_payload["valid"])
        self.assertNotEqual(sealed["sha256"], changed_payload["sha256_actuel"])

        ciphertext = sealed["ciphertext"]
        replacement = "A" if ciphertext[0] != "A" else "B"
        changed_ciphertext = self._request("POST", "/verify", {
            "payload": payload,
            "ciphertext": replacement + ciphertext[1:],
            "nonce": sealed["nonce"],
            "tag": sealed["tag"],
        })
        self.assertFalse(changed_ciphertext["valid"])

        tag = sealed["tag"]
        replacement = "A" if tag[0] != "A" else "B"
        changed_tag = self._request("POST", "/verify", {
            "payload": payload,
            "ciphertext": sealed["ciphertext"],
            "nonce": sealed["nonce"],
            "tag": replacement + tag[1:],
        })
        self.assertFalse(changed_tag["valid"])

    def test_engine_requires_a_256_bit_key(self) -> None:
        with self.assertRaises(ValueError):
            CryptoEngine(b"too short")


if __name__ == "__main__":
    unittest.main()
