import re, os
from playwright.sync_api import sync_playwright, expect
BASE = "http://127.0.0.1:8080/index.php"
SHOTS = "/tmp/shots"
# How to start the browser. The test-plan runner overrides this (for example channel "msedge" on Windows).
LAUNCH = {"executable_path": "/usr/bin/google-chrome", "args": ["--no-sandbox"]}
PW = {"leila":"Admin123!","rana":"Manager123!","karim":"Manager123!","samir":"Clerk123!","huda":"Clerk123!","tariq":"Clerk123!","omar":"Clerk123!"}

class App:
    def __init__(self, pw, w=1440, h=900, mobile=False):
        self.browser = pw.chromium.launch(**LAUNCH)
        self.ctx = self.browser.new_context(viewport={"width": w, "height": h}, accept_downloads=True,
                                            device_scale_factor=1 if w >= 1200 else 2, is_mobile=mobile, has_touch=mobile)
        self.page = self.ctx.new_page()
        self.errors = []
        self.page.on("console", lambda m: m.type == "error" and self.errors.append(m.text))
    def go(self, page, **params):
        q = "&".join(f"{k}={v}" for k, v in params.items())
        self.page.goto(f"{BASE}?page={page}" + ("&" + q if q else ""))
        self.check()
    def check(self):
        html = self.page.content()
        for bad in ("Fatal error", "Warning:", "Notice:", "Deprecated:", "Uncaught", "Parse error"):
            assert bad not in html, f"PHP problem on {self.page.url}: {bad}\n{html[:3000]}"
    def login(self, who):
        self.ctx.clear_cookies()
        self.page.goto(BASE + "?page=signin")
        self.page.fill("#email", f"{who}@furnitureco.example")
        self.page.fill("#password", PW[who])
        self.page.click("button[type=submit]")
        self.check()
    def logout(self):
        self.page.locator(".side form.so button").click() if self.page.locator(".side form.so button").is_visible() else self.ctx.clear_cookies()
    def shot(self, name, full=True):
        vp = self.page.viewport_size
        if full:
            h = self.page.evaluate("document.documentElement.scrollHeight")
            if h > vp["height"]:
                self.page.set_viewport_size({"width": vp["width"], "height": h})
        self.page.screenshot(path=f"{SHOTS}/{name}.png")
        self.page.set_viewport_size(vp)
    def flash(self):
        return " | ".join(self.page.locator(".flash").all_inner_texts())
    def select_label(self, sel, text):
        opt = self.page.locator(f"{sel} option", has_text=text).first.get_attribute("value")
        self.page.select_option(sel, opt)
    def close(self):
        self.browser.close()
