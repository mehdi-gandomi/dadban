import base64, io, os, sys, unittest, zipfile
sys.path.insert(0, os.path.dirname(__file__))
from engine import extract_document, normalize, search, tokens
from worker_core import WorkerError, embed

def b64(b): return base64.b64encode(b).decode()

CANDS = [
 {"chunk_id":1,"source_id":10,"title":"آموزش تسمه","url":"/t/1","child_text":"تسمه چرخ خیاطی ژانومه را سفت کنید","tutorial_id":5,"embedding":embed(["تسمه چرخ خیاطی ژانومه"])["embeddings"][0]},
 {"chunk_id":2,"source_id":11,"title":"ماده ۲۳۹","url":None,"child_text":"ماده 239 قرار بازداشت موقت باید مستدل باشد","embedding":embed(["قرار بازداشت"])["embeddings"][0]},
 {"chunk_id":3,"source_id":12,"title":"روغن‌کاری","url":None,"child_text":"روغن‌کاری چرخ خیاطی هر هفته انجام شود","article_id":7,"embedding":embed(["روغن کاری"])["embeddings"][0]},
]

class EngineTest(unittest.TestCase):
    def test_normalize_mirror(self):
        self.assertEqual(normalize("ماده‌ی ۲۳۹ كيفيت"), "ماده ی 239 کیفیت")
        self.assertEqual(tokens("تسمه‌ی ژانومه!"), ["تسمه", "ی", "ژانومه"])
    def test_search_hybrid_exact_and_abstain(self):
        q = embed(["تسمه ژانومه"])["embeddings"][0]
        r = search("تسمه چرخ خیاطی ژانومه", CANDS, q)
        self.assertFalse(r["abstain"]); self.assertEqual(r["refs"][0]["chunk_id"], 1)
        r2 = search("ماده 239 چه می‌گوید", CANDS, embed(["ماده"])["embeddings"][0])
        self.assertEqual(r2["refs"][0]["chunk_id"], 2)
        self.assertTrue(r2["refs"][0]["exact_identifier"])
        r3 = search("قیمت دلار امروز چقدر است", CANDS, embed(["دلار"])["embeddings"][0], threshold=0.9)
        self.assertTrue(r3["abstain"]); self.assertEqual(r3["refs"], [])
    def test_extract_fallback_and_strict_mineru(self):
        md = "# روغن‌کاری\n| قطعه | روغن |\n|---|---|\n| ماسوره | سفید |\n"
        r = extract_document("a.md", b64(md.encode()), engine="auto")
        self.assertEqual(r["engine_used"], "python-internal"); self.assertTrue(r["tables"])
        with self.assertRaises(WorkerError):
            extract_document("a.pdf", b64(b"%PDF-1.4 x"), engine="mineru")
    def test_extract_xlsx(self):
        buf = io.BytesIO()
        with zipfile.ZipFile(buf, "w") as z:
            z.writestr("xl/worksheets/sheet1.xml",
              "<worksheet><sheetData><row><c><v>تسمه</v></c><c><v>ژانومه</v></c></row></sheetData></worksheet>")
        r = extract_document("a.xlsx", b64(buf.getvalue()), engine="python")
        self.assertIn("تسمه", r["text"])

    def test_mineru_status_and_heavy_guard(self):
        from engine import _ensure_mineru_model, mineru_status
        st = mineru_status()
        self.assertEqual(st["default_tier"], "basic")
        self.assertIn("cache_bytes", st); self.assertIn("model_ready", st)
        self.assertEqual(st["cache_mb"], round(st["cache_bytes"] / 1048576, 1))
        self.assertIn("download_state", st)
        # Heavier tiers never auto-download: without the panel download
        # they raise a precise Persian error (unless already cached).
        if not st["model_ready"]["standard"]:
            with self.assertRaises(WorkerError):
                _ensure_mineru_model("standard")

if __name__ == "__main__":
    unittest.main()
