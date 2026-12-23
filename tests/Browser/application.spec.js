import { readFile } from 'node:fs/promises'
import { dirname, join } from 'node:path'
import { expect, test } from '@playwright/test'

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAACQkWg2AAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAGUlEQVQokWOUs4pnIAUwkaR6VMOohiGlAQBi7wDXa+wMZwAAAABJRU5ErkJggg==', 'base64')

async function capture(page, name, project) {
    if (process.env.ILB_UI_SCREENSHOTS && ['desktop', 'android-emulated', 'ios-webkit-emulated'].includes(project)) {
        await page.evaluate(() => document.fonts.ready.then(() => undefined))
        await page.screenshot({ path: `${process.env.ILB_UI_SCREENSHOTS}/${name}-${project}.png`, animations: 'disabled', fullPage: name === 'beranda' || name.startsWith('pengajuan-') })
    }
}

test('landing, menu, pencarian panduan dan layout responsif', async ({ page, isMobile }, testInfo) => {
    await page.goto('/')
    await expect(page.getByRole('heading', { name: 'Kamu bikin eventnya, kami bantu ramaikan.' })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Mau ke mana hari ini?' })).toHaveCount(0)
    await expect(page.getByRole('heading', { name: 'Lihat publikasi terbaru' })).toBeVisible()
    const heroArt = page.locator('[data-home-hero-art]')
    await expect(heroArt).toBeVisible()
    await expect(page.getByRole('link', { name: 'Lihat paket & harga' })).toHaveAttribute('href', '#paket')
    await expect(page.getByRole('link', { name: 'Follow di Instagram' })).toBeVisible()
    if (isMobile) {
        const heroSize = await page.locator('.landing-hero h1').evaluate(heading => parseFloat(getComputedStyle(heading).fontSize))
        expect(heroSize).toBeGreaterThanOrEqual(34)
        expect(heroSize).toBeLessThanOrEqual(48)
        const tabs = page.locator('.site-mobile-tabs')
        await expect(tabs).toBeVisible()
        await expect(tabs.getByRole('link', { name: 'Paket' })).toBeVisible()
        await expect(tabs.getByRole('link', { name: 'Status' })).toBeVisible()
        await expect(tabs.getByRole('link', { name: 'Keranjang' })).toBeVisible()
    }
    const homePlans = await page.locator('#paket .landing-plan').allInnerTexts()
    await capture(page, 'beranda', testInfo.project.name)
    const filters = page.getByRole('group', { name: 'Jenis paket' })
    await filters.getByRole('button', { name: 'Gratis' }).click()
    await expect(page.locator('.plan-paid:visible')).toHaveCount(0)
    await filters.getByRole('button', { name: 'Berbayar' }).click()
    await expect(page.locator('.plan-free:visible')).toHaveCount(0)
    await expect(page.locator('.plan-paid').first()).toBeVisible()
    await filters.getByRole('button', { name: 'Semua' }).click()
    await expect(page.locator('.landing-plan:visible')).toHaveCount(homePlans.length)
    const comparison = page.locator('#bandingkan')
    await expect(comparison.getByRole('table')).toBeVisible()
    await comparison.locator('summary').click()
    await expect(comparison.getByRole('table')).toBeHidden()
    await comparison.locator('summary').click()
    await expect(comparison.getByRole('columnheader', { name: 'Basic' })).toBeVisible()
    if (isMobile) {
        const menu = page.getByRole('button', { name: 'Menu navigasi' })
        const drawer = page.locator('#mobile-drawer')
        await menu.click()
        await expect(drawer).toBeVisible()
        await page.keyboard.press('Escape')
        await expect(drawer).toBeHidden()
        await expect(menu).toBeFocused()
        await menu.click()
        await expect(page.locator('#mobile-nav').getByRole('link', { name: 'Panduan' })).toBeVisible()
        await page.locator('#mobile-nav').getByRole('link', { name: 'Panduan' }).click()
    } else {
        await page.getByRole('navigation', { name: 'Navigasi utama' }).getByRole('link', { name: 'Panduan' }).click()
    }
    if (testInfo.project.name === 'desktop' && await page.evaluate(() => 'CSSViewTransitionRule' in window)) {
        const navigationEnabled = await page.evaluate(() => {
            const includesAutoNavigation = rules => Array.from(rules).some(rule =>
                (rule instanceof CSSViewTransitionRule && rule.navigation === 'auto')
                || (rule.cssRules && includesAutoNavigation(rule.cssRules)),
            )
            return Array.from(document.styleSheets).some(sheet =>
                (!sheet.href || new URL(sheet.href).origin === location.origin) && includesAutoNavigation(sheet.cssRules),
            )
        })
        expect(navigationEnabled).toBe(true)
        await expect(page.locator('.header .wordmark')).toHaveCSS('view-transition-name', 'ilb-brand')
        await page.emulateMedia({ reducedMotion: 'reduce' })
        await expect(page.locator('.header .wordmark')).toHaveCSS('view-transition-name', 'none')
        await page.emulateMedia({ reducedMotion: 'no-preference' })
    }
    if (process.env.ILB_HELP_SCREENSHOT && testInfo.project.name === 'desktop') {
        await page.screenshot({ path: process.env.ILB_HELP_SCREENSHOT })
    }
    if (isMobile) await expect(page.getByRole('searchbox')).toHaveCSS('font-size', '16px')
    await page.getByRole('searchbox').fill('voucher')
    await expect(page.getByRole('link', { name: /Cara menggunakan voucher/ })).toBeVisible()
    await expect(page.getByRole('link', { name: /Cara memilih paket/ })).toHaveCount(0)
    for (const path of ['/packages', '/packages/basic', '/packages/free/apply', '/packages/kolaborasi/apply', '/contact', '/track', '/akun', '/cart', '/checkout']) {
        const response = await page.goto(path)
        expect(response.status(), path).toBe(200)
        await expect(page.locator('main h1'), path).toBeVisible()
        if (isMobile && path === '/checkout') {
            await expect(page.locator('main h1')).toHaveCSS('font-size', '28px')
        }
        if (path === '/packages') {
            await expect(page.locator('#paket .landing-pricing')).toHaveCount(1)
            await expect(page.locator('#paket .landing-plan')).toHaveText(homePlans, { useInnerText: true })
            await expect(page.getByRole('region', { name: 'Perbandingan paket publikasi' })).toBeVisible()
            if (isMobile) {
                const benefits = page.getByRole('list', { name: 'Manfaat paket Basic', exact: true }).getByRole('listitem')
                const positions = await benefits.evaluateAll(items => items.map(item => item.getBoundingClientRect().top))
                expect(positions.length).toBeGreaterThan(1)
                expect(positions.slice(1).every((top, index) => top > positions[index])).toBe(true)
            }
            await capture(page, 'katalog', testInfo.project.name)
        }
        const widths = await page.evaluate(() => {
            const main = document.querySelector('.fi-main')

            return {
                document: document.documentElement.scrollWidth,
                main: main?.scrollWidth ?? 0,
                mainClient: main?.clientWidth ?? 0,
            }
        })
        expect(widths.document, path).toBeLessThanOrEqual(page.viewportSize().width)
        expect(widths.main, path).toBeLessThanOrEqual(widths.mainClient)
    }
    if (!isMobile) {
        for (const width of [320, 768, 1440]) {
            await page.setViewportSize({ width, height: 900 })
            await page.goto('/')
            expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width)
        }
    } else {
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width)
    }
})

