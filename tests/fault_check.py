"""Fault injection: break one rule at a time and confirm the tests notice. Run: python tests/fault_check.py"""
import pathlib, subprocess, os
app = pathlib.Path("src/app.php"); original = app.read_text()
FAULTS = [
    ("Capacity check removed", "count($same) < PLACES[$row['place']] && ", ""),
    ("Staff check on report status removed", "need($staff, 'Only staff can do this', 403);\n            need(in_array($value, ['open'", "need(in_array($value, ['open'"),
    ("Past dates allowed", " && $text >= date('Y-m-d')", ""),
    ("Photo type check removed", "need(isset($types[$type]), 'Photo must be PNG or JPEG');", "$types[$type] ??= 'png';"),
    ("Students see all reports", "['reports', 'bookings']", "['bookings']"),
    ("Unapproved events shown", " WHERE t.status='approved'", ""),
]
try:
    for name, old, new in FAULTS:
        assert old in original, name
        app.write_text(original.replace(old, new, 1))
        out = subprocess.run([os.environ.get("PHP", "php"), "tests/run.php"], capture_output=True, text=True).stdout
        failed = [line.split()[1] for line in out.splitlines() if line.startswith("FAIL")]
        print(f"{name}|{', '.join(failed) if failed else 'NOT DETECTED'}")
finally:
    app.write_text(original)
