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
def _xampp():
    """First XAMPP folder found on Windows (C:\\xampp2, then C:\\xampp)."""
    for d in (r"C:\xampp2", r"C:\xampp"):
        if os.path.isdir(d): return d
    return r"C:\xampp"
def _client_exe(x):
    for name in ("mysql.exe", "mariadb.exe"):
        p = os.path.join(x, "mysql", "bin", name)
        if os.path.exists(p): return p
    return os.path.join(x, "mysql", "bin", "mysql.exe")

def configure(description, default_out):
    global ARGS, BASE, HOST, OUT, SHOTS, CLIENT
    ap = argparse.ArgumentParser(description=description)
    X = _xampp() if WIN else ""
    app_url = "http://localhost/" + os.path.basename(APP) + "/public/index.php"
    ap.add_argument("--base", default=app_url if WIN else "http://127.0.0.1:8080/index.php", help="full URL of public/index.php")
    ap.add_argument("--mysql", default=_client_exe(X) if WIN else "sudo mariadb",
                    help="database client command (XAMPP: C:\\xampp2\\mysql\\bin\\mysql.exe)")
    ap.add_argument("--db-user", default="root" if WIN else "", help="database user (XAMPP default root; empty = client default)")
    ap.add_argument("--db-pass", default="", help="database password (XAMPP default: empty)")
    ap.add_argument("--php", default=os.path.join(X, "php", "php.exe") if WIN else "php", help="php executable, only used to record the version")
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

    _single_run_lock()
    return ARGS

def _single_run_lock():
    """Refuse to start while another browser-test run is using the same database: two runs reset and change
    the same data and spoil each other's results."""
    import atexit, time
    lock = os.path.join(APP, "tests", ".browser-test-running")
    if os.path.exists(lock) and time.time() - os.path.getmtime(lock) < 45 * 60:
        sys.exit("Another test run (run_plan.py or scenario.py) is still running on this database. "
                 "Wait for it to finish, or delete " + lock + " if it crashed.")
    open(lock, "w").write(str(os.getpid()))
    atexit.register(lambda: os.path.exists(lock) and os.remove(lock))

def client(args, stdin=None):
    try:
        r = subprocess.run(CLIENT + args, input=stdin, capture_output=True, text=True, encoding="utf-8")
    except FileNotFoundError:
        sys.exit(f"Database client not found: {CLIENT[0]}\nPass the right one with --mysql, e.g. --mysql C:\\xampp2\\mysql\\bin\\mysql.exe")
    if r.returncode: raise RuntimeError(f"database client failed: {r.stderr.strip()}")
    return r.stdout
def sql(q):
    out = client(["-N", "-B", "furniture_inventory", "-e", q])
    return [line.split("\t") for line in out.strip().splitlines()] if out.strip() else []
def val(q): return sql(q)[0][0]
def reset(): client([], stdin=open(os.path.join(APP, "database", "schema.sql"), encoding="utf-8").read())