test('cek status dan akses akun pelanggan lewat tautan sekali pakai', async ({ page }, testInfo) => {
    const project = testInfo.project.name
    const links = JSON.parse(await readFile(join(dirname(process.env.DB_DATABASE), 'access-links.json'), 'utf8'))[project]
    await page.goto('/track')
    await capture(page, 'cek-status', project)
    await page.getByLabel('ID transaksi').fill('ILB-TEST')
    await page.getByLabel('Email', { exact: true }).fill('uji@example.test')
    await page.getByRole('button', { name: 'Kirim tautan akses' }).click()
    await expect(page.locator('main .form-feedback')).toContainText('Jika ID transaksi dan email sesuai')
    await page.getByRole('link', { name: 'Lihat semua pesanan dengan email' }).click()
    await capture(page, 'masuk-pelanggan', project)
    await page.getByLabel('Email', { exact: true }).fill('uji@example.test')
    await page.getByRole('button', { name: 'Kirim tautan masuk' }).click()
    await expect(page.locator('main .notice')).toContainText('Jika ada pesanan')
    await page.goto(links.order)
    await page.getByRole('button', { name: 'Buka pesanan' }).click()
    await expect(page.locator('main h1')).toHaveText('Detail pesanan')
    await page.goto(links.customer)
    await capture(page, 'konfirmasi-akun', project)
    await page.getByRole('button', { name: 'Masuk', exact: true }).click()
    await expect(page.locator('.account-order')).toHaveCount(2)
    await expect(page.locator('.account-order .item-status').first()).toHaveText('Terjadwal')
    await expect(page.locator('.account-order [aria-current=step]').first()).toHaveText('Jadwal')
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width)
    await capture(page, 'akun-pelanggan', project)
    await page.getByRole('link', { name: /Buka pesanan ILB-/ }).first().click()
    await expect(page.locator('main h1')).toHaveText('Detail pesanan')
    await page.goto('/akun')
    await page.getByRole('button', { name: 'Keluar', exact: true }).click()
    await expect(page.locator('main .notice')).toContainText('sudah keluar')
    await expect(page.locator('.account-order')).toHaveCount(0)
})

