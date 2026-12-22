r"""
Browser regression checks for the report exports (DEF-06 and DEF-07), run in a real browser with Playwright.

  BR-DEF06-01  Movement history: choose Type = Outgoing but do NOT press Generate report, then Download CSV.
               The file must use the on-screen filter (only outgoing rows, "Filters: type Outgoing").
  BR-DEF06-02  Current stock: type "Oak" in Search without Generate report, then Save as PDF.
               The PDF must name the search and list only matching products.
  BR-DEF07-01  A Manager saves products whose names start with each OWASP formula character that the product form
               keeps (= + - @ and the full-width ＝ ＋ － ＠); a Clerk receives stock with references starting with the
               same characters. The CSV must show every one of them as text (leading apostrophe), while
               stock changes such as -1 and +2 stay plain numbers.

It RESETS the database from database/schema.sql (like run_plan.py), so never run it on real shop data.
Same options as tests/plan/run_plan.py, for example:
  python3 tests/browser/export_checks.py --base http://127.0.0.1:8080/index.php --mysql "sudo mariadb"
  py tests\browser\export_checks.py --base http://localhost/furniture-inventory-main/public/index.php --mysql C:\xampp2\mysql\bin\mysql.exe
"""
import csv, json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import env, lib
from lib import App
from playwright.sync_api import sync_playwright

ARGS = env.configure("Browser checks for the CSV/PDF exports (DEF-06, DEF-07).",
                     os.path.join(env.APP, "tests", "browser", "output-exports"))
OUT = env.OUT
FORMULA = ["=", "+", "-", "@", "＝", "＋", "－", "＠"]  # tab, CR and LF are trimmed by the forms; run_tests.php RP-02 covers them

def read_csv(path):
    return list(csv.reader(open(path, encoding="utf-8-sig", newline="")))

def pdf_text(path):
    raw = open(path, "rb").read().decode("latin-1")
    return "\n".join(re.sub(r"\\(.)", r"\1", p) for p in re.findall(r"\(((?:\\.|[^\\)])*)\)\s*Tj", raw))

results = {}
def case(cid, fn):
    try:
        results[cid] = {"status": "Pass", "actual": fn()}
    except Exception as e:  # noqa: BLE001 - report every failure and carry on
        results[cid] = {"status": "Fail", "actual": f"{type(e).__name__}: {e}"}
    print(f"{results[cid]['status'].upper():5} {cid}  {results[cid]['actual']}")

env.reset()
with sync_playwright() as pw:
    a = App(pw); P = a.page

    def def06_01():
        a.login("rana"); a.go("report_movements")
        shown = P.locator("table tbody tr").count()
        P.select_option("#type", "Outgoing")  # changed on screen only, Generate report NOT pressed
        with P.expect_download() as d: P.click("text=Download CSV")
        path = os.path.join(OUT, "def06_outgoing.csv"); d.value.save_as(path)
        rows = read_csv(path); data = rows[7:]
        exp = int(env.val("SELECT COUNT(*) FROM stock_movements WHERE movement_type='Outgoing'"))
        assert rows[1] == ["Filters: type Outgoing"], rows[1]
        assert len(data) == exp and all(r[3] == "Outgoing" for r in data), f"{len(data)} rows, expected {exp} outgoing"
        assert P.locator("table tbody tr").count() == shown, "page should stay as it was"
        return f"With Type = Outgoing chosen but not generated, the CSV had the filter line 'type Outgoing' and exactly the {exp} outgoing movements (the screen still showed all {shown})."
    case("BR-DEF06-01", def06_01)

    def def06_02():
        a.go("reports"); P.fill("#q", "Oak")
        with P.expect_download() as d: P.click("text=Save as PDF")
        path = os.path.join(OUT, "def06_oak.pdf"); d.value.save_as(path)
        txt = pdf_text(path)
        exp = int(env.val("SELECT COUNT(*) FROM furniture_products WHERE status='Active' AND (product_name LIKE '%Oak%' OR product_code LIKE '%Oak%')"))
        assert 'search "Oak"' in txt and f"Rows: {exp}." in txt, txt[:400]
        return f"With 'Oak' typed in Search but not generated, the PDF named the search and listed the {exp} matching products."
    case("BR-DEF06-02", def06_02)

    def def07_01():
        a.login("rana")
        names = {}
        for i, c in enumerate(FORMULA):
            a.go("product_edit")
            code = f"INJ-{i}"; name = f'{c}HYPERLINK("http://x","{i}")'
            P.fill("#code", code); P.fill("#name", name); a.select_label("#category", "Office")
            P.fill("#price", "1"); P.fill("#minimum", "0"); P.click("text=Save product")
            names[code] = name
        a.login("samir")
        refs = {}
        for i, c in enumerate(FORMULA):
            a.go("receive"); pid = env.val(f"SELECT product_id FROM furniture_products WHERE product_code='INJ-{i}'")
            P.select_option("#product_id", pid); P.fill("#quantity", "2"); ref = f"{c}cmd|' /C calc'!A{i}"
            P.fill("#reference", ref); P.click("text=Save receipt")
            refs[ref] = pid
        assert int(env.val("SELECT COUNT(*) FROM stock_movements m JOIN furniture_products p USING (product_id) WHERE p.product_code LIKE 'INJ-%'")) == len(FORMULA), "receipts not saved"
        a.login("rana"); a.go("reports", q="INJ-")
        with P.expect_download() as d: P.click("text=Download CSV")
        p1 = os.path.join(OUT, "def07_products.csv"); d.value.save_as(p1)
        a.go("report_movements")
        with P.expect_download() as d: P.click("text=Download CSV")
        p2 = os.path.join(OUT, "def07_movements.csv"); d.value.save_as(p2)
        prod = {r[0]: r[1] for r in read_csv(p1)[7:]}
        for code, name in names.items():
            assert prod.get(code) == "'" + name, f"{code}: {prod.get(code)!r}"
        moves = read_csv(p2)[7:]
        cells = [r[6] for r in moves]
        for ref in refs:
            assert "'" + ref in cells, f"reference not neutralised: {ref!r}"
        changes = [r[4] for r in moves]
        assert all(re.fullmatch(r"[+-]\d+", v) for v in changes), "a stock change lost its number format"
        assert any(v.startswith("-") for v in changes), "no negative change to check"
        return (f"{len(names)} product names and {len(refs)} receipt references starting with = + - @ ＝ ＋ － ＠ were saved through the "
                f"forms; both CSVs show every one with a leading apostrophe (as text). All {len(changes)} stock changes stayed plain numbers such as -1 and +2.")
    case("BR-DEF07-01", def07_01)
    a.close()

env.reset()
json.dump(results, open(os.path.join(OUT, "export_checks.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
failed = [k for k, v in results.items() if v["status"] != "Pass"]
print(f"\n{len(results) - len(failed)} passed, {len(failed)} failed. The database was reloaded from schema.sql.")
sys.exit(1 if failed else 0)
