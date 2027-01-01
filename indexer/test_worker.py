import base64, unittest
from worker_core import WorkerError, embed, extract, graph_extract, rerank
from pilot import run

class WorkerTest(unittest.TestCase):
    def test_extract_table_headings(self):
        md = "# عنوان\n| قطعه | مدل |\n|---|---|\n| تسمه | ژانومه |\n"
        r = extract("a.md", base64.b64encode(md.encode()).decode())
        self.assertIn("تسمه", r["text"]); self.assertTrue(r["tables"])
        self.assertEqual(r["lines"][0]["heading_path"], ["عنوان"])
    def test_extract_unsupported_fa_error(self):
        with self.assertRaises(WorkerError) as e:
            extract("a.xyz", base64.b64encode(b"x").decode())
        self.assertTrue(e.exception.message_fa)
    def test_embed_rerank_deterministic(self):
        self.assertEqual(embed(["تسمه چرخ"]), embed(["تسمه چرخ"]))
        self.assertEqual(rerank("تسمه ژانومه", ["ماسوره برادر", "تسمه ژانومه پاره"])["order"][0], 1)
    def test_graph_anchored(self):
        g = graph_extract(["ماده ۵ درباره «مهلت اعتراض» است"])
        self.assertTrue(g["entities"]); self.assertTrue(g["relations"])
        self.assertEqual(g["relations"][0]["chunk_index"], 0)
    def test_pilot_30_no_paid(self):
        r = run(); self.assertEqual(r["questions"], 30)
        self.assertEqual(r["paid_credit_spent"], 0)

if __name__ == "__main__":
    unittest.main()