test('keranjang AJAX, checkout, upload, autosave, slot dan PDF', async ({ page, isMobile }, testInfo) => {
    await page.goto('/')
    const basic = page.locator('#paket article').filter({ has: page.getByRole('link', { name: 'Basic', exact: true }) })
    await basic.getByRole('button', { name: 'Tambah ke keranjang' }).click()
    await expect(page.locator('#feedback')).toContainText('Paket ditambahkan')
    await page.locator(isMobile ? '.site-mobile-tabs' : 'body > header').getByRole('link', { name: /Keranjang/ }).click()
    await page.getByRole('button', { name: 'Kurangi Basic' }).click()
    await expect(page.locator('[data-quantity]:visible')).toHaveCount(0)
    await expect(page.locator('[data-cart-summary]')).toBeHidden()
    await expect(page.locator('[data-cart-voucher]')).toBeHidden()
    await expect(page.locator('[data-empty-cart-link]')).toBeVisible()
    await expect(page.locator('[data-next]')).toBeHidden()
    await capture(page, 'keranjang-kosong', testInfo.project.name)
    await page.getByRole('button', { name: 'Tambah Basic' }).click()
    await expect(page.locator('[data-total=publications]')).toHaveText('1')
    await page.getByRole('button', { name: 'Tambah Basic' }).click()
    await expect(page.locator('[data-total=publications]')).toHaveText('2')
    const steps = await page.locator('.checkout-steps').boundingBox()
    const summary = await page.locator('.checkout-summary').boundingBox()
    expect(summary.x).toBeCloseTo(steps.x, 0)
    expect(summary.width).toBeCloseTo(steps.width, 0)
    if (!isMobile) {
        const picker = await page.locator('[data-stage="1"]').boundingBox()
        expect(summary.y).toBeCloseTo(picker.y, 0)
        expect(summary.height).toBeCloseTo(picker.height, 0)
    }
    await capture(page, 'pilih-paket-checkout', testInfo.project.name)
    if (isMobile) {
        const jump = page.locator('[data-review]')
        await expect(jump).toContainText(await page.locator('[data-total=total]').innerText())
        await jump.click()
        await expect(page.locator('[data-next]')).toBeInViewport()
        await capture(page, 'ringkasan', testInfo.project.name)
    }
    await page.getByRole('button', { name: 'Lanjut isi data' }).click()
    await expect(page.getByRole('heading', { name: 'Data diri dan event' })).toBeVisible()
    await expect(page.locator('.checkout-steps [aria-current]')).toHaveText('Isi data diri')
    await expect(page.locator('input[name=name]')).toBeInViewport()
    await expect(page.locator('main h1')).toHaveText('Checkout')
    await expect(page.locator('[data-next]')).toBeHidden()
    await capture(page, 'checkout', testInfo.project.name)
    const firstEvent = page.getByRole('textbox', { name: 'Nama event', exact: true }).first()
    await firstEvent.fill('Draf event')
    await page.locator('[data-prev]').click()
    await expect(page.locator('[data-payment-actions]')).toBeHidden()
    await page.locator('[data-next]').click()
    await expect(firstEvent).toHaveValue('Draf event')
    await page.getByRole('textbox', { name: 'Nama atau organisasi' }).fill('Panitia Pengujian')
    await page.getByRole('textbox', { name: 'Email', exact: true }).fill(`browser-${crypto.randomUUID()}@example.test`)
    await page.getByRole('textbox', { name: 'WhatsApp' }).fill('081234567890')
    await page.getByRole('textbox', { name: 'Nama event', exact: true }).nth(0).fill('Event pengujian pertama')
    await page.getByRole('textbox', { name: 'Nama event', exact: true }).nth(1).fill('Event pengujian kedua')
    await page.getByRole('textbox', { name: /Kode voucher/ }).fill('BROWSER100')
    await page.getByRole('button', { name: 'Terapkan voucher' }).click()
    await expect(page.locator('[data-quote-feedback]')).toHaveText('Voucher diterapkan.')
    await expect(page.locator('[data-total=total]')).toHaveText(/Rp\s?0/)
    await page.locator('[name=terms]').check()
    await page.getByRole('button', { name: 'Lanjut ke pembayaran' }).click()
    await expect(page.getByRole('heading', { name: 'Detail pesanan' })).toBeVisible()
    await expect(page.locator('[data-portal-history]')).toBeVisible()
    await expect(page.locator('.portal-items .order-item')).toHaveCount(2)
    const item = page.locator('.portal-items .order-item').first()
    await expect(item.locator('.item-status')).toHaveText('Lengkapi materi')
    await expect(item.locator('.publication-track [aria-current=step]')).toHaveText('Materi')
    await expect(item.locator('.item-next-step')).toBeVisible()
    const history = page.locator('[data-portal-history]')
    await history.locator('summary').click()
    await expect(history.locator('time').first()).toBeVisible()
    await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }))
    await capture(page, 'portal', testInfo.project.name)
    await item.getByRole('textbox', { name: /Caption/ }).fill('Caption browser')
    await expect(item.locator('[data-draft-form] .form-feedback')).toContainText('Draf tersimpan')
    await item.locator('input[type=file]').setInputFiles({ name: 'poster.png', mimeType: 'image/png', buffer: png })
    await expect(item.locator('.poster-add')).toBeHidden()
    await expect(item.getByRole('link', { name: 'Unduh asli', exact: true })).toBeVisible()
    await expect(item.locator('[data-poster-count]')).toHaveText('1')
    await item.locator('[data-files] a[data-preview]').click()
    const preview = page.getByRole('dialog', { name: 'Pratinjau gambar' })
    await expect(preview).toBeVisible()
    await expect(preview.locator('img')).toHaveJSProperty('complete', true)
    await capture(page, 'pratinjau-poster', testInfo.project.name)
    await preview.getByRole('button', { name: 'Tutup gambar' }).click()
    await expect(preview).toBeHidden()
    page.once('dialog', dialog => dialog.accept())
    await item.getByRole('button', { name: 'Hapus poster' }).click()
    await expect(item.locator('.poster-add')).toBeVisible()
    await expect(item.locator('[data-poster-count]')).toHaveText('0')
    await item.locator('input[type=file]').setInputFiles({ name: 'poster.png', mimeType: 'image/png', buffer: png })
    await expect(item.locator('[data-files] img')).toBeVisible()
    await expect(item.locator('[name=caption]')).toHaveValue('Caption browser')
    await item.getByText('Atur materi dan tag untuk posting ini').click()
    const slotMaterials = item.locator('[data-slot-materials]')
    await slotMaterials.getByRole('textbox', { name: /Caption khusus/ }).fill('Caption terjadwal')
    await slotMaterials.getByRole('textbox', { name: /Username Instagram/ }).fill('@event.browser')
    await slotMaterials.locator('[name=poster_mode]').selectOption('select')
    await slotMaterials.getByRole('checkbox', { name: 'Poster 1' }).check()
    await slotMaterials.getByRole('button', { name: 'Simpan materi posting' }).click()
    await expect(slotMaterials.locator('.form-feedback')).toHaveText('Materi posting tersimpan.')
    const original = await item.locator('[data-file]').getAttribute('data-file')
    const chooser = page.waitForEvent('filechooser')
    await item.getByRole('button', { name: 'Ganti poster' }).click()
    await (await chooser).setFiles({ name: 'replacement.png', mimeType: 'image/png', buffer: png })
    await expect(item.locator('[data-file]')).not.toHaveAttribute('data-file', original)
    await expect(slotMaterials.getByRole('checkbox', { name: 'Poster 1' })).toBeChecked()
    const future = new Date(Date.now() + 4 * 86400000).toISOString().slice(0, 10)
    await item.locator('[name=date]').click()
    const picker = page.locator('.ilb-picker[open]')
    await expect(picker.locator('.flatpickr-weekday').first()).toHaveText('Sen')
    await capture(page, 'pilih-tanggal', testInfo.project.name)
    const label = new Intl.DateTimeFormat('id-ID', { month: 'long', timeZone: 'UTC' }).format(new Date(future))
    const day = new Date(future).getUTCDate()
    const dateCell = picker.locator(`[aria-label="${label} ${day}, ${future.slice(0, 4)}"]`)
    if (!await dateCell.count()) await picker.locator('.flatpickr-next-month').click()
    await dateCell.click()
    await picker.getByRole('button', { name: 'Pilih', exact: true }).click()
    await expect(item.locator('[name=date]')).toHaveValue(future)
    await item.locator('[name=time]').click()
    await picker.locator('#picker-hour').press('ArrowDown')
    await picker.locator('#picker-minute').getByRole('option', { name: '30' }).click()
    await expect(picker.locator('#picker-hour [aria-selected=true]')).toHaveText('09')
    await capture(page, 'pilih-jam', testInfo.project.name)
    await picker.getByRole('button', { name: 'Pilih', exact: true }).click()
    await expect(item.locator('[name=time]')).toHaveValue('09:30')
    await expect(item.locator('[data-slot-check] .form-feedback')).toContainText('tersedia')
    await item.getByRole('button', { name: 'Simpan permintaan jadwal' }).click()
    await expect(item.locator('[data-slot-check] .form-feedback')).toContainText('tersimpan')
    await expect(page.getByRole('link', { name: 'Unduh invoice PDF' })).toHaveCount(0)
    expect((await page.request.get(page.url() + '/invoice')).status()).toBe(404)
    const sibling = page.locator('.portal-items .order-item').nth(1)
    await sibling.locator(':scope > summary').click()
    const siblingDraft = sibling.locator('[data-draft-form]').getByRole('textbox', { name: /Caption/ })
    await page.evaluate(() => { window.ilbPageMarker = 'original' })
    await siblingDraft.fill('Draf untuk unit kedua')
    await item.getByRole('button', { name: 'Kirim materi' }).click()
    await expect(item).toContainText('Materi sedang diperiksa')
    await expect(item).toContainText('@event.browser')
    await expect(siblingDraft).toHaveValue('Draf untuk unit kedua')
    expect(await page.evaluate(() => window.ilbPageMarker)).toBe('original')
})

