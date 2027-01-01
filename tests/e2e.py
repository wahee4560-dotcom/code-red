"""Front-end test in a real browser. Start the site, then: python tests/e2e.py
(needs: pip install playwright && playwright install chromium)"""
from playwright.sync_api import sync_playwright
import time

with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page(viewport={"width": 360, "height": 740})
    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.goto("http://127.0.0.1:8000")
    page.fill("[name=name]", f"e2e{int(time.time())}")
    page.fill("[name=password]", "secret123")
    page.click("button[value=register]")
    page.wait_for_selector(".tile")
    page.click(".tile >> text=Campus Fix")
    for field, value in [("category", "AC"), ("location", "Room 2"), ("description", "Not cooling")]:
        page.fill(f"[name={field}]", value)
    page.click("form:visible >> text=Add")
    page.wait_for_selector("text=Saved successfully")
    for tab in ["Lost and Found", "Slot Booking", "Blood Donation", "Timetable and Events", "Tutor Finder", "Notifications", "Home"]:
        page.click(f"nav >> text={tab}")
        page.wait_for_timeout(400)
        assert page.evaluate("document.documentElement.scrollWidth") <= 360, f"{tab} is too wide"
    page.click("nav >> text=Lost and Found")
    assert page.locator("input[name=place]").count() == 1, "lost item place must be free text"
    assert not errors, errors
    print("PASS front-end: register, report, success message, all tabs fit 360 px")
    browser.close()
