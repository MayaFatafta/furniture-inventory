r"""
Browser scenario that takes the report's application screenshots (section 9.2) and sample exports.
It RESETS the database from database/schema.sql. Same options as tests/plan/run_plan.py, for example on Windows:
  py tests\browser\scenario.py --base http://localhost/furniture-inventory-main/public/index.php --mysql C:\xampp2\mysql\bin\mysql.exe
Screenshots go to <out>/shots and exports to <out>/exports (default tests/browser/output).
"""
import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import env, lib
from lib import App, sync_playwright

ARGS = env.configure("Take the report screenshots with the browser scenario.", os.path.join(env.APP, "tests", "browser", "output"))
BASE = env.BASE
EXPORTS = os.path.join(env.OUT, "exports")

def run():
    env.reset()
    os.makedirs(EXPORTS, exist_ok=True)
    with sync_playwright() as pw:
        a = App(pw); P = a.page
        # ---- sign-in screen and a failed sign-in for the inactive account
        P.goto(BASE + "?page=signin"); a.shot("signin", False)
        a.login("omar"); assert "inactive" in P.content(); a.shot("signin_inactive", False)

        # ---- Clerk Samir
        a.login("samir"); assert P.locator(".modal").is_visible(); a.shot("c_dash_popup", False)
        P.click("text=Close"); assert not P.locator(".modal").is_visible(); a.shot("c_dash", False)
        a.go("dashboard"); assert not P.locator(".modal").is_visible(), "popup should stay closed in session"

        a.go("receive")
        a.select_label("#product_id", "Oak dining table"); P.fill("#quantity", "100"); P.fill("#reference", "Delivery note 82")
        a.shot("c_receive", False)
        P.click("text=Save receipt"); assert "saved as movement" in a.flash(), a.flash(); 
        a.go("issue"); a.select_label("#product_id", "Office chair"); P.fill("#quantity", "40"); P.fill("#reference", "Order 106")
        P.click("text=Save issue"); assert "cannot be issued" in a.flash(), a.flash(); a.shot("c_issue_refused", False)
        P.fill("#quantity", "2"); P.click("text=Save issue"); assert "saved as movement" in a.flash(), a.flash()
        a.go("issue"); a.select_label("#product_id", "Coffee table"); P.fill("#quantity", "1"); P.fill("#reference", "Order 107"); a.shot("c_issue", False)
        # (submitted later, after the coffee-table count, to make that count outdated)
        a.go("my_movements"); a.shot("c_myrecent")

        # correction of the +100 typo
        mid = P.locator("tr", has_text="Delivery note 82").locator("td").first.inner_text().strip("#")
        a.go("correction", movement=mid); P.fill("#correct", "10")
        P.fill("#explanation", "Typed 100 instead of 10. Supplier delivery note 82 lists 10 tables and the shelf holds 20 in total.")
        a.shot("c_correction", False); P.click("text=Submit correction request"); assert "submitted" in a.flash(), a.flash()
        # Pending entries are rejected when opening the selector, before a second form is shown.
        a.go("correction", movement=mid)
        assert "unavailable for correction" in a.flash(), a.flash()
        assert P.locator("#correct").count() == 0
        assert env.val("SELECT COUNT(*) FROM adjustment_requests WHERE original_movement_id=" + str(int(mid))) == "1"
        a.shot("c_duplicate_blocked", False)

        # write-offs
        a.go("writeoff"); a.select_label("#product_id", "Dining chair"); P.fill("#quantity", "5"); P.fill("#explanation", "x")
        P.click("text=Submit write-off request"); assert "cannot be written off" in a.flash(), a.flash()
        a.select_label("#product_id", "Dining chair"); P.fill("#quantity", "2"); P.select_option("#reason_code", "Damaged Goods")
        P.fill("#explanation", "Broken legs found during inspection; chairs set aside in bay 3.")
        a.shot("c_writeoff", False); P.click("text=Submit write-off request"); assert "submitted" in a.flash()
        a.go("writeoff"); a.select_label("#product_id", "Walnut desk"); P.fill("#quantity", "1"); P.select_option("#reason_code", "Lost Stock")
        P.fill("#explanation", "One desk missing from the office display area after the weekend.")
        P.click("text=Submit write-off request"); assert "submitted" in a.flash()

        # correction to the Linen sofa issue (Order 104: 1 -> 2), which a later issue will make stale
        a.go("my_movements"); mid2 = P.locator("tr", has_text="Order 104").locator("td").first.inner_text().strip("#")
        a.go("correction", movement=mid2); P.fill("#correct", "2"); P.fill("#explanation", "Order 104 was two sofas; the second was loaded from the display.")
        P.click("text=Submit correction request"); assert "submitted" in a.flash()

        # counts
        for prod, n, note in [("Walnut desk", "8", "Extra desk found behind the display partition"), ("Bookcase", "4", ""),
                              ("Coffee table", "5", "One table looks missing"), ("Office chair", "13", "Counted twice")]:
            a.go("count"); a.select_label("#product_id", prod); P.fill("#counted", n); P.fill("#note", note)
            if prod == "Office chair": a.shot("c_count", False)
            P.click("button:has-text('Submit count')"); assert "submitted" in a.flash(), a.flash()
        # now post the coffee-table issue, which outdates the coffee-table count
        a.go("issue"); a.select_label("#product_id", "Coffee table"); P.fill("#quantity", "1"); P.fill("#reference", "Order 107")
        P.click("text=Save issue"); assert "saved" in a.flash()
        a.go("my_counts"); a.shot("c_mycounts_pending")

        # Clerk direct-URL attempt at a Manager page is denied
        a.go("requests_review"); assert P.locator("text=Access denied").first.is_visible(); a.shot("c_denied", False)

        # ---- second Clerk Huda issues a Linen sofa, so Samir's sofa correction becomes stale
        a.login("huda"); a.go("issue"); a.select_label("#product_id", "Linen sofa"); P.fill("#quantity", "1"); P.fill("#reference", "Order 108")
        P.click("text=Save issue"); assert "saved" in a.flash()

        # ---- Manager Rana
        a.login("rana"); assert P.locator(".modal").is_visible(); a.shot("m_dash_popup", False)
        P.click("text=Close"); a.shot("m_dash", False)
        a.go("requests_review"); a.shot("m_adjust_pending")
        # approve the -90 correction
        card = P.locator(".card", has_text="Correct entry #" + mid)
        card.locator("input[name=reason]").fill("Delivery note 82 and shelf count confirm 10 received")
        card.locator("button[value=approve]").click(); assert "approved" in a.flash(), a.flash()
        # reject the walnut desk write-off
        card = P.locator(".card", has_text="Lost Stock write-off")
        card.locator("input[name=reason]").fill("Desk found in storage room B")
        card.locator("button[value=reject]").click(); assert "rejected" in a.flash()
        # try to approve the sofa correction: stale
        card = P.locator(".card", has_text="Correct entry #" + mid2)
        card.locator("input[name=reason]").fill("Loading sheet shows two sofas")
        card.locator("button[value=approve]").click(); assert "Stale" in a.flash(), a.flash()
        a.shot("m_adjust_after")

        a.go("counts_review"); a.shot("m_counts_pending")
        for prod, reason in [("Walnut desk", "Shelf re-checked: 8 desks"), ("Bookcase", "Matches the shelf"), ("Coffee table", "Re-checked display")]:
            card = P.locator(".card", has_text=prod)
            card.locator("input[name=reason]").fill(reason); card.locator("button[value=approve]").click()
        assert "requires a recount" in a.flash(), a.flash()
        a.shot("m_counts_after")

        # Manager tries to post a receipt by URL: denied and audited
        a.go("receive"); assert P.locator("text=Access denied").first.is_visible(); a.shot("m_denied", False)

        # products, categories, add product, low stock
        a.go("products"); a.shot("m_products")
        a.go("products", q="oak", category="1"); a.shot("m_products_filtered", False)
        a.go("product_edit"); P.fill("#code", "FUR-101"); P.fill("#name", "Duplicate test"); P.select_option("#category", "1"); P.fill("#price", "10"); P.fill("#minimum", "1")
        P.click("text=Save product"); assert "already used" in a.flash(), a.flash()
        P.fill("#code", "FUR-620"); P.fill("#name", "Teak garden bench"); P.select_option("#category", "5"); P.fill("#price", "185.00"); P.fill("#minimum", "2")
        a.shot("m_product_edit", False); P.click("text=Save product"); assert "zero stock" in a.flash()
        a.go("categories"); a.shot("m_categories", False)
        a.go("lowstock"); a.shot("m_lowstock", False)

        # reports and exports
        a.go("reports"); a.shot("m_rep_cur")
        a.go("report_low"); a.shot("m_rep_low", False)
        a.go("report_movements", **{"from": "2026-11-01", "to": "2026-12-31"}); a.shot("m_rep_mov")
        for kind in ("csv", "pdf"):
            with P.expect_download() as d:
                P.click("text=" + ("Download CSV" if kind == "csv" else "Save as PDF"))
            d.value.save_as(os.path.join(EXPORTS, f"movement-history.{kind}"))
        a.go("report_movements", type="Adjustment")
        with P.expect_download() as d: P.click("text=Download CSV")
        d.value.save_as(os.path.join(EXPORTS, "movement-history-adjustments.csv"))
        a.go("reports")
        with P.expect_download() as d: P.click("text=Save as PDF")
        d.value.save_as(os.path.join(EXPORTS, "current-stock.pdf"))
        a.go("stock_audit"); a.shot("m_audit")

        # ---- Clerk sees the decisions
        a.login("samir"); P.click("text=Close") if P.locator(".modal").is_visible() else None
        a.go("my_requests"); a.shot("c_myreqs")
        a.go("my_counts"); a.shot("c_mycounts")
        a.go("products"); a.shot("c_products")
        a.go("product", id="1"); a.shot("c_details", False)
        a.go("lowstock"); a.shot("c_lowstock", False)
        a.go("dashboard"); a.shot("c_dash_after", False)
        # Clerk cannot export reports
        a.go("reports", export="csv"); assert P.locator("text=Access denied").first.is_visible()

        # ---- Administrator Leila
        a.login("leila"); a.shot("a_dash", False)
        a.go("user_edit"); P.fill("#full_name", "Nadia Qasem"); P.fill("#email", "nadia@furnitureco.example"); P.select_option("#role_id", "3"); P.fill("#password", "Welcome123!")
        a.shot("a_user_edit", False); P.click("text=Save account"); assert "created" in a.flash()
        a.go("accounts"); a.shot("a_accounts", False)
        a.go("settings"); P.fill("#review_age_days", "3"); a.shot("a_settings", False); P.click("text=Save settings"); assert "saved" in a.flash()
        a.go("receive"); assert P.locator("text=Access denied").first.is_visible()
        a.go("admin_audit"); a.shot("a_audit")
        a.close()

        # ---- responsive views
        m = App(pw, 390, 844, mobile=True); MP = m.page
        m.login("samir"); m.shot("r_c_dash_popup_mobile", False)
        MP.click("text=Close"); m.go("receive"); m.select_label("#product_id", "Bedside table"); MP.fill("#quantity", "4"); MP.fill("#reference", "Delivery note 91"); m.shot("r_c_receive_mobile")
        m.go("my_requests"); m.shot("r_c_myreqs_mobile")
        m.go("dashboard"); MP.click(".menu"); m.shot("r_c_menu_mobile", False)
        m.close()
        t = App(pw, 820, 1180, mobile=True); TP = t.page
        t.login("rana"); t.shot("r_m_dash_popup_tablet", False)
        TP.click("text=Close"); t.go("requests_review"); t.shot("r_m_adjust_tablet", False)
        t.go("report_movements"); t.shot("r_m_rep_mov_tablet", False)
        t.go("products"); t.shot("r_m_products_tablet", False)
        t.close()
    env.reset()
    print(f"SCENARIO OK. Screenshots: {env.SHOTS}")

run()
