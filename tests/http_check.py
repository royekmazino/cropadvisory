"""HTTP flow checks for CropAdvisory (stdlib only).

Run against local PHP server:   python tests/http_check.py
Run against a deployment:       BASE_URL=https://<url> python tests/http_check.py
Requires the demo account to exist in the target database.
"""
import base64
import http.cookiejar
import os
import re
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid
from pathlib import Path

BASE = os.environ.get("BASE_URL", "http://127.0.0.1:8000").rstrip("/")
ROOT = Path(__file__).resolve().parent.parent
FAILED = []


def check(name, ok, detail=""):
    if ok:
        print(f"PASS {name}")
    else:
        print(f"FAIL {name}" + (f" ({detail})" if detail else ""))
        FAILED.append(name)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def make_client():
    jar = http.cookiejar.CookieJar()
    follow = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    raw = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect())
    return follow, raw


def get(follow, path):
    with follow.open(BASE + path) as r:
        return r.status, r.read().decode("utf-8", "replace")


def post_raw(raw, path, data):
    body = urllib.parse.urlencode(data, doseq=True).encode()
    req = urllib.request.Request(BASE + path, data=body, method="POST")
    try:
        r = raw.open(req)
        return r.status, dict(r.headers), r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, dict(e.headers), e.read().decode("utf-8", "replace")


def csrf_from(html):
    m = re.search(r'name="csrf_token" value="([^"]+)"', html)
    return m.group(1) if m else ""


def login(raw, identifier, password):
    status, html = None, ""
    jar_opener = raw
    # fetch login page with the shared jar via raw opener (200 expected)
    try:
        with jar_opener.open(BASE + "/login.php") as r:
            status, html = r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        status, html = e.code, e.read().decode("utf-8", "replace")
    token = csrf_from(html)
    code, headers, _ = post_raw(raw, "/login.php",
                                {"csrf_token": token, "identifier": identifier,
                                 "password": password, "next": "app.php"})
    loc = headers.get("Location", headers.get("location", ""))
    return code, loc


def record_count():
    code = (
        "require 'includes/db.php'; $p = db_pdo(); "
        "echo $p ? $p->query('SELECT COUNT(*) FROM advisory_records')->fetchColumn() : '0';"
    )
    out = subprocess.run(["php", "-r", code], cwd=str(ROOT), capture_output=True, text=True)
    return int(out.stdout.strip() or "0")


def cleanup(record_id, notif_before=None):
    if not record_id:
        return
    code = (
        "require 'includes/db.php'; $p = db_pdo(); if ($p) {"
        f"$p->prepare('DELETE FROM advisory_records WHERE id = ?')->execute([{int(record_id)}]);"
        f"$p->prepare(\"DELETE FROM notifications WHERE message LIKE ?\")->execute(['%advisory #{int(record_id)}:%']);"
    )
    if notif_before is not None:
        code += f"$p->prepare('DELETE FROM notifications WHERE id > ?')->execute([{int(notif_before)}]);"
    code += "}"
    subprocess.run(["php", "-r", code], cwd=str(ROOT), capture_output=True, text=True)


def php_run(code):
    r = subprocess.run(["php", "-r", "chdir('" + str(ROOT).replace("\\", "/") + "'); " + code],
                       capture_output=True, text=True)
    return r.stdout.strip()


def cleanup_diagnosis(diag_id):
    if not diag_id:
        return
    photo_path = php_run("require 'includes/db.php'; $p = db_pdo(); "
                         "$s = $p->prepare('SELECT photo_path FROM diagnoses WHERE id = ?'); $s->execute([%d]); "
                         "echo (string)$s->fetchColumn();" % int(diag_id))
    if photo_path and (ROOT / photo_path).is_file():
        (ROOT / photo_path).unlink()
    php_run("require 'includes/db.php'; $p = db_pdo(); if ($p) { "
            "try { $p->prepare('DELETE FROM diagnosis_photos WHERE diagnosis_id = ?')->execute([%d]); } catch (Throwable $e) {} "
            "$p->prepare('DELETE FROM diagnoses WHERE id = ?')->execute([%d]); }" % (int(diag_id), int(diag_id)))


