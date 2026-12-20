"""Smoke test for a running local V2 editor with the seeded classic T-shirt.

Requires Python Playwright and Chromium. Pass the editor URL as the first
argument. Uses a fresh browser context. No order or AI request is submitted.
"""
import os
import sys

from playwright.sync_api import sync_playwright, expect


def check_editor(page, url):
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(url)
    review = page.locator(".mobile-order-btn")
    review.click()
    expect(page.locator("#toast")).to_have_class("toast show")
    expect(page.locator("#orderForm")).not_to_be_visible()

    page.locator("button.first-action").tap()
    field = page.locator(".inline-text-editor")
    field.fill("PRINTLAB STUDIO")
    field.press("Enter")
    fit = page.locator("#fitNotice button")
    expect(fit).to_be_visible()
    fit.tap()
    expect(fit).not_to_be_visible()
    page.locator("#editorUndo").tap()
    expect(fit).to_be_visible()
    page.locator("#editorRedo").tap()
    expect(fit).not_to_be_visible()
    page.evaluate("saveCurrentSideDraft()")
    page.reload()
    page.wait_for_function("layers.length === 1")
    page.locator("#mTabProps").tap()
    page.wait_for_function("""() => document.querySelector('#mainCanvas').getBoundingClientRect().bottom
        <= document.querySelector('.panel-right').getBoundingClientRect().top""")
    expect(page.locator("#textInput")).to_have_value("PRINTLAB STUDIO")
    page.locator(".finish-panel").tap()

    # Deliberately use a different area on the reverse to catch front-only crops.
    page.evaluate("""async () => {
        constructorConfig.printAreas.back = {side:'back', x:.25, y:.25, width:.5, height:.5, unit:'ratio'};
        await draftPut(constructorDraftKey('back'), {
            canvasSize: 600, layers: [{...serializeLayers()[0], rotation:35}]
        });
    }""")
    review.tap()
    expect(page.locator("#reviewImages img")).to_have_count(2)
    sizes = page.evaluate("""async () => Promise.all(reviewedDesigns.map(async design => {
        const image = new Image();
        image.src = design.print_image;
        await image.decode();
        const surface = document.createElement('canvas');
        surface.width = image.width;
        surface.height = image.height;
        const ctx = surface.getContext('2d');
        ctx.drawImage(image, 0, 0);
        const pixels = ctx.getImageData(0, 0, image.width, image.height).data;
        let filled = false;
        for (let i = 3; i < pixels.length; i += 4) {
            if (!pixels[i]) continue;
            filled = true;
            const x = (i >> 2) % image.width;
            const y = Math.floor((i >> 2) / image.width);
            if (!x || !y || x === image.width - 1 || y === image.height - 1)
                throw new Error('Content reaches PNG edge');
        }
        if (!filled) throw new Error('Blank print');
        return [image.width, image.height];
    }))""")
    assert sizes == [[864, 1008], [1200, 1200]], sizes
    page.locator("#reviewCard .btn-primary").tap()
    expect(page.locator("#orderForm")).to_be_visible()
    assert not errors, errors


if __name__ == "__main__":
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(executable_path=os.getenv("CHROMIUM_PATH"))
        for width, height in [(320, 568), (390, 844)]:
            tab = browser.new_page(viewport={"width": width, "height": height},
                                   is_mobile=True, has_touch=True)
            tab.set_default_timeout(5000)
            check_editor(tab, sys.argv[1])
            tab.close()
            print(f"Passed {width} x {height}")
        browser.close()