async function expectRoundedModal(page, title, squareEdge = false) {
    const heading = page.getByRole('dialog').getByRole('heading', { name: title, exact: true })
    await expect(heading).toBeVisible()
    const window = page.locator('.fi-modal-window').filter({ has: page.getByRole('heading', { name: title, exact: true }) })
    const radii = await window.evaluate(element => {
        const styles = getComputedStyle(element)
        const header = getComputedStyle(element.querySelector(':scope > .fi-modal-header'))
        const footer = element.querySelector(':scope > .fi-modal-footer')
        return {
            start: styles.borderStartStartRadius,
            end: styles.borderStartEndRadius,
            headerMatches: header.borderStartStartRadius === styles.borderStartStartRadius
                && header.borderStartEndRadius === styles.borderStartEndRadius,
            footerMatches: !footer || (getComputedStyle(footer).borderEndStartRadius === styles.borderEndStartRadius
                && getComputedStyle(footer).borderEndEndRadius === styles.borderEndEndRadius),
        }
    })
    expect(parseFloat(radii.start)).toBeGreaterThan(0)
    if (squareEdge) expect(radii.end).toBe('0px')
    else expect(parseFloat(radii.end)).toBeGreaterThan(0)
    expect(radii.headerMatches).toBe(true)
    expect(radii.footerMatches).toBe(true)
    return heading
}

