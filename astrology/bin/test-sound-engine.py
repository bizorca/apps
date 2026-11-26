#!/usr/bin/env python3
"""Headless-browser test for public/js/sound-engine.js.

    python3 bin/test-sound-engine.py [--notes] [--pages http://127.0.0.1:8080]

Runs `php bin/test-sound.php --json` for every preset program and the codec
vectors, opens a blank page in Playwright's Chromium (with
--use-mock-keychain --password-store=basic so macOS never prompts for the
Keychain, and autoplay allowed so an AudioContext runs without a click),
loads the engine and bin/test-sound-engine.js, and runs runSoundTests().
Exits 0 when every check passes. --notes prints the RMS/peak of each window.
--pages BASE also drives the real pages on a running dev server: every preset
page starts, plays, jumps a stage, and stops into the log form; the mixer adds
a layer and writes it into the address bar; the planetary page picks a day;
no page overflows a 375 px phone; no console errors anywhere.
Needs: pip install playwright && playwright install chromium.
"""
import json
import pathlib
import subprocess
import sys

from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parent.parent


def pages_test(browser, base, data, res, errors):
    def ok(label, cond, detail=''):
        if cond:
            res['passes'] += 1
        else:
            res['fails'].append(label + (': ' + str(detail) if detail else ''))

    page = browser.new_page(viewport={'width': 375, 'height': 812})
    page.on('pageerror', lambda e: errors.append('page ' + page.url + ': ' + str(e)))
    page.on('console', lambda m: errors.append('page console ' + page.url + ': ' + m.text) if m.type == 'error' else None)
    keys = sorted({k.split('-')[0] for k in data['programs'] if not k.startswith('mix')})
    for k in keys:
        page.goto(f'{base}/sound-play.php?p={k}')
        page.wait_for_load_state('networkidle')
        ok(f'page {k} no overflow', page.evaluate('document.documentElement.scrollWidth <= innerWidth + 1'))
        page.click('#snd-play')
        page.wait_for_timeout(1200)
        st = page.evaluate('SoundPlayer.state()')
        ok(f'page {k} playing', st['state'] == 'playing' and st['ctx'] == 'running' and st['layers'] > 0, st)
        stages = page.locator('.snd-stage')
        if stages.count() > 1:
            stages.nth(1).click()
            page.wait_for_timeout(600)
            st2 = page.evaluate('SoundPlayer.state()')
            ok(f'page {k} jumped', st2['elapsed'] >= float(stages.nth(1).get_attribute('data-start')), st2)
        page.wait_for_timeout(19000 if k == 'money' else 0)
        page.click('#snd-play')  # pause
        page.wait_for_timeout(500)
        ok(f'page {k} paused', page.evaluate('SoundPlayer.state()')['ctx'] == 'suspended')
        page.click('#snd-play')  # resume
        page.wait_for_timeout(500)
        page.click('#snd-stop')
        page.wait_for_timeout(300)
        ok(f'page {k} stopped', page.evaluate('SoundPlayer.state()')['state'] == 'ended')
        if k == 'money':
            ok('log form shows after 20 s', page.is_visible('#snd-log'))
            ok('log minutes filled', float(page.input_value('#snd-log input[name=minutes]')) > 0.3)
    # Planetary without a day picks one from the browser.
    page.goto(f'{base}/sound-play.php?p=planetary')
    page.wait_for_load_state('networkidle')
    ok('planetary picks a day', 'pl=' in page.url, page.url)
    # Mixer.
    page.goto(f'{base}/sound-play.php?mix=')
    page.wait_for_load_state('networkidle')
    ok('mixer no overflow', page.evaluate('document.documentElement.scrollWidth <= innerWidth + 1'))
    page.click('#snd-play')
    page.wait_for_timeout(500)
    page.select_option('#snd-add', 'bowl')
    page.wait_for_timeout(400)
    ok('mixer added a bowl to the URL', 'bowl_220_40_s_20' in page.url, page.url)
    ok('mixer engine has 3 layers', page.evaluate('SoundPlayer.state()')['layers'] == 3)
    page.locator('#snd-layers select').last.select_option('r')
    page.fill('#snd-name', 'Test mix')
    page.select_option('#snd-timer', '20')
    page.wait_for_timeout(400)
    ok('mixer mode change in URL', 'bowl_220_40_r_20' in page.url and 't=20' in page.url and 'n=Test%20mix' in page.url, page.url)
    ok('save form follows', page.input_value('#snd-save-form input[name=mix]') in page.url)
    page.locator('#snd-layers button', has_text='Remove').first.click()
    page.wait_for_timeout(400)
    ok('mixer removed pink', 'pink_' not in page.url, page.url)
    page.click('#snd-stop')
    page.close()


def main() -> int:
    data = json.loads(subprocess.check_output(['php', str(ROOT / 'bin/test-sound.php'), '--json']))
    errors = []
    with sync_playwright() as p:
        browser = p.chromium.launch(args=[
            '--use-mock-keychain', '--password-store=basic',
            '--autoplay-policy=no-user-gesture-required',
        ])
        page = browser.new_page()
        page.on('pageerror', lambda e: errors.append('pageerror: ' + str(e)))
        page.on('console', lambda m: errors.append('console.' + m.type + ': ' + m.text) if m.type == 'error' else None)
        page.goto('about:blank')
        page.add_script_tag(path=str(ROOT / 'public/js/sound-engine.js'))
        page.add_script_tag(path=str(ROOT / 'bin/test-sound-engine.js'))
        res = page.evaluate('data => runSoundTests(data)', data)
        if '--pages' in sys.argv:
            base = sys.argv[sys.argv.index('--pages') + 1].rstrip('/') + '/astrology'
            pages_test(browser, base, data, res, errors)
        browser.close()

    if '--notes' in sys.argv:
        for n in res['notes']:
            print(n)
    for f in res['fails']:
        print('FAIL', f)
    for e in errors:
        print('FAIL', e)
    print(f"{res['passes']} passed, {len(res['fails']) + len(errors)} failed ({len(data['programs'])} programs)")
    return 1 if res['fails'] or errors else 0


if __name__ == '__main__':
    sys.exit(main())
