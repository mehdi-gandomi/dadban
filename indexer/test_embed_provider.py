"""OpenAI-compatible provider embedding via the Python worker.

A local mock stands in for AvalAI (same /embeddings shape): no live key
and none of mehdi's credit is spent. Proves the worker sends the panel's
model/dimensions/key, preserves order, normalizes, and never leaks the
key in errors.
"""
import json, math, os, sys, threading, unittest
from http.server import BaseHTTPRequestHandler, HTTPServer
sys.path.insert(0, os.path.dirname(__file__))
from worker_core import WorkerError, embed_provider

SEEN = {}

class MockAvalAI(BaseHTTPRequestHandler):
    def log_message(self, *a):
        pass

    def do_POST(self):
        body = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
        SEEN.update(path=self.path, auth=self.headers.get("Authorization"), body=body)
        if body["model"] == "bad-model":
            self.send_response(401)
            self.end_headers()
            self.wfile.write(b'{"error":"unauthorized"}')
            return
        # Deterministic semantic-ish vectors, returned out of order on purpose.
        def vec(t):
            return [float(len(t)), float(t.count("تسمه")), float(t.count("روغن")), 1.0]
        data = [{"index": i, "embedding": vec(t)}
                for i, t in reversed(list(enumerate(body["input"])))]
        payload = json.dumps({"data": data,
                              "usage": {"total_tokens": 42}}).encode()
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(payload)))
        self.end_headers()
        self.wfile.write(payload)

class EmbedProviderTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.server = HTTPServer(("127.0.0.1", 0), MockAvalAI)
        cls.base = f"http://127.0.0.1:{cls.server.server_address[1]}/v1"
        threading.Thread(target=cls.server.serve_forever, daemon=True).start()

    @classmethod
    def tearDownClass(cls):
        cls.server.shutdown()

    def test_avalai_shape_order_and_key(self):
        r = embed_provider(["تسمه چرخ", "روغن‌کاری چرخ"], self.base,
                           "text-embedding-3-small", "sk-test-secret",
                           dimensions=4, provider="avalai")
        self.assertEqual(SEEN["path"], "/v1/embeddings")
        self.assertEqual(SEEN["auth"], "Bearer sk-test-secret")
        self.assertEqual(SEEN["body"]["model"], "text-embedding-3-small")
        self.assertEqual(SEEN["body"]["dimensions"], 4)
        self.assertEqual(r["dim"], 4)
        self.assertEqual(r["usage_tokens"], 42)
        # Order restored despite reversed provider rows; unit norm.
        self.assertGreater(r["embeddings"][0][1], 0)
        self.assertGreater(r["embeddings"][1][2], 0)
        for v in r["embeddings"]:
            self.assertAlmostEqual(math.sqrt(sum(x * x for x in v)), 1.0, places=5)
        self.assertNotIn("sk-test-secret", json.dumps(r))

    def test_error_never_leaks_key(self):
        with self.assertRaises(WorkerError) as ctx:
            embed_provider(["x"], self.base, "bad-model", "sk-test-secret",
                           provider="avalai")
        self.assertNotIn("sk-test-secret", ctx.exception.message_fa)
        self.assertIn("401", ctx.exception.message_fa)

    def test_bad_config(self):
        with self.assertRaises(WorkerError):
            embed_provider(["x"], "", "", None)

if __name__ == "__main__":
    unittest.main()

class EmbedLogicTest(unittest.TestCase):
    """Cache, retry, cost cap and 400 batch-splitting (Laravel parity)."""
    @classmethod
    def setUpClass(cls):
        cls.calls = []
        outer = cls
        class H(BaseHTTPRequestHandler):
            def log_message(self, *a): pass
            def do_POST(self):
                body = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
                outer.calls.append(body)
                if body["model"] == "flaky" and len(outer.calls) < 3:
                    self.send_response(503); self.end_headers(); return
                if body["model"] == "strict" and len(body["input"]) > 1:
                    self.send_response(400); self.end_headers(); return
                data = [{"index": i, "embedding": [1.0, float(len(t))]}
                        for i, t in enumerate(body["input"])]
                payload = json.dumps({"data": data, "usage": {"total_tokens": 3}}).encode()
                self.send_response(200)
                self.send_header("Content-Length", str(len(payload))); self.end_headers()
                self.wfile.write(payload)
        cls.server = HTTPServer(("127.0.0.1", 0), H)
        cls.base = f"http://127.0.0.1:{cls.server.server_address[1]}/v1"
        threading.Thread(target=cls.server.serve_forever, daemon=True).start()

    @classmethod
    def tearDownClass(cls):
        cls.server.shutdown()

    def test_cache_scoped_per_tenant(self):
        type(self).calls.clear()
        embed_provider(["متن یک"], self.base, "m1", "k", cache_scope="1:1")
        r = embed_provider(["متن یک"], self.base, "m1", "k", cache_scope="1:1")
        self.assertEqual(r["cached"], 1)
        embed_provider(["متن یک"], self.base, "m1", "k", cache_scope="2:2")
        self.assertEqual(len(type(self).calls), 2)

    def test_retry_then_success(self):
        type(self).calls.clear()
        r = embed_provider(["x"], self.base, "flaky", "k", retries=2, backoff_ms=1)
        self.assertEqual(len(type(self).calls), 3)
        self.assertEqual(r["dim"], 2)

    def test_400_splits_batch(self):
        r = embed_provider(["a", "bb", "ccc"], self.base, "strict", "k")
        self.assertEqual(len(r["embeddings"]), 3)

    def test_cost_cap_blocks_before_spending(self):
        type(self).calls.clear()
        with self.assertRaises(WorkerError):
            embed_provider(["x" * 4000], self.base, "m1", "k",
                           cost_cap=0.001, price_per_1k=1.0)
        self.assertEqual(type(self).calls, [])
