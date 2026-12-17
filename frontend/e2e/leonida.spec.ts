import { expect, test, type Page } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

/** Testvideos liegen bei den Backend-Tests */
const fixture = (name: string) => fileURLToPath(new URL(`../../backend/tests/fixtures/${name}`, import.meta.url))

/**
 * Durchgängige Browser-Tests mit den Testdaten aus `php artisan leonida:e2e-seed`:
 * e2e-admin (Administrator), e2e-alice und e2e-bob (Bearbeiter), eine Tankstelle,
 * ein Loot-Pin des Admins und eine Waffe. Die Tests bauen aufeinander auf (ein Worker, feste Reihenfolge).
 */
const PASSWORD = 'e2e-passwort-123'

async function login(page: Page, username: string) {
  await page.goto('/')
  await page.getByRole('button', { name: 'Anmelden' }).click()
  await page.locator('input[autocomplete=username]').fill(username)
  await page.locator('input[type=password]').fill(PASSWORD)
  await page.keyboard.press('Enter')
  await expect(page.locator('.user')).toContainText(username)
}

const hits = (page: Page) => page.locator('.sidebar .count strong')

/** Rechtsklick in die Kartenmitte und einen Menüpunkt wählen */
async function contextMenu(page: Page, item: string) {
  const box = (await page.locator('.map').boundingBox())!
  // trifft der Klick zufällig einen Marker, kommt kein Kontextmenü: dann etwas daneben noch einmal
  for (const dx of [0.6, 0.66, 0.54]) {
    await page.mouse.click(box.x + box.width * dx, box.y + box.height * 0.5, { button: 'right' })
    if (await page.locator('.ctx').isVisible()) break
    await page.waitForTimeout(300)
  }
  await page.getByRole('button', { name: item }).click()
}

test.describe.configure({ mode: 'serial' })

test('Gäste sehen die Karte und keinen Ersteller-Filter', async ({ page }) => {
  await page.goto('/')
  await expect(hits(page)).toHaveText('2')
  await expect(page.getByText('Orte von gtadb.org zeigen')).toHaveCount(0)
  await expect(page.getByText('Hinweise zeigen')).toHaveCount(0)
  await expect(page.locator('.sidebar .author')).toHaveCount(0)
  // Ortsnamen: in der Übersicht Regionen sichtbar, Stadtteile erst nah; Schalter blendet alles aus
  await page.getByRole('button', { name: 'Ganze Karte zeigen' }).click()
  await expect(page.locator('.pl-region span', { hasText: 'Kelly County' })).toBeVisible()
  await expect(page.locator('.place-label span', { hasText: 'Little Cuba' })).toBeHidden()
  // Ebenen-Menü unten rechts
  await page.getByRole('button', { name: 'Kartenebenen' }).click()
  await page.getByRole('dialog', { name: 'Kartenebenen' }).getByText('Ortsnamen').click()
  await expect(page.locator('.place-label')).toHaveCount(0)
  await expect(page.getByText('Schärfere Zoomstufen 7–8')).toHaveCount(0) // Testkarte hat keine KI-Stufen
  await page.getByRole('dialog', { name: 'Kartenebenen' }).getByText('Ortsnamen').click()
  await page.keyboard.press('Escape')
  await expect(page.getByRole('dialog', { name: 'Kartenebenen' })).toHaveCount(0)
  await expect(page.locator('.pl-region span', { hasText: 'Kelly County' })).toBeVisible()
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Tankstelle' })).toBeVisible()
})