test('admin Filament, navigasi dan pengaturan', async ({ page }, testInfo) => {
    await page.goto('/')
    const dashboard = page.locator('.nav-actions').getByRole('link', { name: 'Dashboard' })
    await expect(dashboard).toHaveCount(0)
    await page.getByRole('link', { name: 'Login admin' }).click()
    await page.locator('input[type=email]').fill(process.env.ILB_BROWSER_ADMIN_EMAIL)
    await page.locator('input[type=password]').fill(process.env.ILB_BROWSER_ADMIN_PASSWORD)
    await page.locator('button[type=submit]').click()
    await page.waitForURL(url => url.pathname === '/admin')
    const publicHome = page.locator('.fi-topbar').getByRole('link', { name: 'Beranda publik' })
    await publicHome.click()
    await page.waitForURL(url => url.pathname === '/')
    await expect(dashboard).toBeVisible()
    await expect(page.locator('.footer-admin-login')).toHaveCount(0)
    await dashboard.click()
    await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible()
    await expect(page.getByRole('link', { name: 'Pekan Karya Mahasiswa' })).toBeVisible()
    await expect(page.locator('img.fi-user-avatar').first()).toHaveJSProperty('complete', true)
    expect(await page.locator('img.fi-user-avatar').first().evaluate(img => img.naturalWidth)).toBeGreaterThan(0)
    if (testInfo.project.name === 'desktop') {
        const sidebar = page.locator('#fi-main-sidebar')
        const topbar = page.locator('.fi-topbar')
        await expect(sidebar.getByRole('link', { name: 'ILB Media Admin' })).toBeVisible()
        await expect(topbar.getByRole('link', { name: 'ILB Media Admin' })).toBeHidden()
        expect((await sidebar.boundingBox()).y).toBe(0)
        expect((await topbar.boundingBox()).x).toBe((await sidebar.boundingBox()).width)
        await page.locator('.fi-topbar-close-collapse-sidebar-btn').click()
        await expect(sidebar).not.toHaveClass(/fi-sidebar-open/)
        expect((await topbar.boundingBox()).x).toBe((await sidebar.boundingBox()).width)
        await page.locator('.fi-topbar-open-collapse-sidebar-btn').click()
        await expect(sidebar).toHaveClass(/fi-sidebar-open/)
    }
    await capture(page, 'admin', testInfo.project.name)
    const paths = ['packages', 'orders', 'posting-center', 'insight-center', 'transaksi', 'pengaturan', 'laporan', 'kalender', 'sesi-saya', 'riwayat-notifikasi', 'pelanggan', 'invoices', 'preview-harga', 'promotions', 'vouchers', 'content', 'roles', 'administrators', 'activity', 'notifikasi', 'panduan-admin']
    for (const path of paths) {
        const response = await page.goto(`/admin/${path}`)
        await expect(publicHome).toBeVisible()
        await page.waitForLoadState('networkidle')
        expect(response.status(), path).toBe(200)
        await expect(page.locator('h1')).toBeVisible()
        expect(await page.evaluate(() => document.documentElement.scrollWidth), path).toBeLessThanOrEqual(page.viewportSize().width)
        const tableWidths = await page.locator('.fi-ta-content-ctn').evaluateAll(tables =>
            tables.map(table => table.scrollWidth - table.clientWidth),
        )
        expect(Math.max(0, ...tableWidths), path).toBeLessThanOrEqual(1)
        const clipped = await page.locator('.fi-ta-table :is(.fi-ta-cell-label, .fi-ta-text-item, .fi-badge-label)').evaluateAll(elements =>
            elements.filter(element => element.clientWidth > 0
                && (element.scrollWidth > element.clientWidth + 1 || element.scrollHeight > element.clientHeight + 1))
                .map(element => element.textContent.trim()),
        )
        expect(clipped, `Teks tabel ${path}`).toEqual([])
        if (path === 'kalender' || path === 'pengaturan') {
            if (path === 'pengaturan') await page.getByText('Jadwal', { exact: true }).last().click()
            if (path === 'kalender') await page.locator('select.admin-field:has(option[value=week])').selectOption('week')
            const control = page.locator(path === 'kalender' ? 'input[type=date]:visible' : 'input[type=time]:visible').first()
            await control.click()
            await expect(page.locator(path === 'kalender' ? '.ilb-picker .flatpickr-calendar' : '#picker-hour')).toBeVisible()
            await capture(page, 'picker-' + path, testInfo.project.name)
            if (path === 'pengaturan') {
                await page.locator('#picker-hour').press('ArrowUp')
                await page.locator('.ilb-picker .picker-apply').click()
                await expect(control).toHaveValue('07:00')
                await page.locator('[data-holiday]').click()
                await page.locator('.ilb-picker .flatpickr-day.today').click()
                await page.locator('.ilb-picker .picker-apply').click()
                await expect(page.locator('[data-holiday]')).toHaveValue('')
            } else {
                await page.locator('.ilb-picker header button').click()
            }
        }
        if (['packages', 'roles', 'pelanggan'].includes(path)) {
            const initialViewport = page.viewportSize()
            const labels = {
                packages: /Paket publikasi kampus KompetisiPendidikan/,
                roles: /operational-test-permission/,
                pelanggan: /panitia-kampuskampus/,
            }
            const value = page.locator('.fi-ta-table .fi-ta-cell-content').getByText(labels[path]).first()
            for (const width of [320, 768, initialViewport.width]) {
                await page.setViewportSize({ width, height: initialViewport.height })
                await expect(value, `${path} di ${width}px`).toBeVisible()
                const bounds = await value.evaluate(element => {
                    const range = document.createRange()
                    range.selectNodeContents(element)
                    const cell = element.closest('.fi-ta-cell')
                    const viewport = cell.closest('.fi-ta-content-ctn').getBoundingClientRect()
                    const bounds = cell.getBoundingClientRect()
                    const lines = [...range.getClientRects()]
                    return {
                        inside: lines.every(line => line.left >= Math.max(bounds.left, viewport.left) - 1
                            && line.right <= Math.min(bounds.right, viewport.right) + 1
                            && line.bottom <= bounds.bottom + 1),
                        ellipsis: getComputedStyle(element).textOverflow === 'ellipsis',
                        rows: new Set(lines.map(line => line.top)).size,
                        fullWidth: getComputedStyle(cell).gridColumn === '1 / -1',
                    }
                })
                expect(bounds.inside, `${path} di ${width}px`).toBe(true)
                expect(bounds.ellipsis).toBe(false)
                if (width === 320) expect(bounds.rows).toBeGreaterThan(1)
                if (path === 'packages' && width === 320) {
                    const search = await page.getByRole('searchbox').boundingBox()
                    const filter = await page.getByRole('button', { name: 'Filter', exact: true }).boundingBox()
                    expect(filter.x).toBeGreaterThan(search.x)
                    expect(Math.abs(filter.y + filter.height / 2 - search.y - search.height / 2)).toBeLessThan(2)
                    const cards = page.locator('.fi-ta-table tbody > .fi-ta-row')
                    await expect(cards.first()).toHaveCSS('display', 'grid')
                    const first = await cards.nth(0).boundingBox()
                    const second = await cards.nth(1).boundingBox()
                    expect(second.y - (first.y + first.height)).toBeGreaterThan(4)
                    const searchField = page.getByRole('searchbox')
                    await searchField.fill('Basic')
                    await expect(cards).toHaveCount(1)
                    await expect(cards.first().getByText('Basic', { exact: true })).toBeVisible()
                    const card = cards.first()
                    const editAction = card.getByRole('button', { name: 'Ubah', exact: true })
                    await editAction.scrollIntoViewIfNeeded()
                    await expect(editAction).toBeInViewport({ ratio: 1 })
                    const button = await editAction.boundingBox()
                    const cardBounds = await card.boundingBox()
                    expect(button.height).toBeGreaterThanOrEqual(44)
                    expect(button.width).toBeGreaterThan(cardBounds.width - 32)
                    expect(button.y + button.height).toBeLessThanOrEqual(cardBounds.y + cardBounds.height - 8)
                    await capture(page, 'manajemen-paket-ponsel', testInfo.project.name)
                    await editAction.click()
                    const edit = await expectRoundedModal(page, 'Ubah paket')
                    await capture(page, 'ubah-paket-ponsel', testInfo.project.name)
                    await page.keyboard.press('Escape')
                    await expect(edit).toBeHidden()
                    await searchField.clear()
                    await expect(value).toBeVisible()
                }
                if (path === 'packages' && width === 768) {
                    expect(bounds.fullWidth).toBe(true)
                    await capture(page, 'manajemen-paket', testInfo.project.name)
                }
            }
            await page.setViewportSize(initialViewport)
        }
        if (path === 'packages') {
            await page.getByRole('button', { name: 'Buat paket', exact: true }).click()
            await expectRoundedModal(page, 'Buat Paket')
            await page.keyboard.press('Escape')
        }
        if (path === 'orders') {
            const initialViewport = page.viewportSize()
            const narrowWidth = testInfo.project.name === 'desktop' ? 768 : 320
            await page.setViewportSize({ width: narrowWidth, height: initialViewport.height })
            const table = page.locator('.fi-ta-table')
            await expect(table).toHaveCSS('display', 'block')
            const longValue = table.getByText(/Kelas Persiapan Beasiswa KelasPersiapanBeasiswa/)
            await expect(longValue).toBeVisible()
            expect(await longValue.evaluate(element => {
                const range = document.createRange()
                range.selectNodeContents(element)
                return range.getClientRects().length
            })).toBeGreaterThan(1)
            expect(await page.locator('.fi-ta-content-ctn').evaluate(element => element.scrollWidth - element.clientWidth)).toBeLessThanOrEqual(1)
            await capture(page, 'pesanan-admin', testInfo.project.name)
            await page.setViewportSize(initialViewport)
            await page.getByRole('button', { name: 'Filter', exact: true }).click()
            const heading = await expectRoundedModal(page, 'Filter', true)
            await capture(page, 'filter-admin', testInfo.project.name)
            await page.keyboard.press('Escape')
            await expect(heading).toBeHidden()
        }
    }
})

