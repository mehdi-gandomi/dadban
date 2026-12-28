"""Run: python3 indexer/test_chunker.py (no FastAPI needed)."""
import os
import sys

sys.path.insert(0, os.path.dirname(__file__))
from chunker import chunks, clean

garbled = "ادت امتناع كنند.\nم ا د ه -239 قرار بازداشت موقت بايد مستدل باشد. متهم مي شود و كيفيت آن ها مشخص است."
cleaned = clean(garbled)
assert "ماده 239" in cleaned, cleaned
assert "باید مستدل باشد" in cleaned and "کیفیت" in cleaned
assert "م ا د ه" not in cleaned and "ي" not in cleaned

long_article = "ماده ۱۵۰ " + "اگر متهم قبل از صدور حکم مبتلا به جنون شود تعقیب متوقف می‌شود و پس از بهبودی ادامه می‌یابد. " * 30
body = "ماده ۲۳۹ قرار بازداشت موقت باید مستدل و موجه باشد.\n" + long_article + "\nماده ۲۴۰ قرار بازداشت متهم باید فوری نزد دادستان ارسال شود."
result = chunks(body)
assert result[0]["article"] == "۲۳۹" and "جنون" not in result[0]["text"]
assert any(c["article"] == "۲۴۰" for c in result)
assert all(len(c["text"]) <= 1200 for c in result)
assert [c["index"] for c in result] == list(range(len(result)))
print(f"ok: {len(result)} chunks, first article={result[0]['article']}")