test('Bearbeiter dürfen Fremdes nicht ändern und keine Waffen anlegen', async ({ page }) => {
  await login(page, 'e2e-alice')
  await page.locator('.sidebar .row', { hasText: 'E2E Admin-Versteck' }).click()
  await expect(page.getByRole('dialog').locator('header h2')).toHaveText('E2E Admin-Versteck')
  await expect(page.getByRole('dialog').locator('.actions')).toHaveCount(0)

  // Dialog lässt sich am Kopf verschieben, Doppelklick setzt zurück
  const head = page.getByRole('dialog').locator('header')
  // Inhalt (Puzzle-Bezüge, Bilder) erst fertig laden lassen, sonst verschiebt sich der zentrierte Dialog noch
  await page.waitForLoadState('networkidle')
  await page.waitForTimeout(300)
  const before = (await page.getByRole('dialog').boundingBox())!
  const h = (await head.boundingBox())!
  await page.mouse.move(h.x + 60, h.y + h.height / 2)
  await page.mouse.down()
  await page.mouse.move(h.x + 260, h.y + h.height / 2 + 40, { steps: 5 })
  await page.mouse.up()
  const after = (await page.getByRole('dialog').boundingBox())!
  expect(Math.abs(after.x - before.x - 200)).toBeLessThanOrEqual(1.5)
  expect(Math.abs(after.y - before.y - 40)).toBeLessThanOrEqual(1.5)
  await head.dblclick({ position: { x: 60, y: h.height / 2 } })
  expect(Math.round((await page.getByRole('dialog').boundingBox())!.x)).toBe(Math.round(before.x))
  await page.keyboard.press('Escape')

  await page.goto('/waffen')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  // legendäre Waffe: Name in Gelb mit Stern
  await expect(page.locator('h3.legendary-name', { hasText: 'E2E Test-Pistole' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Neue Waffe' })).toHaveCount(0)
})

test('Bearbeiter legt einen Hinweis an und darf ihn bearbeiten', async ({ page }) => {
  await login(page, 'e2e-alice')
  await contextMenu(page, 'Neuer Hinweis hier')
  await page.locator('#pe-title').fill('E2E Zettel')
  await page.getByRole('button', { name: 'Code hinzufügen' }).click()
  await page.getByPlaceholder('Code *').fill('4711')
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(page.getByRole('dialog').locator('header h2')).toHaveText('E2E Zettel')
  await expect(page.getByRole('dialog')).toContainText('Hinweis')
  await expect(page.getByRole('dialog').locator('.actions')).toBeVisible()

  // Beim Bearbeiten lässt sich die Art eines Hinweises nicht mehr ändern
  await page.getByRole('dialog').getByRole('button', { name: 'Bearbeiten' }).click()
  await expect(page.locator('#pe-title')).toHaveValue('E2E Zettel')
  await expect(page.getByRole('dialog').getByRole('radiogroup', { name: 'Art', exact: true })).toHaveCount(0)

  // Ort direkt aus dem Hinweis anlegen: Karte, Fadenkreuz, zurück in den Hinweis
  await page.locator('#pe-place').fill('E2E Diner')
  await page.locator('.results').getByRole('button', { name: '„E2E Diner“ als neuen Ort auf der Karte anlegen' }).click()
  await expect(page.locator('.bar')).toContainText('Neuen Ort „E2E Diner“ für den Hinweis')
  await page.locator('.bar').getByRole('button', { name: 'Hier setzen' }).click()
  await expect(page.getByRole('dialog').locator('header h2')).toHaveText('Neuer Ort')
  await expect(page.getByRole('dialog').getByRole('radiogroup', { name: 'Art', exact: true })).toHaveCount(0)
  await expect(page.locator('#pe-title')).toHaveValue('E2E Diner')
  await page.locator('.poi-opt').first().click()
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(page.getByRole('dialog').locator('header h2')).toHaveText('Hinweis bearbeiten')
  await expect(page.locator('#pe-title')).toHaveValue('E2E Zettel')
  await expect(page.getByPlaceholder('Code *')).toHaveValue('4711')
  await expect(page.locator('.picker .chosen')).toContainText('E2E Diner')
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(page.getByRole('dialog').locator('.hint-head .links')).toContainText('E2E Diner')

  await page.keyboard.press('Escape')
  await page.getByRole('radio', { name: 'Hinweise', exact: true }).click()
  await expect(hits(page)).toHaveText('1')
  await page.getByRole('radio', { name: 'Alles', exact: true }).click()
})

test('Easteregg: eigenes Symbol unabhängig von der Art, Filter, Detail als Dialog', async ({ page }) => {
  await login(page, 'e2e-alice')
  await contextMenu(page, 'Neuer Loot-Pin hier')
  await page.locator('#pe-title').fill('E2E Geisterauto')
  await page.getByRole('checkbox', { name: /Easteregg/ }).check()
  await page.locator('button[type=submit][form=pin-form]').click()
  const dialog = page.getByRole('dialog')
  await expect(dialog.locator('header h2')).toHaveText('E2E Geisterauto')
  await expect(dialog.locator('.type.egg')).toHaveText('Easteregg')
  await page.keyboard.press('Escape')
  await expect(page).toHaveURL(/\/$/)
  await expect(page.locator('.egg-marker')).toHaveCount(1)
  // Easteregg ist ein normaler Filter-Chip: an = nur Eastereggs, aus = alles (Ausblenden gibt es nicht)
  await expect(page.locator('.sidebar .select-row')).toHaveCount(0)
  const egg = page.locator('.sidebar .egg-chip')
  await egg.click()
  await expect(egg).toHaveAttribute('aria-pressed', 'true')
  await expect(hits(page)).toHaveText('1')
  await egg.click()
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Geisterauto' })).toHaveCount(1)
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Geisterauto' }).locator('.egg-row')).toHaveCount(1)
})

test('Puzzle anlegen mit Belohnung, Hinweis direkt aus dem Editor setzen, Fortschritt abhaken', async ({ page }) => {
  await login(page, 'e2e-alice')
  await page.goto('/puzzle')
  await page.getByRole('button', { name: 'Neues Puzzle' }).click()
  await page.locator('#tf-name').fill('E2E Puzzle')
  await page.getByPlaceholder('Waffe suchen …').fill('test-pistole')
  await page.locator('.menu li', { hasText: 'E2E Test-Pistole' }).click()
  const steps = page.locator('#trail-form li.step')
  await steps.nth(0).locator('input[required]').fill('Zettel lesen')
  await steps.nth(0).locator('input[type=search]').fill('zettel')
  await page.locator('.results .res', { hasText: 'E2E Zettel' }).click()
  await steps.nth(1).locator('input[required]').fill('Versteck finden')
  await steps.nth(1).getByRole('button', { name: 'Hinweis auf Karte setzen' }).click()

  // Fadenkreuz → Hinweis-Dialog (Art fest) mit Titel aus dem Schritt → zurück in den Editor
  await page.getByRole('button', { name: 'Hier setzen' }).click()
  await expect(page.locator('#pe-title')).toHaveValue('Versteck finden')
  await expect(page.getByRole('radio', { name: 'Loot-Fundort' })).toHaveCount(0)
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(page).toHaveURL(/\/puzzle$/)
  await expect(steps.nth(1).locator('.chosen')).toContainText('Versteck finden')
  await page.locator('button[type=submit][form=trail-form]').click()

  await expect(page).toHaveURL(/\/puzzle\/\d+$/)
  await expect(page.locator('.rewards')).toContainText('E2E Test-Pistole')
  await expect(page.locator('.step')).toHaveCount(2)
  await page.locator('.step .num').first().click()
  await expect(page.locator('.progress')).toContainText('1 von 2 erledigt')

  await page.getByRole('button', { name: 'Auf Karte zeigen' }).click()
  await expect(page.locator('.trail-bar')).toContainText('E2E Puzzle')
  await expect(page.locator('.trail-badge')).toHaveCount(2)
  // aktives Puzzle: Liste zeigt nur seine Hinweise, Hinweis in der Seitenleiste
  await expect(page.locator('.puzzle-note')).toContainText('E2E Puzzle')
  // zwei Hinweise plus der Ort, den „E2E Zettel“ verknüpft
  await expect(page.locator('.sidebar .row')).toHaveCount(3)
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Diner' })).toBeVisible()
  await page.locator('.puzzle-note').getByRole('button', { name: 'Puzzle schließen' }).click()
  await expect(page.locator('.puzzle-note')).toHaveCount(0)
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Admin-Versteck' })).toBeVisible()

  // ganze Karte zeigen: weit herausgezoomt
  await page.getByRole('button', { name: 'Ganze Karte zeigen' }).click()
  await expect(page.locator('.leaflet-marker-icon').first()).toBeVisible()
})

test('Hinweis mit Ort, Waffe und Schritten; Ort wird Fundort der Waffe', async ({ page }) => {
  await login(page, 'e2e-alice')
  await contextMenu(page, 'Neuer Hinweis hier')
  await page.locator('#pe-title').fill('E2E Inselhinweis')
  await page.locator('#pe-place').fill('tankstelle')
  await page.locator('.results .res', { hasText: 'E2E Tankstelle' }).click()
  await page.getByPlaceholder('Waffe suchen …').fill('test-pistole')
  await page.locator('.menu li', { hasText: 'E2E Test-Pistole' }).click()
  await page.getByRole('button', { name: 'Schritt hinzufügen' }).click()
  await page.getByLabel('Schritt 1: Text').fill('Als Erstes müssen wir auf die Insel schwimmen.')
  await page.getByRole('button', { name: 'Schritt hinzufügen' }).click()
  // 1×1-PNG als Bild zu Schritt 2
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64')
  await page.locator('li.step').nth(1).locator('input[type=file]').setInputFiles({ name: 'insel.png', mimeType: 'image/png', buffer: png })
  await expect(page.locator('li.step').nth(1).locator('img')).toBeVisible()
  await page.getByLabel('Schritt 2: Text').fill('Hinter dem Haus liegt der Schlüssel.')
  await page.locator('button[type=submit][form=pin-form]').click()

  const dialog = page.getByRole('dialog')
  await expect(dialog.locator('header h2')).toHaveText('E2E Inselhinweis')
  await expect(dialog.locator('.hint-head .links')).toContainText('E2E Tankstelle')
  await expect(dialog.locator('.hstep')).toHaveCount(2)
  await expect(dialog.locator('.hstep').nth(0)).toContainText('Als Erstes müssen wir auf die Insel schwimmen.')
  await expect(dialog.locator('.hstep').nth(1).locator('img')).toBeVisible()
  // nur die Schritte scrollen, der Kopf bleibt stehen
  expect(await dialog.locator('.hint-steps').evaluate((el) => getComputedStyle(el).overflowY)).toBe('auto')

  await dialog.locator('.link-chip', { hasText: 'E2E Test-Pistole' }).click()
  await expect(page.locator('.locations')).toContainText('E2E Tankstelle')
  await expect(page.locator('.locations')).toContainText('über Hinweis')
  await expect(page.locator('.locations')).toContainText('E2E Puzzle')
})

test('Fortschritt ist pro Person, fremdes Puzzle nicht bearbeitbar', async ({ page }) => {
  await login(page, 'e2e-bob')
  await page.goto('/spuren')
  await expect(page).toHaveURL(/\/puzzle$/)
  await page.getByText('E2E Puzzle').click()
  await expect(page.locator('.progress')).toContainText('0 von 2 erledigt')
  await expect(page.getByRole('button', { name: 'Bearbeiten' })).toHaveCount(0)
})

test('Admin: Ersteller-Filter und Benutzer anlegen über das Menü', async ({ page }) => {
  await login(page, 'e2e-admin')
  await page.locator('.sidebar .author select').selectOption({ label: 'e2e-alice' })
  await expect(hits(page)).toHaveText('5')
  // „Hinweise“ ist ein Chip wie die Loottypen: nur noch Alices Hinweise, keine Orte oder Loot
  await page.locator('.sidebar .chip', { hasText: 'Hinweise' }).click()
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Zettel' })).toBeVisible()
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Diner' })).toHaveCount(0)
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Geisterauto' })).toHaveCount(0)
  await page.locator('.sidebar .chip', { hasText: 'Hinweise' }).click()
  await page.locator('.sidebar .author select').selectOption({ label: 'Alle' })

  await page.locator('.user .btn').click()
  await page.getByRole('link', { name: 'Benutzer anlegen' }).click()
  await expect(page).toHaveURL(/\/admin/)
  const username = page.locator('section form input').first()
  await expect(username).toBeFocused()
  await username.fill('e2e-carol')
  await page.locator('input[autocomplete=off]').fill('start-passwort-123')
  await page.getByRole('button', { name: 'Anlegen' }).click()
  await expect(page.locator('table')).toContainText('e2e-carol')

  // Admin darf fremde Pins bearbeiten
  await page.goto('/')
  await page.locator('.sidebar .row', { hasText: 'E2E Zettel' }).click()
  await expect(page.getByRole('dialog').locator('.actions')).toBeVisible()
})

test('Puzzle mit Verzweigung: gemeinsamer Schritt, dann Strang A und B', async ({ page }) => {
  await login(page, 'e2e-bob')
  await page.goto('/puzzle')
  await page.getByRole('button', { name: 'Neues Puzzle' }).click()
  await page.locator('#tf-name').fill('E2E Entscheidung')
  const steps = page.locator('#trail-form li.step')
  await steps.nth(0).locator('input[required]').fill('Anruf annehmen')
  await steps.nth(1).getByRole('button', { name: 'Schritt entfernen' }).click()
  await page.getByRole('button', { name: 'Verzweigung hinzufügen' }).click()
  await page.getByLabel('Name von Strang A').fill('Polizei rufen')
  await page.getByLabel('Name von Strang B').fill('Selbst erledigen')
  const fork = page.locator('#trail-form .fork')
  await fork.locator('.branch').nth(0).locator('li.step input[required]').fill('Aufs Revier')
  await fork.locator('.branch').nth(1).locator('li.step input[required]').fill('Hinterhalt legen')
  await fork.getByRole('button', { name: 'Schritt in B' }).click()
  await fork.locator('.branch').nth(1).locator('li.step').nth(1).locator('input[required]').fill('Beute holen')
  await expect(page.locator('#trail-form .num')).toHaveText(['1', 'A1', 'B1', 'B2'])
  await page.locator('button[type=submit][form=trail-form]').click()

  await expect(page.locator('h1')).toHaveText('E2E Entscheidung')
  await expect(page.locator('.fork')).toContainText('Verzweigung')
  await expect(page.locator('.branch-head')).toHaveText(['A Polizei rufen', 'B Selbst erledigen'])
  await expect(page.locator('.step .num')).toHaveText(['1', 'A1', 'B1', 'B2'])
  // ohne Fortschritt zählt der längste Weg: 1 + B (2) = 3
  await expect(page.locator('.progress')).toContainText('0 von 3 erledigt (ein Weg)')
  await page.locator('.step', { hasText: 'Aufs Revier' }).locator('.num').click()
  // Strang A gewählt: 1 + A (1) = 2
  await expect(page.locator('.progress')).toContainText('1 von 2 erledigt')
  // Strang A komplett erledigt → auch die Abzweigung gilt als erledigt
  await expect(page.locator('.fork-no')).toHaveClass(/done/)
  await page.locator('.step', { hasText: 'Aufs Revier' }).locator('.num').click()
  await expect(page.locator('.fork-no')).not.toHaveClass(/done/)
  await page.goto('/puzzle')
  await expect(page.locator('.meta', { hasText: 'verzweigt in 2 Stränge' })).toBeVisible()
})

test('Puzzle: Stränge wieder zusammenführen', async ({ page }) => {
  await login(page, 'e2e-bob')
  await page.goto('/puzzle')
  await page.getByRole('button', { name: 'Neues Puzzle' }).click()
  await page.locator('#tf-name').fill('E2E Wiedersehen')
  const steps = page.locator('#trail-form li.step')
  await steps.nth(0).locator('input[required]').fill('Anruf')
  await steps.nth(1).getByRole('button', { name: 'Schritt entfernen' }).click()
  await page.getByRole('button', { name: 'Verzweigung hinzufügen' }).click()
  const fork = page.locator('#trail-form .fork')
  await fork.locator('li.step').nth(0).locator('input[required]').fill('Revier')
  await fork.locator('li.step').nth(1).locator('input[required]').fill('Hinterhalt')
  await fork.getByRole('button', { name: 'Schritt in B' }).click()
  await fork.locator('.branch').nth(1).locator('li.step').nth(1).locator('input[required]').fill('Beute')
  await page.getByRole('button', { name: 'Stränge zusammenführen' }).click()
  const merge = page.locator('#trail-form .merge')
  await merge.locator('li.step input[required]').fill('Belohnung abholen')
  await expect(page.locator('#trail-form .num')).toHaveText(['1', 'A1', 'B1', 'B2', '3'])
  // weiterer Strang landet vor der Zusammenführung
  await fork.getByRole('button', { name: 'Weiteren Strang' }).click()
  await fork.locator('.branch').nth(2).locator('li.step input[required]').fill('Fliehen')
  await expect(page.locator('#trail-form .num')).toHaveText(['1', 'A1', 'B1', 'B2', 'C1', '3'])
  await expect(page.locator('#trail-form .fork-no')).toHaveText('2')
  await page.getByRole('button', { name: 'Gesundheit' }).click()
  await page.getByRole('button', { name: 'Fokus' }).click()
  await page.locator('button[type=submit][form=trail-form]').click()

  await expect(page.locator('h1')).toHaveText('E2E Wiedersehen')
  await expect(page.locator('.merge')).toContainText('Danach für alle')
  await expect(page.locator('.fork-no')).toHaveText('2')
  await expect(page.locator('.reward.boost')).toHaveText(['Gesundheit', 'Fokus'])
  await expect(page.locator('.merge .step')).toContainText('Belohnung abholen')
  await expect(page.locator('.step .num')).toHaveText(['1', 'A1', 'B1', 'B2', 'C1', '3'])
  // ohne Fortschritt zählt der längste Weg: 1 + B (2) + 1 = 4
  await expect(page.locator('.progress')).toContainText('0 von 4 erledigt')
  await page.setViewportSize({ width: 1100, height: 1100 })
  await page.screenshot({ path: test.info().outputPath('zusammen.png'), fullPage: true })

  // Bearbeiten: Zusammenführung bleibt erhalten
  await page.getByRole('button', { name: 'Bearbeiten' }).click()
  await expect(page.locator('#trail-form .merge li.step input[required]')).toHaveValue('Belohnung abholen')
})

test('Ort mit Beute: Juwelier mit Geld und Schmuck, Ring um das Symbol, zählt auch als Loot', async ({ page }) => {
  await login(page, 'e2e-alice')
  await contextMenu(page, 'Neuer Ort (POI) hier')
  await page.locator('#pe-title').fill('E2E Juwelier')
  await page.locator('.poi-opt', { hasText: 'Juwelier' }).click()
  const dialog = page.getByRole('dialog')
  await expect(dialog.getByText('Beute', { exact: false }).first()).toBeVisible()
  await expect(page.locator('#pe-req')).toHaveCount(0)
  await dialog.locator('.chips .chip', { hasText: 'Schmuck' }).click()
  await dialog.locator('.chips .chip', { hasText: 'Geld' }).click()
  await page.locator('#pe-cash').fill('1200')
  await page.locator('#pe-req').fill('Vitrinen einschlagen')
  await expect(dialog.getByText('Status', { exact: true })).toHaveCount(0)
  await page.locator('button[type=submit][form=pin-form]').click()

  await expect(dialog.locator('header h2')).toHaveText('E2E Juwelier')
  await expect(dialog.locator('.types')).toContainText('Juwelier')
  await expect(dialog.locator('.types')).toContainText('Schmuck')
  await expect(dialog.locator('.types')).toContainText('Geld')
  await expect(dialog.locator('.values')).toContainText('1.200')
  await expect(dialog.locator('.badges')).toContainText('Respawn')
  await page.keyboard.press('Escape')

  await page.getByLabel('Pins durchsuchen').fill('E2E Juwelier')
  await expect(page.locator('.sidebar .row .place-ring')).toHaveCount(1)
  await expect(page.locator('.sidebar .row')).toContainText('Juwelier · ')
  await page.getByRole('radio', { name: 'Loot', exact: true }).click()
  await expect(hits(page)).toHaveText('1')
  await page.getByRole('radio', { name: 'Orte', exact: true }).click()
  await expect(hits(page)).toHaveText('1')
  await page.getByRole('radio', { name: 'Hinweise', exact: true }).click()
  await expect(hits(page)).toHaveText('0')
  await page.getByRole('radio', { name: 'Alles', exact: true }).click()
  await page.locator('.sidebar .row').first().click()
  await expect(page.locator('.poi-ring.selected')).toBeVisible()
})

test('Fahrzeug mit Sitz- und Lagerplätzen; Kachel zeigt Rating und Plätze', async ({ page }) => {
  await login(page, 'e2e-admin')
  await page.goto('/fahrzeuge')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await page.getByRole('button', { name: 'Neues Fahrzeug' }).click()
  await page.locator('#vf-name').fill('E2E Stanier')
  await page.locator('#vf-seats').fill('4')
  await page.locator('#vf-storage').fill('6')
  await page.locator('#vf-on').fill('633')
  await page.locator('#vf-off').fill('350')
  await page.locator('button[type=submit][form=vehicle-form]').click()
  await expect(page.locator('.props')).toContainText('Lagerplätze')
  await page.goto('/fahrzeuge')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  const tile = page.locator('.tile', { hasText: 'E2E Stanier' })
  await expect(tile.locator('[title="On Road Rating"]')).toHaveText('633')
  await expect(tile.locator('[title="Off Road Rating"]')).toHaveText('350')
  await page.setViewportSize({ width: 560, height: 900 })
  await tile.screenshot({ path: test.info().outputPath('kachel.png') })
  await expect(tile.locator('[title="Sitzplätze"]')).toHaveText('4')
  await expect(tile.locator('[title="Lagerplätze"]')).toHaveText('6')
})

test('„Neu“ im Menü: Art wählen, Fadenkreuz, Editor mit dieser Art', async ({ page }) => {
  await login(page, 'e2e-bob')
  await page.goto('/puzzle')
  await page.getByRole('button', { name: 'Neu', exact: true }).click()
  await page.getByRole('button', { name: 'Ort (POI)' }).click()
  await expect(page).toHaveURL(/\/$/)
  await expect(page.locator('.bar')).toContainText('Neuer Ort')
  await page.locator('.bar').getByRole('button', { name: 'Hier setzen' }).click()
  await expect(page.getByRole('dialog').locator('header h2')).toHaveText('Neuer Ort')
  await page.getByRole('dialog').getByRole('button', { name: 'Abbrechen' }).click()
  await expect(page.locator('.fab')).toHaveCount(0)
})

test('Waffe mit Basismodell: Striche auf den Balken, Varianten am Basismodell', async ({ page }) => {
  await login(page, 'e2e-admin')
  await page.goto('/waffen')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await page.getByRole('button', { name: 'Neue Waffe' }).click()
  await page.locator('#wf-name').fill('E2E Sportflinte')
  await page.getByLabel('Schaden', { exact: true }).fill('7,2')
  await page.getByLabel('Treffgenauigkeit', { exact: true }).fill('4,8')
  await page.locator('button[type=submit][form=weapon-form]').click()
  await expect(page.locator('h1')).toContainText('E2E Sportflinte')

  await page.goto('/waffen')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await page.getByRole('button', { name: 'Neue Waffe' }).click()
  await page.locator('#wf-name').fill('E2E Woodhatch')
  await page.getByPlaceholder('Basismodell suchen …').fill('E2E Sport')
  await page.locator('.menu li', { hasText: 'E2E Sportflinte' }).click()
  await expect(page.getByPlaceholder('Basismodell suchen …')).toHaveCount(0)
  await page.getByRole('button', { name: 'Werte vom Basismodell übernehmen' }).click()
  await expect(page.getByLabel('Treffgenauigkeit', { exact: true })).toHaveValue('4,8')
  await page.getByLabel('Schaden', { exact: true }).fill('8')
  await page.getByLabel('Treffgenauigkeit', { exact: true }).fill('4,4')
  await page.locator('button[type=submit][form=weapon-form]').click()

  await expect(page.locator('h1')).toContainText('E2E Woodhatch')
  await expect(page.locator('.props')).toContainText('Basismodell')
  await expect(page.locator('.stats .base')).toHaveCount(2)
  await expect(page.locator('.stats')).toContainText('+0,8 zum Basismodell')
  await expect(page.locator('.stats')).toContainText('−0,4 zum Basismodell')
  await page.locator('.card').screenshot({ path: test.info().outputPath('variante.png') })
  await page.locator('.props a', { hasText: 'E2E Sportflinte' }).click()
  await expect(page.locator('h1')).toContainText('E2E Sportflinte')
  await expect(page.locator('.variants')).toContainText('E2E Woodhatch')
  await expect(page.locator('.stats .base')).toHaveCount(0)
  await page.goto('/waffen')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await expect(page.locator('.tile', { hasText: 'E2E Woodhatch' }).locator('.mini u')).toHaveCount(2)
})

test('Waffen-Mods: Kategorien wählen, feste Reihenfolge in Detail und Kachel; Fundort-Filter', async ({ page }) => {
  // Gast: Standard „Mit Fundort“
  await page.goto('/waffen')
  await expect(page.getByLabel('Fundort-Filter')).toHaveValue('found')
  await expect(page.locator('.tile', { hasText: 'E2E Sportflinte' })).toHaveCount(0)
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await expect(page.locator('.tile', { hasText: 'E2E Sportflinte' })).toBeVisible()

  await login(page, 'e2e-admin')
  await page.goto('/waffen')
  await expect(page.getByLabel('Fundort-Filter')).toHaveValue('mine')
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await page.getByRole('button', { name: 'Neue Waffe' }).click()
  await page.locator('#wf-name').fill('E2E Unikat')
  // bewusst in falscher Reihenfolge anklicken
  await page.locator('.mod-chip', { hasText: 'Schaft' }).click()
  await page.locator('.mod-chip', { hasText: 'Lauf' }).click()
  await page.locator('.mod-chip', { hasText: 'Visier' }).click()
  await page.locator('.mod-chip', { hasText: 'Schaft' }).click()
  await page.locator('.mod-chip', { hasText: 'Schaft' }).click()
  await expect(page.locator('.mod-chip.on')).toHaveCount(3)
  await page.locator('button[type=submit][form=weapon-form]').click()
  await expect(page.locator('h1')).toContainText('E2E Unikat')
  expect(await page.locator('.mods-row img').evaluateAll((els) => els.map((e) => e.getAttribute('title')))).toEqual(['Lauf', 'Visier', 'Schaft'])
  await page.screenshot({ path: test.info().outputPath('mods.png') })

  await page.goto('/waffen')
  await expect(page.locator('.tile', { hasText: 'E2E Unikat' })).toHaveCount(0) // ohne Fundort
  await page.getByLabel('Fundort-Filter').selectOption('all')
  await expect(page.locator('.tile', { hasText: 'E2E Unikat' }).locator('.mods img')).toHaveCount(3)
})

test('Neuer Pin trotz aktiver Filter: Filter werden zurückgesetzt, der Pin ist sichtbar', async ({ page }) => {
  await login(page, 'e2e-alice')
  await page.getByRole('radio', { name: 'Orte', exact: true }).click()
  await page.getByLabel('Pins durchsuchen').fill('gibt es nicht')
  await expect(hits(page)).toHaveText('0')
  await contextMenu(page, 'Neuer Loot-Pin hier')
  await page.locator('#pe-title').fill('E2E Versteckt')
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(page.locator('.toast', { hasText: 'Filter zurückgesetzt' })).toBeVisible()
  await expect(page.getByLabel('Pins durchsuchen')).toHaveValue('')
  await expect(page.getByRole('radio', { name: 'Alles', exact: true })).toHaveAttribute('aria-checked', 'true')
  await page.keyboard.press('Escape')
  await page.getByLabel('Pins durchsuchen').fill('E2E Versteckt')
  await expect(page.locator('.sidebar .row', { hasText: 'E2E Versteckt' })).toBeVisible()
})

test('Hinweis ohne festen Ort: kein Marker, in Liste und Puzzle, später Ort festlegen', async ({ page }) => {
  await login(page, 'e2e-alice')
  await page.getByRole('button', { name: 'Neu', exact: true }).click()
  await page.getByRole('button', { name: 'Hinweis ohne festen Ort' }).click()
  const dialog = page.getByRole('dialog')
  await expect(dialog.getByLabel('Kein fester Ort', { exact: false })).toBeChecked()
  await expect(page.locator('#pe-place')).toHaveCount(0)
  await page.locator('#pe-title').fill('E2E QR-Plakat')
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(dialog.locator('header h2')).toHaveText('E2E QR-Plakat')
  await expect(dialog.locator('.roaming')).toContainText('Kein fester Ort')
  await expect(dialog.getByRole('button', { name: 'Verschieben' })).toHaveCount(0)
  await page.keyboard.press('Escape')

  await page.getByLabel('Pins durchsuchen').fill('E2E QR')
  await expect(page.locator('.sidebar .row')).toContainText('Hinweis · überall')
  await expect(page.locator('.sidebar .row .hint-icon.roaming')).toHaveCount(1)
  // auch mit „Nur im Kartenausschnitt“ sichtbar
  await expect(hits(page)).toHaveText('1')

  // Ort nachträglich festlegen
  await page.locator('.sidebar .row').first().click()
  await dialog.getByRole('button', { name: 'Bearbeiten' }).click()
  await dialog.getByLabel('Kein fester Ort', { exact: false }).uncheck()
  await expect(dialog.locator('.coords')).toContainText('Kartenmitte')
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(dialog.getByRole('button', { name: 'Verschieben' })).toBeVisible()
})

test('Puzzle-Schritt: Hinweis direkt ohne festen Ort anlegen', async ({ page }) => {
  await login(page, 'e2e-bob')
  await page.goto('/puzzle')
  await page.getByRole('button', { name: 'Neues Puzzle' }).click()
  await page.locator('#tf-name').fill('E2E Plakatjagd')
  const steps = page.locator('#trail-form li.step')
  await steps.nth(0).locator('input[required]').fill('QR-Code scannen')
  await steps.nth(0).screenshot({ path: test.info().outputPath('schritt.png') })
  await steps.nth(0).getByRole('button', { name: 'Hinweis ohne Ort' }).click()
  await expect(page.locator('#pe-title')).toHaveValue('QR-Code scannen')
  await expect(page.getByRole('dialog').getByLabel('Kein fester Ort', { exact: false })).toBeChecked()
  await page.locator('button[type=submit][form=pin-form]').click()
  await expect(page).toHaveURL(/\/puzzle$/)
  await expect(steps.nth(0).locator('.chosen')).toContainText('QR-Code scannen')
  // Abbrechen im Editor führt zurück ins Puzzle (kein Fadenkreuz)
  await steps.nth(1).locator('input[required]').fill('Zweiter')
  await steps.nth(1).getByRole('button', { name: 'Hinweis ohne Ort' }).click()
  await page.getByRole('dialog').getByRole('button', { name: 'Abbrechen' }).click()
  await expect(page).toHaveURL(/\/puzzle$/)
  await expect(page.locator('.crosshair')).toHaveCount(0)
  await steps.nth(1).getByRole('button', { name: 'Schritt entfernen' }).click()
  await page.locator('button[type=submit][form=trail-form]').click()
  await expect(page.locator('h1')).toHaveText('E2E Plakatjagd')
  await expect(page.locator('.step')).toContainText('Hinweis · überall')
})

test('Textkorrektur: exportieren, korrigiert hochladen, alt/neu prüfen, übernehmen', async ({ page }) => {
  await login(page, 'e2e-admin')
  const exported = await (await page.request.get('/api/admin/texts/export')).json()
  const item = exported.items.find((i: { label: string }) => i.label.includes('E2E Zettel') && i.label.endsWith('· Titel'))
  expect(item).toBeTruthy()
  item.text = 'E2E Zettel (korrigiert)'
  await page.goto('/admin')
  await page.getByRole('tab', { name: 'Textkorrektur' }).click()
  await page.getByLabel('Korrekturdatei').setInputFiles({ name: 'korrektur.json', mimeType: 'application/json', buffer: Buffer.from(JSON.stringify(exported)) })
  await page.getByRole('button', { name: 'Als Vorschlag hochladen' }).click()
  await expect(page.locator('.review h2')).toHaveText('korrektur.json')
  const change = page.locator('.changes li').first()
  await expect(change).toContainText('Titel')
  await expect(change.locator('ins')).toHaveText(' (korrigiert)')
  await page.locator('.panel.box').screenshot({ path: test.info().outputPath('freigabe.png') })
  await page.getByRole('button', { name: /Auswahl übernehmen/ }).click()
  await expect(page.locator('.review')).toContainText('Alles erledigt')
  await page.getByRole('button', { name: 'Alle Vorschläge' }).click()
  await expect(page.locator('.table')).toContainText('erledigt')
  await page.goto('/')
  await page.getByLabel('Pins durchsuchen').fill('korrigiert')
  await expect(page.locator('.sidebar .row')).toContainText('E2E Zettel (korrigiert)')
})

test.describe('Handy (iPhone-Größe)', () => {
  test.use({ viewport: { width: 402, height: 874 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 })

  const overlap = (a: { x: number; y: number; width: number; height: number }, b: { x: number; y: number; width: number; height: number }) =>
    a.x < b.x + b.width && b.x < a.x + a.width && a.y < b.y + b.height && b.y < a.y + a.height

  test('nichts ragt seitlich heraus, Bedienelemente überlappen nicht, Menü und „Neu“ gehen', async ({ page }) => {
    await login(page, 'e2e-alice')
    await page.waitForTimeout(800)
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(402)
    const header = (await page.locator('.app-header').boundingBox())!
    expect(header.x).toBeGreaterThanOrEqual(0)
    expect(header.x + header.width).toBeLessThanOrEqual(402)

    // Suchfeld der eingeklappten Liste ist sichtbar und frei
    const search = (await page.getByLabel('Pins durchsuchen').boundingBox())!
    expect(search.y + search.height).toBeLessThanOrEqual(874)
    const attribution = (await page.locator('.leaflet-control-attribution').boundingBox())!
    expect(attribution.height).toBeLessThan(24)
    expect(overlap(attribution, search)).toBe(false)
    const controls = (await page.locator('.controls').boundingBox())!
    const brand = (await page.locator('.brand').boundingBox())!
    expect(overlap(controls, brand)).toBe(false)
    expect(overlap(controls, header)).toBe(false)
    await expect(page.getByRole('button', { name: 'Hineinzoomen' })).toHaveCount(0)
    await page.screenshot({ path: test.info().outputPath('karte.png') })

    // Hauptmenü
    await page.getByRole('button', { name: 'Menü' }).click()
    await expect(page.locator('.nav-menu')).toContainText('Fahrzeuge')
    await page.screenshot({ path: test.info().outputPath('menue.png') })
    await page.locator('.nav-menu').getByRole('button', { name: 'Hinweis', exact: true }).click()
    await expect(page.locator('.bar')).toContainText('Neuer Hinweis')
    await page.screenshot({ path: test.info().outputPath('setzen.png') })
    await page.locator('.bar').getByRole('button', { name: 'Abbrechen' }).click()

    // Liste aufklappen über das Suchfeld
    await page.getByLabel('Pins durchsuchen').click()
    await expect(page.locator('.sidebar')).not.toHaveClass(/closed/)
    await page.waitForTimeout(400)
    await page.screenshot({ path: test.info().outputPath('liste.png') })
    await page.getByRole('button', { name: 'Liste einklappen' }).click()
    await expect(page.locator('.sidebar')).toHaveClass(/closed/)

    await page.goto('/fahrzeuge')
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(402)
    await page.screenshot({ path: test.info().outputPath('fahrzeuge.png') })
  })
})

test('Hinweis-Schritte mit Video und YouTube-Link: Vorschau, Wiedergabe, Klick-zum-Laden', async ({ page }) => {
  await login(page, 'e2e-alice')
  await contextMenu(page, 'Neuer Hinweis hier')
  await page.locator('#pe-title').fill('E2E Videohinweis')
  await page.getByRole('button', { name: 'Schritt hinzufügen' }).click()
  const input = page.locator('li.step').nth(0).locator('input[type=file]')
  // .mov (QuickTime) wird schon im Browser abgelehnt
  await input.setInputFiles({ name: 'iphone.mov', mimeType: 'video/quicktime', buffer: readFileSync(fixture('clip.mov')) })
  await expect(page.locator('.toast', { hasText: 'MP4 (H.264)' })).toBeVisible()
  // WebM (VP9) spielt auch das Test-Chromium ab
  await input.setInputFiles({ name: 'clip.webm', mimeType: 'video/webm', buffer: readFileSync(fixture('clip.webm')) })
  // Vorschau im Editor ist ein abspielbares Video mit Länge
  await expect(page.locator('li.step').nth(0).locator('video')).toHaveAttribute('poster', /_p\.webp$/)
  await expect(page.locator('li.step').nth(0).locator('.dur')).toHaveText('0:02')
  await page.getByLabel('Schritt 1: Text').fill('So sieht der Weg aus.')
  // zweiter Schritt: größeres Video als YouTube-Link
  await page.getByRole('button', { name: 'Schritt hinzufügen' }).click()
  await page.locator('li.step').nth(1).getByRole('button', { name: 'YouTube' }).click()
  await page.getByLabel('Schritt 2: YouTube-Link').fill('kein link')
  await expect(page.locator('li.step').nth(1)).toContainText('nicht nach einem YouTube-Link')
  await page.getByLabel('Schritt 2: YouTube-Link').fill('https://youtu.be/dQw4w9WgXcQ?t=42')
  await expect(page.locator('li.step').nth(1)).toContainText('erst nach Klick')
  await page.locator('ol.steps').screenshot({ path: test.info().outputPath('editor.png') })
  await page.locator('button[type=submit][form=pin-form]').click()

  const video = page.getByRole('dialog').locator('.hstep video')
  await expect(video).toBeVisible()
  await expect(video).toHaveAttribute('poster', /_p\.webp$/)
  await expect(video).toHaveAttribute('src', /\.webm$/)
  // Abspielen nur, wenn die Testumgebung die Uploads ausliefert (public/media → Test-Uploads)
  if (process.env.E2E_MEDIA_SERVED) {
    expect(await video.evaluate((v: HTMLVideoElement) => new Promise((res) => {
      v.onerror = () => res(`Fehler ${v.error?.code}`)
      v.onloadeddata = () => res(v.videoWidth)
      v.load()
    }))).toBe(160)
  }
  // YouTube: erst Platzhalter, nichts von YouTube geladen; nach Klick youtube-nocookie mit Startzeit
  const dialog = page.getByRole('dialog')
  await expect(dialog.locator('iframe')).toHaveCount(0)
  await dialog.locator('.yt').screenshot({ path: test.info().outputPath('youtube-platzhalter.png') })
  await page.route('https://www.youtube-nocookie.com/**', (route) => route.fulfill({ body: '<html><body>YouTube</body></html>', contentType: 'text/html' }))
  await dialog.getByRole('button', { name: 'Video von YouTube laden' }).click()
  await expect(dialog.locator('iframe')).toHaveAttribute('src', /^https:\/\/www\.youtube-nocookie\.com\/embed\/dQw4w9WgXcQ\?.*start=42/)
  await expect(dialog.getByRole('link', { name: 'Auf YouTube öffnen' })).toHaveAttribute('href', 'https://youtu.be/dQw4w9WgXcQ?t=42')
  await dialog.screenshot({ path: test.info().outputPath('video.png') })
})