async function advanceOrder(page, voucher) {
    await page.goto('/')
    await page.evaluate(() => { window.checkoutMarker = true })
    await page.locator('#paket article').filter({ has: page.getByRole('link', { name: 'Advance', exact: true }) }).locator('[data-add-package]').click()
    await expect(page.locator('#feedback')).toContainText('Paket ditambahkan')
    await page.locator('.cart-link:visible, .site-tab-cart:visible').first().click()
    await page.getByRole('button', { name: 'Lanjut isi data' }).click()
    await page.getByRole('textbox', { name: 'Nama atau organisasi' }).fill('Panitia Universitas')
    await page.getByRole('textbox', { name: 'Email', exact: true }).fill(`panitia-${crypto.randomUUID()}@example.test`)
    await page.getByRole('textbox', { name: 'WhatsApp' }).fill('081234567890')
    await page.getByRole('textbox', { name: 'Nama event', exact: true }).fill('Kompetisi Desain Nasional')
    if (voucher) {
        await page.getByRole('textbox', { name: /Kode voucher/ }).fill('BROWSER100')
        await page.getByRole('button', { name: 'Terapkan voucher' }).click()
        await expect(page.locator('[data-quote-feedback]')).toHaveText('Voucher diterapkan.')
    }
    await page.locator('[name=terms]').check()
    await page.getByRole('button', { name: 'Lanjut ke pembayaran' }).click()
    await expect(page.locator('[data-order-portal]')).toBeVisible()
    expect(await page.evaluate(() => window.checkoutMarker)).toBe(true)
}

test('Advance dengan dua konten dan jadwal independen', async ({ page }, testInfo) => {
    await advanceOrder(page, true)
    await page.getByText('Konten berbeda per jadwal').click()
    await expect(page.locator('[data-publication] .poster-gallery')).toHaveCount(2)
    for (const n of [1, 2]) {
        const slot = page.locator(`[data-publication="${n}"]`)
        await slot.locator('[data-upload] input[type=file]').setInputFiles(Array.from({ length: 5 }, (_, i) => ({
            name: 'poster-'+n+'-'+i+'.png', mimeType: 'image/png', buffer: png,
        })))
        await expect(slot.locator('[data-poster-count]')).toHaveText('5')
        await expect(slot.locator('[data-upload]')).toBeHidden()
        await slot.locator('[name=caption_override]').fill('Caption '+n)
        await slot.getByRole('button', { name: 'Simpan konten '+n }).click()
        await expect(slot.locator('[data-slot-materials] .form-feedback')).toContainText('tersimpan')
        await slot.locator('[name=date]').fill(new Date(Date.now() + (5+n)*86400000).toISOString().slice(0,10))
        await slot.locator('[name=time]').fill(n === 1 ? '10:00' : '11:00')
        await expect(slot.locator('[data-slot-check] .form-feedback')).toContainText('tersedia')
        await slot.getByText('Simpan permintaan jadwal').click()
        await expect(slot.locator('[data-slot-check] .form-feedback')).toContainText('tersimpan')
    }
    await page.reload()
    await expect(page.locator('[data-publication] [data-file]')).toHaveCount(10)
    await expect(page.locator('[data-publication="1"] [name=time]')).toHaveValue('10:00')
    await expect(page.locator('[data-publication="2"] [name=time]')).toHaveValue('11:00')
    await expect(page.locator('[data-publication="2"] [name=caption_override]')).toHaveValue('Caption 2')
    await expect(page.locator('[data-publication="1"] [name=caption_override]')).toHaveValue('Caption 1')
    await page.locator('[data-content-modes]').scrollIntoViewIfNeeded()
    if (process.env.ILB_UI_SCREENSHOTS) await page.locator('[data-material]').screenshot({
        style: '.site-mobile-tabs, body > header, #feedback { visibility: hidden !important; }',
        path: process.env.ILB_UI_SCREENSHOTS+'/dua-konten-'+testInfo.project.name+'.png',
    })
    await capture(page, 'materi-advance', testInfo.project.name)
    await page.getByText('Satu konten, banyak jadwal').click()
    await expect(page.locator('.poster-gallery')).toHaveCount(1)
    await expect(page.locator('[data-file]')).toHaveCount(5)
    await expect(page.locator('[name=caption]')).toHaveValue('Caption 1')
    await expect(page.locator('[data-publication="2"] [name=time]')).toHaveValue('11:00')
    await page.locator('[name=caption]').fill('Caption bersama')
    await page.getByText('Kirim materi', { exact: true }).click()
    await expect(page.locator('[data-submit-material]')).toHaveCount(0)
})

