"""Offline regression tests for automatic Overture release discovery."""
import io
import json
import sys
import unittest
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
from overture_release import fetch_latest_release, resolve_release


class ReleaseResolutionTests(unittest.TestCase):
    def mocked_response(self, payload):
        response = io.BytesIO(json.dumps(payload).encode("utf-8"))
        response.__enter__ = lambda: response  # BytesIO already supports a context manager
        return response

    def test_reads_latest_from_stac(self):
        with patch("overture_release.urllib.request.urlopen", return_value=io.BytesIO(
            b'{"latest":"2026-11-18.0"}'
        )):
            self.assertEqual(fetch_latest_release(), "2026-11-18.0")

    def test_trailing_slash_is_supported(self):
        with patch("overture_release.urllib.request.urlopen", return_value=io.BytesIO(
            b'{"latest":"2026-11-18.0/"}'
        )):
            self.assertEqual(fetch_latest_release(), "2026-11-18.0")

    def test_legacy_release_is_replaced_automatically(self):
        with patch("overture_release.fetch_latest_release", return_value="2026-11-18.0"):
            self.assertEqual(resolve_release("2026-09-23.1"), "2026-11-18.0")

    def test_default_uses_latest(self):
        with patch("overture_release.fetch_latest_release", return_value="2026-11-18.0"):
            self.assertEqual(resolve_release(), "2026-11-18.0")

    def test_invalid_or_missing_release_fails_closed(self):
        for data in ({}, {"latest": "../bad"}, {"latest": 123}, []):
            with self.subTest(data=data):
                with patch("overture_release.urllib.request.urlopen", return_value=io.BytesIO(
                    json.dumps(data).encode("utf-8")
                )):
                    with self.assertRaises(RuntimeError):
                        fetch_latest_release()

    def test_stac_timeout_does_not_use_expired_release(self):
        with patch("overture_release.urllib.request.urlopen", side_effect=TimeoutError("timeout")):
            with self.assertRaisesRegex(RuntimeError, "STAC indisponivel"):
                resolve_release("2026-09-23.1")


if __name__ == "__main__":
    unittest.main()
