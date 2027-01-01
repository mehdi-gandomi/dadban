"""Graph pilot harness: synthetic-but-realistic Persian legal + sewing sets.

30 labeled questions (15 legal + 15 sewing), 4 groups. Baseline = lexical
retrieval; graph = baseline + 1-hop entity expansion anchored to chunks.
Fake/local only: zero paid credit. Cost cap enforced before start using
fake token accounting; real paid pilot is held for Mehdi's approval.
"""
import json, re, sys
from worker_core import graph_extract, rerank
from chunker import clean

COST_CAP_FAKE_TOKENS = 200_000

def build_sets():
    legal, sewing = [], []
    topics = [("مهلت اعتراض", "پانزده روز"), ("هزینه دادرسی", "سه درصد"),
              ("ابلاغ الکترونیکی", "سامانه ثنا"), ("قرار تأمین", "وثیقه"),
              ("تجدیدنظر", "دادگاه تجدیدنظر")]
    for i, (t, a) in enumerate(topics):
        legal.append(f"ماده {i+1} - {t} در دعاوی حقوقی {a} است و تبصره آن شرایط خاص دارد.")
        legal.append(f"ماده {i+11} - اجرای حکم مربوط به {t} پس از قطعیت و ابلاغ انجام می‌شود.")
    parts = [("تسمه", "ژانومه", "پاره شدن"), ("ماسوره", "برادر", "گیر کردن نخ"),
             ("سوزن", "سینگر", "شکستن"), ("موتور", "ژانومه", "صدای زیاد"),
             ("پدال", "برادر", "کار نکردن")]
    for part, model, fault in parts:
        sewing.append(f"قطعه {part} چرخ {model} هنگام {fault} باید بررسی و در صورت خرابی تعویض شود.")
        sewing.append(f"آموزش تعویض {part} در مدل {model} با باز کردن قاب و تنظیم کشش نخ انجام می‌شود.")
    questions = []
    for i, (t, a) in enumerate(topics):
        questions.append(("legal", "simple", f"{t} چقدر است؟", i * 2))
        questions.append(("legal", "code", f"ماده {i+1} چه می‌گوید؟", i * 2))
        questions.append(("legal", "multi", f"اجرای حکم {t} بعد از چه مرحله‌ای است؟", i * 2 + 1))
    for i, (part, model, fault) in enumerate(parts):
        questions.append(("sewing", "simple", f"{part} چرخ {model} خراب شده چه کنم؟", i * 2))
        questions.append(("sewing", "code", f"آموزش تعویض {part} مدل {model}", i * 2 + 1))
        questions.append(("sewing", "multi", f"هنگام {fault} کدام قطعه {model} بررسی شود؟", i * 2))
    # Replace last 6 with unanswerable (group 4), keeping 30 total.
    questions = questions[:24] + [
        ("legal", "unanswerable", "مهلت اعتراض در قانون کشور همسایه چقدر است؟", None),
        ("legal", "unanswerable", "هزینه دادرسی در سال آینده چقدر می‌شود؟", None),
        ("legal", "unanswerable", "نام قاضی پرونده من چیست؟", None),
        ("sewing", "unanswerable", "قیمت چرخ خیاطی صنعتی در بازار امروز چقدر است؟", None),
        ("sewing", "unanswerable", "گارانتی مدل ناموجود چند سال است؟", None),
        ("sewing", "unanswerable", "شماره تماس نمایندگی شهر دیگر چیست؟", None),
    ]
    return {"legal": legal, "sewing": sewing}, questions

def retrieve(chunks, q, graph=False):
    order = rerank(q, chunks)["order"]
    hits = [i for i in order if rerank(q, [chunks[i]])["scores"][0]["score"] > 0.25][:3]
    if graph and hits:
        g = graph_extract(chunks)
        ents = {e["name"]: e["chunks"] for e in g["entities"]}
        extra = []
        for name, cs in ents.items():
            if name in clean(q) or any(h in cs for h in hits):
                extra += [c for c in cs if c not in hits]
        hits = (hits + extra)[:4]
    return hits

def run():
    sets, questions = build_sets()
    fake_tokens = sum(len(c) for s in sets.values() for c in s) * 2
    assert fake_tokens <= COST_CAP_FAKE_TOKENS, "cost cap exceeded before start"
    rows = {}
    for mode in ("baseline", "graph"):
        per = {}
        for domain, group, q, expected in questions:
            hits = retrieve(sets[domain], q, graph=(mode == "graph"))
            ok = (expected is None and not hits) or (expected in hits)
            wrong = expected is None and bool(hits)
            d = per.setdefault(group, {"n": 0, "ok": 0, "wrong": 0})
            d["n"] += 1; d["ok"] += ok; d["wrong"] += wrong
        rows[mode] = per
    verdict = "accept" if all(
        rows["graph"][g]["ok"] >= rows["baseline"][g]["ok"] and
        rows["graph"][g]["wrong"] == 0 for g in rows["baseline"]) else "reject"
    return {"questions": len(questions), "fake_tokens": fake_tokens,
            "cost_cap_fake_tokens": COST_CAP_FAKE_TOKENS, "paid_credit_spent": 0,
            "results": rows, "verdict_synthetic": verdict,
            "note": "Synthetic pilot only; real paid pilot held for Mehdi."}

if __name__ == "__main__":
    print(json.dumps(run(), ensure_ascii=False, indent=1))
