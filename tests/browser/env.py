"""
Shared set-up for the browser scripts (run_plan.py and scenario.py): command-line options for the app URL,
database client, browser and output folder, so the same scripts run on Windows XAMPP and on Linux.
"""
import argparse, os, platform, shlex, subprocess, sys, urllib.parse
import lib

APP = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))
WIN = platform.system() == "Windows"
for _s in (sys.stdout, sys.stderr):
    try: _s.reconfigure(encoding="utf-8", errors="replace")
    except AttributeError: pass
def configure(description, default_out):
    global ARGS, BASE, HOST, OUT, SHOTS, CLIENT
    ap = argparse.ArgumentParser(description=description)
    ap.add_argument("--base", default="http://127.0.0.1:8080/index.php", help="full URL of public/index.php")
    ap.add_argument("--mysql", default=r"C:\xampp\mysql\bin\mysql.exe" if WIN else "sudo mariadb",
                    help="database client command (XAMPP: C:\\xampp2\\mysql\\bin\\mysql.exe)")
    ap.add_argument("--db-user", default="root" if WIN else "", help="database user (XAMPP default root; empty = client default)")
    ap.add_argument("--db-pass", default="", help="database password (XAMPP default: empty)")
    ap.add_argument("--php", default=r"C:\xampp\php\php.exe" if WIN else "php", help="php executable, only used to record the version")
    ap.add_argument("--browser", default="msedge" if WIN else "chrome",
                    help="msedge, chrome (installed browsers), chromium (Playwright's own) or a path to a browser executable")
    ap.add_argument("--out", default=default_out, help="folder for results and screenshots")
    ap.add_argument("--headed", action="store_true", help="show the browser window while testing")
    ap.add_argument("--skip-perf", action="store_true", help="skip the 2,000 product / 50,000 movement performance cases")
    ARGS = ap.parse_args()

    BASE = lib.BASE = ARGS.base.rstrip("/")
    if not BASE.endswith(".php"): BASE = lib.BASE = BASE + "/index.php"
    HOST = urllib.parse.urlparse(BASE).hostname
    OUT = os.path.abspath(ARGS.out); SHOTS = os.path.join(OUT, "shots")
    os.makedirs(SHOTS, exist_ok=True)
    lib.SHOTS = SHOTS
    if ARGS.browser in ("msedge", "chrome") and not (ARGS.browser == "chrome" and os.path.exists("/usr/bin/google-chrome")):
        lib.LAUNCH = {"channel": ARGS.browser}
    elif ARGS.browser == "chromium":
        lib.LAUNCH = {}
    elif ARGS.browser == "chrome":
        lib.LAUNCH = {"executable_path": "/usr/bin/google-chrome"}
    else:
        lib.LAUNCH = {"executable_path": ARGS.browser}
    if not WIN: lib.LAUNCH["args"] = ["--no-sandbox"]
    lib.LAUNCH["headless"] = not ARGS.headed

    CLIENT = shlex.split(ARGS.mysql, posix=not WIN) if not os.path.exists(ARGS.mysql) else [ARGS.mysql]
    CLIENT += ["--default-character-set=utf8mb4"]
    if ARGS.db_user: CLIENT += ["-u", ARGS.db_user]
    if ARGS.db_pass: CLIENT += [f"-p{ARGS.db_pass}"]

    return ARGS

def client(args, stdin=None):
    r = subprocess.run(CLIENT + args, input=stdin, capture_output=True, text=True, encoding="utf-8")
    if r.returncode: raise RuntimeError(f"database client failed: {r.stderr.strip()}")
    return r.stdout
def sql(q):
    out = client(["-N", "-B", "furniture_inventory", "-e", q])
    return [line.split("\t") for line in out.strip().splitlines()] if out.strip() else []
def val(q): return sql(q)[0][0]
def reset(): client([], stdin=open(os.path.join(APP, "database", "schema.sql"), encoding="utf-8").read())

