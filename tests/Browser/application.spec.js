import { expect, test } from '@playwright/test'

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAACQkWg2AAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAGUlEQVQokWOUs4pnIAUwkaR6VMOohiGlAQBi7wDXa+wMZwAAAABJRU5ErkJggg==', 'base64')

async function capture(page, name, project) {
    if (process.env.ILB_UI_SCREENSHOTS && ['desktop', 'ios-webkit-emulated'].includes(project)) {
        await page.evaluate(() => document.fonts.ready.then(() => undefined))
        await page.screenshot({ path: `${process.env.ILB_UI_SCREENSHOTS}/${name}-${project}.png`, animations: 'disabled', fullPage: name === 'beranda' })
    }
}

test('landing, menu, pencarian panduan dan layout responsif', async ({ page, isMobile }, testInfo) => {
    await page.goto('/')
    await expect(page.getByRole('heading', { name: 'Publikasikan eventmu di Instagram.' })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Mau ke mana hari ini?' })).toHaveCount(0)
    await expect(page.getByRole('heading', { name: 'Lihat publikasi terbaru' })).toBeVisible()
    const heroArt = page.locator('[data-home-hero-art]')
    await expect(heroArt).toBeVisible()
    await expect(page.getByRole('link', { name: 'Lihat paket & harga' })).toHaveAttribute('href', '#paket')
    await expect(page.getByRole('link', { name: 'Follow di Instagram' })).toBeVisible()
    if (isMobile) {
        const heroSize = await page.locator('.landing-hero h1').evaluate(heading => parseFloat(getComputedStyle(heading).fontSize))
        expect(heroSize).toBeGreaterThanOrEqual(26)
        expect(heroSize).toBeLessThanOrEqual(34)
        const tabs = page.locator('.site-mobile-tabs')
        await expect(tabs).toBeVisible()
        await expect(tabs.getByRole('link', { name: 'Paket' })).toBeVisible()
        await expect(tabs.getByRole('link', { name: 'Status' })).toBeVisible()
        await expect(tabs.getByRole('link', { name: 'Keranjang' })).toBeVisible()
    }
    await capture(page, 'beranda', testInfo.project.name)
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
            await expect(page.locator('main h1')).toHaveCSS('font-size', '19px')
        }
        if (path === '/packages') {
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
    await page.getByRole('button', { name: 'Tambah Basic' }).click()
    await expect(page.locator('[data-total=publications]')).toHaveText('1')
    await page.getByRole('button', { name: 'Tambah Basic' }).click()
    await expect(page.locator('[data-total=publications]')).toHaveText('2')
    await capture(page, 'pilih-paket-checkout', testInfo.project.name)
    await page.getByRole('button', { name: 'Lanjut isi data' }).click()
    await expect(page.getByRole('heading', { name: 'Data diri dan event' })).toBeVisible()
    await capture(page, 'checkout', testInfo.project.name)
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
    await capture(page, 'portal', testInfo.project.name)
    await item.getByRole('textbox', { name: /Caption/ }).fill('Caption browser')
    await expect(item.locator('[data-draft-form] .form-feedback')).toContainText('Draf tersimpan')
    await item.locator('input[type=file]').setInputFiles({ name: 'poster.png', mimeType: 'image/png', buffer: png })
    await item.getByRole('button', { name: 'Unggah poster' }).click()
    await expect(item.getByRole('link', { name: 'Unduh asli', exact: true })).toBeVisible()
    await expect(item.locator('progress')).toHaveJSProperty('value', 1)
    await item.locator('[data-files] a[data-preview]').click()
    const preview = page.getByRole('dialog', { name: 'Pratinjau gambar' })
    await expect(preview).toBeVisible()
    await expect(preview.locator('img')).toHaveJSProperty('complete', true)
    await capture(page, 'pratinjau-poster', testInfo.project.name)
    await preview.getByRole('button', { name: 'Tutup gambar' }).click()
    await expect(preview).toBeHidden()
    await item.getByText('Atur materi dan tag untuk posting ini').click()
    const slotMaterials = item.locator('[data-slot-materials]')
    await slotMaterials.getByRole('textbox', { name: /Caption khusus/ }).fill('Caption terjadwal')
    await slotMaterials.getByRole('textbox', { name: /Username Instagram/ }).fill('@event.browser')
    await slotMaterials.locator('[name=poster_mode]').selectOption('select')
    await slotMaterials.getByRole('checkbox', { name: 'Poster 1' }).check()
    await slotMaterials.getByRole('button', { name: 'Simpan materi posting' }).click()
    await expect(slotMaterials.locator('.form-feedback')).toHaveText('Materi posting tersimpan.')
    const future = new Date(Date.now() + 4 * 86400000).toISOString().slice(0, 10)
    await item.locator('[name=date]').fill(future)
    await item.locator('[name=time]').fill('09:00')
    await expect(item.locator('[data-slot-check] .form-feedback')).toContainText('tersedia')
    await item.getByRole('button', { name: 'Simpan permintaan jadwal' }).click()
    await expect(item.locator('[data-slot-check] .form-feedback')).toContainText('tersimpan')
    const pdf = await page.request.get(await page.getByRole('link', { name: 'Unduh invoice PDF' }).getAttribute('href'))
    expect(pdf.ok()).toBeTruthy()
    expect(pdf.headers()['content-type']).toContain('application/pdf')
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
    await page.goto('/admin/login')
    await page.locator('input[type=email]').fill(process.env.ILB_BROWSER_ADMIN_EMAIL)
    await page.locator('input[type=password]').fill(process.env.ILB_BROWSER_ADMIN_PASSWORD)
    await page.locator('button[type=submit]').click()
    await page.waitForURL(url => url.pathname === '/admin')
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