test('Advance kartu pembayaran dan submit AJAX', async ({ page }, testInfo) => {
    await advanceOrder(page, false)
    const panel = page.locator('.payment-method')
    await expect(page.locator('.checkout-steps [aria-current]')).toHaveText('Pembayaran')
    await expect(panel.locator('.payment-items')).toContainText('Advance')
    await capture(page, 'pembayaran', testInfo.project.name)
    await expect(panel.locator('[name=channel]:checked')).toHaveValue('QRIS')
    await expect(panel.getByText('BRI Virtual Account')).toHaveCount(0)
    await expect(panel.locator('.method-icon img')).toHaveCount(8)
    await expect.poll(() => panel.locator('.method-icon img').evaluateAll(images => images.every(image => image.naturalWidth > 0))).toBeTruthy()
    await expect(panel.locator('[data-pay-total]')).toContainText('100.000')
    await expect(panel.locator('.method-category[open] summary')).toContainText('QRIS')
    await expect(panel.getByText('BCA Virtual Account')).toBeHidden()
    await panel.locator('summary').filter({hasText: 'E-wallet'}).click()
    await expect(panel.locator('[value=GOPAY]').locator('..')).toBeVisible()
    await panel.locator('summary').filter({hasText: 'Transfer bank'}).click()
    await expect(panel.locator('.method-category[open]')).toHaveCount(1)
    await panel.getByText('BCA Virtual Account').click()
    await expect(panel.locator('[name=channel]:checked')).toHaveValue('BCA_VA')
    await expect(panel.locator('[data-pay-total]')).toContainText('102.500')
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width)
    await panel.scrollIntoViewIfNeeded()
    if (process.env.ILB_UI_SCREENSHOTS) await panel.screenshot({ style: '.site-mobile-tabs, body > header, #feedback { visibility: hidden !important; }', path: process.env.ILB_UI_SCREENSHOTS+'/metode-'+testInfo.project.name+'.png' })
    await page.route('**/orders/*/pay', async route => {
        await route.fulfill({ json: { html: '<div class="order-pay"><div class="payment-code"><strong class="payment-number">1234567890</strong><button data-copy-number>Salin nomor</button></div></div>' } })
    })
    await panel.getByText('Lanjutkan pembayaran').click()
    await page.evaluate(() => Object.defineProperty(navigator, 'clipboard', {
        value: { writeText: async value => { window.copiedPaymentNumber = value } },
    }))
    await page.getByRole('button', { name: 'Salin nomor' }).click()
    expect(await page.evaluate(() => window.copiedPaymentNumber)).toBe('1234567890')
    expect(await page.evaluate(() => window.checkoutMarker)).toBe(true)
})

test('Carousel dan undangan dalam satu pesanan', async ({ page }) => {
    await advanceOrder(page, true)
    const methods = page.locator('[data-posting-method]')
    await methods.last().locator('[value=invite]').check()
    const sender = page.locator('[name=sender_handle]')
    await expect(sender).toBeVisible()
    await sender.fill('@event.pengirim')
    await page.locator('[data-upload] input[type=file]').setInputFiles(['a','b'].map(name => ({
        name: name+'.png', mimeType: 'image/png', buffer: png,
    })))
    await expect(page.locator('[data-poster-count]')).toHaveText('2')
    await page.locator('[name=caption]').fill('Pembuka')
    const slides = page.locator('[data-slide] textarea')
    await page.locator('[name=caption_mode][value=multiple]').check()
    await expect(slides.first()).toHaveValue('Pembuka')
    await slides.last().fill('Penutup')
    await page.locator('[data-move="1"]').first().click()
    await expect(slides.first()).toHaveValue('Penutup')
    await page.locator('[data-slides] button').click()
    await expect(page.locator('[data-slides] .form-feedback')).toContainText('tersimpan')
    await page.reload()
    await expect(slides.first()).toHaveValue('Penutup')
    await expect(sender).toHaveValue('event.pengirim')
    await page.locator('[name=caption_mode][value=single]').check()
    await expect(page.locator('[name=caption]')).toHaveValue('Penutup')
    await page.locator('[name=caption_mode][value=multiple]').check()
    await expect(slides.last()).toHaveValue('Pembuka')
    page.once('dialog', dialog => dialog.accept())
    await page.locator('[data-remove]').first().click()
    await expect(page.locator('[name=caption]')).toHaveValue('Pembuka')
    await expect(page.locator('[data-slides]')).toBeHidden()
    await methods.first().locator('[value=invite]').check()
    await expect(page.locator('[name=sender_handle]')).toHaveCount(2)
    await expect(page.locator('[data-upload]')).toHaveCount(0)
    await sender.first().fill('event.pertama')
    for (const n of [1, 2]) {
        const slot = page.locator('[data-publication="'+n+'"]')
        await slot.locator('[name=date]').fill(new Date(Date.now() + (7+n)*86400000).toISOString().slice(0,10))
        await slot.locator('[name=time]').fill('11:00')
        await expect(slot.locator('[data-slot-check] .form-feedback')).toContainText('tersedia')
    }
    await page.locator('[name=agree_invite]').check()
    await page.getByRole('button', { name: 'Ajukan jadwal undangan' }).click()
    await expect(page.locator('[data-submit-material]')).toHaveCount(0)
    await page.getByText('Ubah metode publikasi').first().click()
    await page.getByRole('button', { name: 'Ganti ke posting ILB' }).first().click()
    await expect(page.locator('[name=caption]')).toHaveValue('Pembuka')
    await expect(sender).toHaveValue('event.pengirim')
})