def multipart(fields, file_field, filename, content_type, content):
    boundary = "----cropadvisorytest"
    out = b""
    for k, v in fields:
        out += ("--" + boundary + "\r\n").encode()
        out += ('Content-Disposition: form-data; name="%s"\r\n\r\n' % k).encode()
        out += str(v).encode("utf-8") + b"\r\n"
    out += ("--" + boundary + "\r\n").encode()
    out += ('Content-Disposition: form-data; name="%s"; filename="%s"\r\n' % (file_field, filename)).encode()
    out += ("Content-Type: %s\r\n\r\n" % content_type).encode()
    out += content + b"\r\n"
    out += ("--" + boundary + "--\r\n").encode()
    return out, "multipart/form-data; boundary=" + boundary


PNG_1PX = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2n0sAAAAASUVORK5CYII=")


def main():
    follow, raw = make_client()
    code, loc = login(raw, "demo", "demo1234")
    check("demo login redirects to app.php", code == 302 and "app.php" in loc, f"{code} {loc}")

    # 1. Valid advisory POST -> PRG redirect to app.php?record=<id>#results
    _, page = get(follow, "/app.php")
    token = csrf_from(page)
    before = record_count()
    notif_before = int(php_run("require 'includes/db.php'; echo (int)db_pdo()->query('SELECT COALESCE(MAX(id), 0) FROM notifications')->fetchColumn();") or "0")
    created_id = None
    try:
        data = {
            "csrf_token": token, "farmer_name": "HTTP Test", "crop": "rice",
            "stage": "vegetative", "soil": "clay", "season": "wet", "water": "high",
            "problem": "none", "area_ha": "1", "province": "Quezon", "city": "Lucena",
            "barangay": "Test",
        }
        code, headers, _ = post_raw(raw, "/app.php", data)
        loc = headers.get("Location", headers.get("location", ""))
        m = re.search(r"app\.php\?record=(\d+)#results", loc)
        check("valid advisory POST redirects to app.php?record=<id>#results",
              code == 302 and bool(m), f"{code} {loc}")
        if m:
            created_id = int(m.group(1))
            after = record_count()
            check("POST created exactly one record", after == before + 1, f"{before} -> {after}")

            status, result_html = get(follow, f"/app.php?record={created_id}")
            check("record view returns 200 with #results", status == 200 and 'id="results"' in result_html)
            rank_rows = len(re.findall(r'class="rank-row', result_html))
            check("record view shows 8 ranking rows", rank_rows == 8, str(rank_rows))
            check("record view shows saved flash", "Saved as advisory record #" in result_html)
            check("record view shows farmer name", "HTTP Test" in result_html)

            status2, _ = get(follow, f"/app.php?record={created_id}")
            check("refresh does not create duplicate records", record_count() == after and status2 == 200)

        # 2. Invalid area -> 200 with accessible error summary linking #area_ha
        bad = dict(data)
        bad["area_ha"] = "0"
        code, _, bad_html = post_raw(raw, "/app.php", bad)
        check("invalid area returns 200 (no redirect)", code == 200, str(code))
        check("error summary has role=alert", 'class="error-summary"' in bad_html and 'role="alert"' in bad_html)
        check("error summary links #area_ha", 'href="#area_ha"' in bad_html)
        check("invalid area does not create record", record_count() == (before + (1 if created_id else 0)))
    finally:
        cleanup(created_id, notif_before)

    # 3. Another user cannot open the record (temporary random farmer account)
    if created_id:
        other_user = "othertest_" + uuid.uuid4().hex[:8]
        other_pw = "OtherPass123!"
        try:
            ph = php_run("echo password_hash('" + other_pw + "', PASSWORD_DEFAULT);")
            php_run("require 'includes/db.php'; $p = db_pdo(); "
                    "$s = $p->prepare('INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)'); "
                    f"$s->execute(['Other Test', '{other_user}', '{other_user}@example.test', '{ph}']);")
            jar2 = http.cookiejar.CookieJar()
            follow2 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar2))
            raw2 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar2), NoRedirect())
            c2, loc2 = login(raw2, other_user, other_pw)
            if c2 == 302:
                _, other_html = get(follow2, f"/app.php?record={created_id}")
                check("other account gets 'Record not found'", "Record not found" in other_html)
                check("other account sees no record data", "HTTP Test" not in other_html)
            else:
                check("other account login works", False, f"{c2} {loc2}")
        finally:
            php_run("require 'includes/db.php'; $p = db_pdo(); "
                    f"$p->prepare('DELETE FROM users WHERE username = ?')->execute(['{other_user}']);")
    else:
        check("other account gets 'Record not found'", False, "no record created to test")

    # 3b. Soil-test tool lives on its own page (not inside the advisory form)
    _, st_page = get(follow, "/soiltest.php")
    check("soiltest page loads with weather button and form",
          'id="weather-btn"' in st_page and 'id="k-city"' in st_page and "Rank 22 crops" in st_page)
    st_token = csrf_from(st_page)
    st_data = {"csrf_token": st_token, "Nitrogen": "80", "phosphorus": "40", "potassium": "40",
               "temperature": "26", "humidity": "78", "ph": "6.5", "rainfall": "160"}
    st_code, _, st_html = post_raw(raw, "/soiltest.php", st_data)
    st_rows = len(re.findall(r'class="bar-row"', st_html))
    check("soiltest POST returns top match + 22 bars",
          st_code == 200 and "Top match for your soil" in st_html and st_rows == 22, f"{st_code} rows={st_rows}")
    st_bad = dict(st_data)
    st_bad["humidity"] = "150"
    _, _, st_bad_html = post_raw(raw, "/soiltest.php", st_bad)
    check("soiltest invalid humidity shows field error",
          'class="field-error"' in st_bad_html and "Top match for your soil" not in st_bad_html)
    _, app_now = get(follow, "/app.php")
    check("advisory form no longer carries soil-test fields",
          'name="Nitrogen"' not in app_now and 'id="weather-btn"' not in app_now and 'href="soiltest.php"' in app_now)

    # 4. Diagnosis photo upload -> stored in DB -> photo.php serves it to owner only
    diag_id = None
    temp_user = "phototest_" + uuid.uuid4().hex[:8]
    try:
        _, diag_page = get(follow, "/diagnose.php")
        token = csrf_from(diag_page)
        body, ctype = multipart({
            "csrf_token": token, "crop_code": "rice", "description": "HTTP photo test",
            "symptoms[]": "yellowing",
        }.items(), "photo", "leaf.png", "image/png", PNG_1PX)
        req = urllib.request.Request(BASE + "/diagnose.php", data=body,
                                     headers={"Content-Type": ctype}, method="POST")
        page = raw.open(req).read().decode("utf-8", "replace")
        check("diagnosis POST saves photo", "Diagnosis saved #" in page)
        diag_id = int(php_run("require 'includes/db.php'; $p = db_pdo(); "
                              "echo (int)$p->query(\"SELECT MAX(id) FROM diagnoses WHERE description = 'HTTP photo test'\")->fetchColumn();") or "0")
        check("diagnosis row created", diag_id > 0, str(diag_id))
        if diag_id:
            with follow.open(BASE + f"/photo.php?id={diag_id}") as r:
                served = r.read()
                ct = r.headers.get("Content-Type", "")
            check("photo.php returns uploaded bytes to owner", served == PNG_1PX and ct.startswith("image/png"), ct)
            # Non-staff second account must get 404.
            ph = php_run("echo password_hash('testpass123', PASSWORD_DEFAULT);")
            uid = php_run("require 'includes/db.php'; $p = db_pdo(); "
                          "$s = $p->prepare('INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)'); "
                          f"$s->execute(['Photo Test', '{temp_user}', '{temp_user}@example.test', '{ph}']); echo $p->lastInsertId();")
            jar3 = http.cookiejar.CookieJar()
            f3 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar3))
            r3 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar3), NoRedirect())
            login(r3, temp_user, "testpass123")
            try:
                with f3.open(BASE + f"/photo.php?id={diag_id}") as r:
                    code3 = r.status
            except urllib.error.HTTPError as e:
                code3 = e.code
            check("photo.php returns 404 to another farmer", code3 == 404, str(code3))
            php_run("require 'includes/db.php'; $p = db_pdo(); $p->prepare('DELETE FROM users WHERE id = ?')->execute([%d]);" % int(uid or 0))
    finally:
        cleanup_diagnosis(diag_id)

    print(f"\n{'PASS' if not FAILED else 'FAIL'}: {len(FAILED)} failed")
    sys.exit(0 if not FAILED else 1)


if __name__ == "__main__":
    main()
