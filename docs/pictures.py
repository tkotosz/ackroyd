"""Capture the boards served by vendor/bin/turnout view. See AGENTS.md."""
from pathlib import Path
from playwright.sync_api import sync_playwright

pictures = Path(__file__).parent / 'pictures'
commands = {
    'logs': ('cloud:logs:list', 'ListEveryNode'),
    'query': ('cloud:db:query', 'ReadStatement'),
    'tunnels': ('Close a tunnel', 'ChooseTunnels'),
    'fastly': ('cloud:fastly:versions', 'ReadFastlyCredentials'),
    'mesh': ('mesh:logs:request', 'FindMesh'),
    'update': ('self-update', 'FindThisPhar'),
}

with sync_playwright() as playwright:
    browser = playwright.chromium.launch()
    page = browser.new_page(viewport={'width': 6800, 'height': 820})
    page.goto('http://127.0.0.1:8070/?fit')
    for name, (command, first_step) in commands.items():
        page.locator('.pipelines').get_by_text(f'{command} command', exact=True).click()
        page.locator(f'[data-chip="{first_step}"]').wait_for()
        page.evaluate('document.fonts.ready')
        page.locator('.stage .wires').screenshot(path=pictures / f'{name}.png')
    browser.close()