test('Admin melihat undangan dan caption sesuai urutan poster pelanggan', async ({ page }) => {
    await advanceOrder(page, true)
    await page.locator('[data-posting-method]').first().locator('[value=invite]').check()
    await page.locator('[name=sender_handle]').fill('panitia.audit')
    const invite = page.locator('[data-publication="1"]')
    await invite.locator('[name=date]').fill(new Date(Date.now() + 8*86400000).toISOString().slice(0,10))
    await invite.locator('[name=time]').fill('12:00')
    await page.locator('[data-upload] input[type=file]').setInputFiles(['a','b'].map(name => ({
        name: name+'.png', mimeType: 'image/png', buffer: png,
    })))
    await page.locator('[name=caption_mode][value=multiple]').check()
    const slides = page.locator('[data-slide] textarea')
    await slides.first().fill('Pembukaan')
    await slides.last().fill('Penutupan')
    await page.locator('[data-move="1"]').first().click()
    await expect(slides.first()).toHaveValue('Penutupan')
    await page.locator('[name=participant_handle]').fill('@tag.satu, @tag.dua')
    await page.locator('[name=collaborators]').fill('@partner.audit')
    await page.locator('[name=agree_invite]').check()
    await page.locator('[data-submit-material] button').click()
    await expect(page.locator('[data-submit-material]')).toHaveCount(0)
    await page.goto('/admin/login')
    await page.locator('input[type=email]').fill(process.env.ILB_BROWSER_ADMIN_EMAIL)
    await page.locator('input[type=password]').fill(process.env.ILB_BROWSER_ADMIN_PASSWORD)
    await page.locator('button[type=submit]').click()
    await page.waitForURL(url => url.pathname === '/admin')
    await page.goto('/admin/orders')
    await page.locator('.fi-ta-row').filter({ hasText: 'Kompetisi Desain Nasional' }).first().getByRole('button', { name: 'Detail', exact: true }).click()
    const modal = page.locator('.fi-modal-window:visible').last()
    await expect(modal.getByLabel('Pengirim')).toHaveValue('@panitia.audit')
    await expect(modal.getByLabel('Tag Instagram').last()).toHaveValue('@tag.dua')
    await expect(modal.getByLabel('Undang kolaborator')).toHaveValue('@partner.audit')
    await expect(modal.getByLabel('Caption poster 1')).toHaveValue('Penutupan')
    await modal.getByRole('button', { name: /Berikutnya/ }).click()
    await expect(modal.getByLabel('Caption poster 2')).toBeVisible()
    await expect(modal.getByLabel('Caption poster 2')).toHaveValue('Pembukaan')
})

for (const slug of ['free', 'kolaborasi']) {
    test(`pengajuan media partner ${slug}`, async ({ page }, testInfo) => {
        const free = slug === 'free'
        await page.goto('/packages')
        await page.getByRole('link', { name: free ? 'Ajukan Free' : 'Ajukan Kolaborasi', exact: true }).click()
        await expect(page.locator('main h1')).toHaveText(free ? 'Ajukan Media Partner Free' : 'Ajukan Kolaborasi Evenverse')
        await expect(page.locator('.application-summary')).toContainText(free ? '1 gambar' : '3 gambar')
        await expect(page.locator('.checkout-steps [aria-current]')).toHaveText('Isi formulir')
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width)
        await capture(page, `pengajuan-${slug}`, testInfo.project.name)
        const form = page.locator('[data-application]')
        await form.getByLabel('Nama atau organisasi').fill('Panitia Kampus')
        await form.getByLabel('Email', { exact: true }).fill(`pengajuan-${crypto.randomUUID()}@example.test`)
        await form.getByLabel('WhatsApp').fill('081234567890')
        await form.getByLabel('Nama event').fill('Festival Mahasiswa')
        await form.locator('[name=terms]').check()
        const url = form.getByLabel(free ? 'Tautan profil Instagram' : 'Tautan event Evenverse')
        if (free) {
            const username = form.getByLabel('Nama pengguna Instagram')
            await username.fill('@festival.kampus')
            await expect(url).toHaveValue('https://instagram.com/festival.kampus/')
            await url.fill('https://instagram.com/akun.lain/')
            await username.fill('festival.mahasiswa')
            await expect(url).toHaveValue('https://instagram.com/akun.lain/')
            await form.locator('[name=follow_confirmed]').check()
        } else {
            await url.fill('https://evenverse.id/')
        }
        const submit = form.getByRole('button', { name: 'Kirim pengajuan' })
        await submit.click()
        await expect(form.locator('.form-feedback.error')).toContainText(free ? 'profil Instagram' : 'evenverse.id')
        await url.fill(free ? 'https://instagram.com/festival.mahasiswa/' : 'https://evenverse.id/festival-mahasiswa')
        await submit.click()
        await expect(page.locator('main h1')).toHaveText('Detail pesanan')
        await expect(page.locator('.order-heading .item-status')).toHaveText('Menunggu verifikasi')
        await expect(page.locator('.order-pay')).toHaveCount(0)
    })
}
