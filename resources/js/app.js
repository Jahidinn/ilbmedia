import './pickers'
import Alpine from 'alpinejs'
import { animateIn, revealOnScroll } from './motion'

window.Alpine = Alpine
Alpine.data('clientStrip', () => ({
    previous: false,
    next: false,
    init() {
        this.$nextTick(() => this.update())
    },
    update() {
        const list = this.$refs.logos
        this.previous = list.scrollLeft > 1
        this.next = list.scrollLeft + list.clientWidth < list.scrollWidth - 1
    },
    move(direction) {
        const list = this.$refs.logos
        list.scrollBy({ left: direction * list.clientWidth * 0.85 })
    },
}))
Alpine.start()

revealOnScroll(document)

let csrf = document.querySelector('meta[name="csrf-token"]').content
const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
const statusMessages = {
    401: 'Akses perlu diperbarui.',
    403: 'Tindakan ini belum dapat dilakukan.',
    404: 'Halaman atau data tidak tersedia.',
    409: 'Data sudah berubah atau tindakan ini sedang diproses.',
    410: 'Tautan ini sudah kedaluwarsa.',
    419: 'Sesi berakhir. Buka ulang halaman untuk melanjutkan.',
    422: 'Periksa kembali data yang diisi.',
    429: 'Terlalu banyak percobaan. Tunggu sebentar dan coba lagi.',
    500: 'Terjadi gangguan. Coba lagi beberapa saat.',
    503: 'Layanan belum tersedia. Coba lagi beberapa saat.',
}

const errorText = (status, data) => data?.errors ? Object.values(data.errors).flat().join(' ') : (statusMessages[status] ?? 'Permintaan gagal. Coba lagi.')
const stale = error => error.name === 'AbortError'
const fallbackNetwork = 'Koneksi terputus atau permintaan terlalu lama. Coba lagi.'

async function request(url, { method = 'GET', body, signal } = {}) {
    const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
    if (body && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json'
        body = JSON.stringify(body)
    }
    const controller = new AbortController()
    const cancel = () => controller.abort()
    const timeout = setTimeout(cancel, 16000)
    signal?.addEventListener('abort', cancel, { once: true })
    if (signal?.aborted) cancel()
    let response
    try {
        response = await fetch(url, { method, body, headers, credentials: 'same-origin', signal: controller.signal, redirect: 'error' })
    } catch (error) {
        if (signal?.aborted) throw error
        throw new Error(fallbackNetwork)
    } finally {
        clearTimeout(timeout)
        signal?.removeEventListener('abort', cancel)
    }
    const payload = await response.json().catch(() => null)
    if (!response.ok || !payload) {
        const error = new Error(errorText(response.status, payload))
        error.requote = Boolean(payload?.errors?.expected_total)
        throw error
    }
    return payload
}

function feedback(target, message, error = false) {
    if (!target) return
    target.textContent = message
    target.classList.toggle('error', error)
}

let toastTimer
function toast(message) {
    const box = document.getElementById('feedback')
    box.hidden = false
    box.textContent = message
    clearTimeout(toastTimer)
    toastTimer = setTimeout(() => { box.hidden = true }, 3600)
}

function node(tag, text, className) {
    const element = document.createElement(tag)
    if (text) element.textContent = text
    if (className) element.className = className
    return element
}

const cartKey = 'ilb-cart-v1'
function readCart() {
    try {
        const data = JSON.parse(localStorage.getItem(cartKey) || '{}')
        return Object.fromEntries(Object.entries(data).filter(([id, count]) => /^\d+$/.test(id) && Number.isSafeInteger(count) && count > 0 && count <= 24))
    } catch {
        return {}
    }
}

function saveCart(data) {
    try { localStorage.setItem(cartKey, JSON.stringify(data)) } catch { /* Keep the current checkout usable. */ }
    cart = data
    const total = Object.values(cart).reduce((sum, count) => sum + count, 0)
    document.querySelectorAll('[data-cart-count]').forEach(el => {
        el.textContent = total
        el.hidden = total === 0
    })
}

let cart = readCart()
saveCart(cart)
let adding = false
const lines = data => Object.entries(data).map(([package_id, quantity]) => ({ package_id: Number(package_id), quantity }))

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-add-package]')
    if (!button || adding) return
    const id = button.dataset.addPackage
    const updated = { ...cart, [id]: (cart[id] || 0) + 1 }
    adding = true
    button.disabled = true
    button.setAttribute('aria-busy', 'true')
    try {
        await request(button.dataset.quote, { method: 'POST', body: { cart: lines(updated) } })
        saveCart(updated)
        button.classList.add('package-added')
        setTimeout(() => button.classList.remove('package-added'), 1400)
        document.querySelectorAll('[data-cart-count]').forEach(badge => animateIn(badge))
        toast('Paket ditambahkan ke keranjang.')
    } catch (error) {
        toast(error.message)
    } finally {
        button.disabled = false
        button.removeAttribute('aria-busy')
        adding = false
    }
})

function checkout(form) {
    const allowed = [...form.querySelectorAll('[data-quantity]')].map(output => output.dataset.quantity)
    saveCart(Object.fromEntries(Object.entries(cart).filter(([id]) => allowed.includes(id))))
    const mainFeedback = form.querySelector('.form-feedback')
    const quoteFeedback = form.querySelector('[data-quote-feedback]')
    const selected = form.querySelector('[data-selected]')
    const eventFields = form.querySelector('[data-event-fields]')
    const eventDrafts = new Map()
    let quote = null
    let appliedVoucher = ''
    let quoteVersion = 0
    let settingVoucher = false
    let current = 1

    function fields() {
        for (const section of eventFields.querySelectorAll('[data-row]')) {
            eventDrafts.set(section.dataset.row, ['event_name', 'event_date', 'event_notes'].map(name => section.querySelector(`[data-field="${name}"]`).value))
        }
        const counts = {}
        eventFields.replaceChildren()
        for (const row of quote?.rows ?? []) {
            const occurrence = (counts[row.package_id] || 0) + 1
            counts[row.package_id] = occurrence
            const key = `${row.package_id}:${occurrence}`
            const section = node('fieldset', '', 'event-row form')
            section.dataset.row = key
            section.dataset.package = row.package_id
            section.append(node('legend', `${row.package} · Unit ${occurrence}`))
            const fields = [
                ['event_name', 'Nama event', 'text', 160],
                ['event_date', 'Tanggal event (opsional)', 'date', 0],
                ['event_notes', 'Catatan event (opsional)', 'text', 1200],
            ]
            fields.forEach(([name, title, type, length], index) => {
                const label = node('label', title)
                const input = node('input')
                input.type = type
                input.dataset.field = name
                input.value = eventDrafts.get(key)?.[index] || ''
                input.required = index === 0
                if (length) input.maxLength = length
                label.append(input)
                section.append(label)
            })
            eventFields.append(section)
        }
        if (eventFields.children.length > 1) {
            const copy = node('button', 'Gunakan event pertama untuk semua item', 'button outline')
            copy.type = 'button'
            copy.onclick = () => {
                const sections = [...eventFields.children].filter(element => element.dataset.row)
                for (const section of sections.slice(1)) {
                    for (const input of section.querySelectorAll('[data-field]')) {
                        input.value = sections[0].querySelector(`[data-field="${input.dataset.field}"]`).value
                    }
                }
            }
            eventFields.append(copy)
        }
    }

    function draw() {
        syncQuantities()
        selected.replaceChildren()
        const grouped = new Map()
        for (const row of quote?.rows ?? []) {
            const group = grouped.get(row.package_id) ?? { title: row.package, count: 0 }
            group.count++
            grouped.set(row.package_id, group)
        }
        const hasQuote = grouped.size > 0
        form.querySelector('[data-empty-cart-link]').hidden = hasQuote || Object.keys(cart).length > 0
        form.querySelector('[data-cart-voucher]').hidden = !hasQuote
        form.querySelector('[data-cart-summary]').hidden = !hasQuote
        if (grouped.size === 0) selected.append(node('p', Object.keys(cart).length ? 'Memuat ringkasan...' : 'Keranjang masih kosong.', 'muted'))
        for (const group of grouped.values()) selected.append(node('p', `${group.title} × ${group.count}`))
        for (const cell of form.querySelectorAll('[data-total]')) {
            const kind = cell.dataset.total
            const value = quote?.totals[kind] ?? 0
            cell.textContent = kind === 'publications' ? value : money.format(value)
            if (cell.parentElement.hasAttribute('data-optional')) {
                cell.parentElement.hidden = value === 0 || (kind === 'tax' && quote?.show_tax === false)
            }
        }
        if (current === 2) fields()
    }

    function syncQuantities() {
        for (const output of form.querySelectorAll('[data-quantity]')) {
            const count = cart[output.dataset.quantity] || 0
            const selected = count > 0
            const controls = output.closest('.quantity')
            const decrement = controls.querySelector('[data-delta="-1"]')
            const increment = controls.querySelector('[data-delta="1"]')
            output.textContent = count
            output.hidden = !selected
            decrement.hidden = !selected
            increment.textContent = selected ? '+' : 'Tambah'
            increment.className = selected ? 'icon-button outline' : 'button outline'
        }
    }

    async function update(code = appliedVoucher) {
        const version = ++quoteVersion
        const summary = form.querySelector('.checkout-summary')
        if (Object.keys(cart).length === 0) {
            summary.removeAttribute('aria-busy')
            quote = null
            appliedVoucher = ''
            form.elements.voucher.value = ''
            feedback(quoteFeedback, '')
            draw()
            return false
        }

        summary.setAttribute('aria-busy', 'true')
        const email = form.elements.email.validity.valid ? form.elements.email.value : ''
        try {
            const result = await request(form.dataset.quote, {
                method: 'POST',
                body: { cart: lines(cart), email: email || null, whatsapp: code ? (form.elements.whatsapp.value.trim() || null) : null, voucher: code || null },
            })
            if (version !== quoteVersion) return false
            quote = result
            animateIn(summary.querySelector('[data-total=total]'))
            appliedVoucher = code
            feedback(quoteFeedback, code ? 'Voucher diterapkan.' : '')
            draw()
            return true
        } catch (error) {
            if (version !== quoteVersion) return false
            quote = null
            draw()
            if (code && !settingVoucher) {
                appliedVoucher = ''
                await update('')
            }
            feedback(quoteFeedback, error.message, true)
            return false
        } finally {
            if (version === quoteVersion) summary.removeAttribute('aria-busy')
        }
    }

    function stage(number) {
        current = number
        for (const section of form.querySelectorAll('[data-stage]')) section.hidden = Number(section.dataset.stage) !== number
        document.querySelectorAll('.checkout-steps li').forEach((li, index) => {
            if (index + 1 === number) li.setAttribute('aria-current', 'step')
            else li.removeAttribute('aria-current')
        })
        document.querySelectorAll('.checkout-steps li').forEach((li, index) => li.classList.toggle('is-done', index + 1 < number))
        feedback(mainFeedback, '')
        if (number === 2) fields()
        const active = form.querySelector(`[data-stage="${number}"]`)
        active.querySelector('h2').scrollIntoView({ block: 'nearest' })
        animateIn(active)
    }

    form.addEventListener('click', async event => {
        const delta = event.target.closest('[data-delta]')
        if (delta) {
            const id = delta.parentElement.querySelector('output').dataset.quantity
            const changed = { ...cart, [id]: Math.max(0, (cart[id] || 0) + Number(delta.dataset.delta)) }
            if (!changed[id]) delete changed[id]
            if (Object.values(changed).reduce((sum, count) => sum + count, 0) > 24) {
                feedback(quoteFeedback, 'Maksimal 24 paket untuk setiap transaksi.', true)
                return
            }
            saveCart(changed)
            syncQuantities()
            await update()
        }
        if (event.target.closest('[data-next]')) {
            if (!Object.keys(cart).length) {
                feedback(mainFeedback, 'Tambahkan paket untuk melanjutkan.', true)
            } else if (await update()) {
                stage(2)
            }
        }
        if (event.target.closest('[data-prev]')) stage(1)
        const voucher = event.target.closest('[data-voucher]')
        if (voucher) {
            const code = form.elements.voucher.value.trim()
            voucher.disabled = true
            settingVoucher = true
            const ok = await update(code)
            settingVoucher = false
            voucher.disabled = false
            if (!ok) {
                const error = quoteFeedback.textContent
                if (appliedVoucher !== code) await update(appliedVoucher)
                feedback(quoteFeedback, error, true)
            }
        }
    })

    form.addEventListener('submit', async event => {
        event.preventDefault()
        if (current !== 2 || !form.reportValidity()) return
        if (!quote || form.querySelector('.checkout-summary[aria-busy]')) {
            feedback(mainFeedback, 'Periksa kembali ringkasan sebelum melanjutkan.', true)
            return
        }
        const button = form.querySelector('[type=submit]')
        if (button.disabled) return
        button.disabled = true
        button.setAttribute('aria-busy', 'true')
        try {
            form.setAttribute('aria-busy', 'true')
            feedback(mainFeedback, 'Menyiapkan pesanan…')
            const data = Object.fromEntries(new FormData(form))
            data.voucher = appliedVoucher
            data.expected_total = quote.totals.total
            data.cart = [...eventFields.querySelectorAll('[data-row]')].map(section => ({
                package_id: Number(section.dataset.package), quantity: 1,
                ...Object.fromEntries([...section.querySelectorAll('[data-field]')].map(input => [input.dataset.field, input.value || null])),
            }))
            const result = await request(form.action, { method: 'POST', body: data })
            saveCart({})
            await openPage(result.url)
        } catch (error) {
            if (error.requote) await update()
            feedback(mainFeedback, error.message, true)
        } finally {
            button.disabled = false
            button.removeAttribute('aria-busy')
            form.removeAttribute('aria-busy')
        }
    })
    draw()
    update()
}

document.querySelectorAll('[data-checkout]').forEach(checkout)

const queues = new WeakMap()
function serialize(key, action) {
    const queued = (queues.get(key) ?? Promise.resolve()).catch(() => {}).then(action)
    queues.set(key, queued)
    return queued
}

function drawFiles(gallery, files) {
    const box = gallery.querySelector('[data-files]')
    gallery.querySelector('[data-poster-count]').textContent = files.length
    gallery.querySelector('[data-upload]').hidden = files.length >= Number(gallery.dataset.limit)
    feedback(gallery.querySelector('.form-feedback'), '')
    box.replaceChildren()
    for (const file of files) {
        const tile = node('div', '', 'poster')
        tile.dataset.file = file.id
        const preview = node('a')
        preview.dataset.preview = ''
        preview.dataset.download = file.download
        preview.href = file.original
        const image = node('img')
        image.src = file.preview
        image.alt = 'Lihat gambar ukuran asli'
        preview.append(image)
        const link = node('a', 'Unduh asli', 'download-link text-link')
        link.href = file.download
        const actions = node('div', '', 'poster-actions')
        for (const [text, name, direction] of [['←', 'Geser lebih awal', -1], ['→', 'Geser lebih akhir', 1], ['×', 'Hapus poster', 0]]) {
            const button = node('button', text, 'icon-button')
            button.type = 'button'
            button.setAttribute('aria-label', name)
            if (direction) button.dataset.move = direction
            else button.dataset.remove = ''
            actions.append(button)
        }
        tile.append(preview, link, actions)
        box.append(tile)
    }
    gallery.querySelector('[data-zip]').hidden = files.length === 0
    if (box.dataset.publicationId) return
    for (const choices of gallery.closest('[data-material]').querySelectorAll('[data-slot-poster-choices]')) {
        const selected = new Set([...choices.querySelectorAll(':checked')].map(input => input.value))
        choices.replaceChildren()
        if (files.length === 0) {
            choices.append(node('p', 'Unggah poster pada bagian materi publikasi.'))
        }
        files.forEach((file, index) => {
            const label = node('label', '', 'slot-poster-choice')
            const checkbox = node('input')
            checkbox.type = 'checkbox'
            checkbox.name = 'poster_ids[]'
            checkbox.value = file.id
            checkbox.checked = selected.has(String(file.id))
            const preview = node('img')
            preview.src = file.preview
            preview.alt = ''
            label.append(checkbox, preview, node('span', `Poster ${index + 1}`))
            choices.append(label)
        })
    }
}

function uploadOne(url, file, progress) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest()
        xhr.open('POST', url)
        xhr.timeout = 90000
        xhr.setRequestHeader('Accept', 'application/json')
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf)
        xhr.upload.onprogress = event => {
            if (event.lengthComputable) progress.value = event.loaded / event.total
        }
        xhr.onload = () => {
            let data
            try { data = JSON.parse(xhr.responseText) } catch { data = null }
            if (xhr.status >= 200 && xhr.status < 300 && data?.files) resolve(data)
            else reject(new Error(errorText(xhr.status, data)))
        }
        xhr.onerror = xhr.ontimeout = () => reject(new Error(fallbackNetwork))
        const body = new FormData()
        body.append('files[]', file)
        xhr.send(body)
    })
}

function htmlFragment(html) {
    const template = document.createElement('template')
    template.innerHTML = html
    return template.content
}

function updateSubmittedItem(item, html) {
    const fragment = htmlFragment(html)
    const updated = fragment.getElementById(item.id)
    const portal = item.closest('[data-order-portal]')
    updated.open = item.open
    item.replaceWith(updated)
    updated.querySelector('summary')?.focus()
    animateIn(updated.querySelector('summary'))
    portal.querySelector('[data-portal-heading]')?.replaceWith(fragment.querySelector('[data-portal-heading]'))
    const oldHistory = portal.querySelector('[data-portal-history]')
    const history = fragment.querySelector('[data-portal-history]')
    if (oldHistory && history) {
        history.open = oldHistory.open
        oldHistory.replaceWith(history)
    }
}

let navigating = false
async function openPage(url) {
    if (navigating) return
    navigating = true
    const main = document.querySelector('#main')
    main.setAttribute('aria-busy', 'true')
    try {
        const response = await fetch(url, { credentials: 'same-origin', signal: AbortSignal.timeout(20000) })
        if (!response.ok || response.redirected) throw new Error()
        const next = new DOMParser().parseFromString(await response.text(), 'text/html')
        const content = next.querySelector('#main')
        if (!content?.querySelector('[data-checkout], [data-order-portal], [data-application], .landing-catalog, .detail-layout')) throw new Error()
        document.querySelector('#mobile-drawer[open]')?.close()
        csrf = next.querySelector('meta[name=csrf-token]').content
        document.querySelector('meta[name=csrf-token]').content = csrf
        document.title = next.title
        document.documentElement.className = next.documentElement.className
        window.history.pushState({ checkout: true }, '', url)
        activePath = location.pathname
        document.getElementById('feedback').hidden = true
        const active = new Set([...next.querySelectorAll('body > :not(main) a[aria-current=page]')].map(link => link.href))
        for (const link of document.querySelectorAll('body > :not(main) a[href]')) {
            if (active.has(link.href)) link.setAttribute('aria-current', 'page')
            else link.removeAttribute('aria-current')
        }
        main.replaceChildren(...content.childNodes)
        main.querySelectorAll('[data-checkout]').forEach(checkout)
        revealOnScroll(main)
        bindInteractiveForms(main)
        bindPortal(main.querySelector('[data-order-portal]'))
        main.querySelector('h1')?.setAttribute('tabindex', '-1')
        main.querySelector('h1')?.focus({ preventScroll: true })
        window.scrollTo({ top: 0, behavior: 'instant' })
        animateIn(main.firstElementChild)
    } catch {
        window.location.assign(url)
    } finally {
        main.removeAttribute('aria-busy')
        navigating = false
    }
}

window.addEventListener('popstate', () => {
    if (location.pathname !== activePath) window.location.reload()
})
let activePath = location.pathname
document.addEventListener('click', async event => {
    const link = event.target.closest('a[href]')
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
        || link.target || link.origin !== location.origin || !/^\/(cart|checkout|packages(?:\/[^/]+(?:\/apply)?)?)$/.test(link.pathname)) return
    event.preventDefault()
    if (adding || navigating || document.querySelector('form[aria-busy=true]')) return
    if (link.pathname !== location.pathname) await openPage(link.href)
})

function bindModes(group) {
    const material = group.closest('[data-material]')
    const current = group.querySelector(':checked')
    group.addEventListener('change', async event => {
        const mode = event.target.value
        const item = material.closest('.order-item')
        group.disabled = true
        material.inert = true
        try {
            await serialize(material, async () => {
                for (const form of material.querySelectorAll('[data-draft-form], [data-content-draft][data-unsaved]')) {
                    await request(form.action, { method: 'POST', body: new FormData(form) })
                }
                const schedules = [...material.querySelectorAll('[data-slot-check]')].map(form => ({
                    values: new FormData(form), dirty: form.hasAttribute('data-unsaved'),
                }))
                const result = await request(group.dataset.contentModes, { method: 'POST', body: { mode } })
                const updated = htmlFragment(result.html).getElementById(item.id)
                updated.open = true
                updated.querySelectorAll('[data-slot-check]').forEach((form, index) => {
                    const draft = schedules[index]
                    if (!draft?.dirty) return
                    for (const name of ['date', 'time', 'notes']) form.elements[name].value = draft.values.get(name)
                    form.dataset.unsaved = ''
                })
                item.replaceWith(updated)
                bindInteractiveForms(updated)
                animateIn(updated.querySelector('[data-content-modes]'))
                toast(mode === 'shared' ? 'Konten pertama dipakai untuk semua jadwal. Draf lainnya tetap tersimpan.' : 'Isi galeri dan caption di setiap konten.')
            })
        } catch (error) {
            current.checked = true
            toast(error.message)
        } finally {
            group.disabled = false
            material.inert = false
        }
    })
}

function startCountdown(timer) {
    const output = timer.querySelector('[data-remaining]')
    const instructions = timer.closest('.order-pay').querySelector('.payment-instructions')
    const end = Date.now() + (Number(timer.dataset.deadline) - Number(timer.dataset.serverTime)) * 1000
    const pad = number => String(number).padStart(2, '0')
    function tick() {
        if (!timer.isConnected) return
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000))
        const hours = Math.floor(left / 3600)
        output.textContent = (hours ? pad(hours) + ':' : '') + pad(Math.floor(left / 60) % 60) + ':' + pad(left % 60)
        timer.classList.toggle('urgent', left <= 60)
        if (!left) {
            instructions.hidden = true
            timer.querySelector('[data-check-expiry]').hidden = false
            timer.dispatchEvent(new Event('payment-expiry', { bubbles: true }))
            return
        }
        setTimeout(tick, 1000)
    }
    tick()
}

function bindInteractiveForms(root) {
    root.querySelectorAll('[data-deadline]').forEach(startCountdown)
    root.querySelectorAll('[data-content-modes]').forEach(bindModes)
    for (const form of root.querySelectorAll('[data-pay], [data-application]')) {
        form.addEventListener('change', event => {
            if (event.target.name !== 'channel') return
            const fee = Number(event.target.dataset.fee)
            form.querySelector('[data-method-label]').textContent = event.target.dataset.label
            form.elements.payment_fee.value = fee
            const rupiah = amount => money.format(amount).replace(/\s/g, '')
            form.querySelector('[data-method-fee]').textContent = rupiah(fee)
            form.querySelector('[data-pay-total]').textContent = rupiah(Number(form.dataset.base) + fee)
            animateIn(form.querySelector('[data-pay-total]'))
        })
        form.addEventListener('submit', async event => {
            event.preventDefault()
            if (form.hasAttribute('aria-busy')) return
            const button = form.querySelector('button')
            const output = form.querySelector('.form-feedback') || form.closest('.order-pay')?.querySelector('[data-payment-feedback]')
            const body = new FormData(form)
            const groups = form.querySelectorAll('.method-group')
            groups.forEach(group => { group.disabled = true })
            form.setAttribute('aria-busy', 'true')
            button.setAttribute('aria-busy', 'true')
            button.disabled = true
            feedback(output, form.hasAttribute('data-pay') ? 'Menyiapkan pembayaran…' : 'Mengirim pengajuan…')
            try {
                const result = await request(form.action, { method: 'POST', body })
                if (result.url) return await openPage(result.url)
                const portal = form.closest('[data-order-portal]')
                portal.replaceChildren(htmlFragment(result.html))
                bindInteractiveForms(portal)
                const panel = portal.querySelector('.order-pay')
                panel.scrollIntoView({ block: 'center' })
                animateIn(panel)
                toast('Instruksi pembayaran diperbarui.')
            } catch (error) {
                if (form.hasAttribute('data-pay')) form.closest('.order-pay').dataset.checkAttempt = '1'
                feedback(output, error.message, true)
            } finally {
                groups.forEach(group => { group.disabled = false })
                form.removeAttribute('aria-busy')
                button.removeAttribute('aria-busy')
                button.disabled = false
            }
        })
    }
    for (const form of root.querySelectorAll('[data-slot-materials], [data-slot-check]')) {
        form.addEventListener('input', () => { form.dataset.unsaved = '' })
    }

    root.querySelectorAll('[data-async]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault()
            const button = event.submitter ?? form.querySelector('button')
            const output = form.querySelector('.form-feedback')
            const material = form.closest('[data-material]')
            const body = new FormData(form)
            if (button.disabled) return
            button.disabled = true
            button.setAttribute('aria-busy', 'true')
            feedback(output, 'Menyimpan…')
            try {
                const run = async () => {
                    if (form.hasAttribute('data-submit-material')) {
                        const draft = material.querySelector('[data-draft-form]')
                        await request(draft.action, { method: 'POST', body: new FormData(draft) })
                        for (const slot of material.querySelectorAll('[data-slot-materials][data-unsaved], [data-slot-check][data-unsaved]')) {
                            try {
                                await request(slot.action, { method: 'POST', body: new FormData(slot) })
                                delete slot.dataset.unsaved
                            } catch (error) {
                                slot.closest('details').open = true
                                slot.scrollIntoView({ block: 'center' })
                                feedback(slot.querySelector('.form-feedback'), error.message, true)
                                throw error
                            }
                        }
                    }
                    return request(form.action, { method: 'POST', body })
                }
                const data = material ? await serialize(material, run) : await run()
                if (form.hasAttribute('data-submit-material')) {
                    updateSubmittedItem(form.closest('details'), data.html)
                    toast(data.message)
                    return
                }
                if (form.hasAttribute('data-duplicate')) {
                    material.querySelector('[name=caption]').value = data.caption ?? ''
                    material.querySelector('[name=customer_notes]').value = data.notes ?? ''
                    material.querySelector('[data-caption-count]').textContent = (data.caption ?? '').length
                    drawFiles(material.querySelector('.poster-gallery'), data.files)
                }
                if (form.matches('[data-slot-materials], [data-slot-check]')) delete form.dataset.unsaved
                feedback(output, data.message || 'Tersimpan.')
            } catch (error) {
                feedback(output, error.message, true)
            } finally {
                button.disabled = false
                button.removeAttribute('aria-busy')
            }
        })
    })

    for (const form of root.querySelectorAll('[data-draft-form], [data-content-draft]')) {
        let timer
        form.addEventListener('input', () => {
            const counter = form.querySelector('[data-caption-count]')
            if (counter) counter.textContent = form.querySelector('textarea').value.length
            clearTimeout(timer)
            timer = setTimeout(async () => {
                if (!form.isConnected) return
                const output = form.querySelector('.form-feedback')
                const material = form.closest('[data-material]')
                try {
                    await serialize(material, async () => {
                        if (!form.isConnected) return
                        await request(form.action, { method: 'POST', body: new FormData(form) })
                    })
                    feedback(output, 'Draf tersimpan.')
                } catch (error) {
                    feedback(output, error.message, true)
                }
            }, 650)
        })
    }

    for (const form of root.querySelectorAll('[data-slot-check]')) {
        let controller
        form.addEventListener('change', async event => {
            if (!['date', 'time'].includes(event.target.name)) return
            if (!form.elements.date.value || !form.elements.time.value) return
            controller?.abort()
            controller = new AbortController()
            const output = form.querySelector('.form-feedback')
            feedback(output, 'Memeriksa ketersediaan…')
            try {
                const result = await request(form.dataset.slotCheck, { method: 'POST', body: new FormData(form), signal: controller.signal })
                feedback(output, result.message)
            } catch (error) {
                if (!stale(error)) feedback(output, error.message, true)
            }
        })
    }

    for (const form of root.querySelectorAll('[data-upload]')) {
        const gallery = form.closest('.poster-gallery')
        const input = form.querySelector('[type=file]')
        const progress = gallery.querySelector('[data-upload-progress]')
        const output = gallery.querySelector('.form-feedback')
        input.addEventListener('change', () => {
            if (input.files.length) form.requestSubmit()
        })
        form.addEventListener('submit', async event => {
            event.preventDefault()
            const material = form.closest('[data-material]')
            const pending = [...input.files]
            if (!pending.length || input.disabled) return
            const remaining = Number(gallery.dataset.limit) - gallery.querySelectorAll('[data-file]').length
            if (pending.length > remaining) {
                input.value = ''
                feedback(output, `Pilih maksimal ${remaining} gambar lagi.`, true)
                return
            }
            input.disabled = true
            progress.replaceChildren()
            feedback(output, '')
            try {
                await serialize(material, async () => {
                    while (pending.length) {
                        const file = pending[0]
                        const row = node('label', file.name)
                        const meter = node('progress')
                        meter.max = 1
                        meter.value = 0
                        row.append(meter)
                        progress.append(row)
                        const data = await uploadOne(form.action, file, meter)
                        meter.value = 1
                        drawFiles(gallery, data.files)
                        pending.shift()
                    }
                })
                input.value = ''
                feedback(output, 'Poster ditambahkan.')
            } catch (error) {
                feedback(output, error.message, true)
            } finally {
                progress.replaceChildren()
                input.value = ''
                input.disabled = false
            }
        })
    }

    for (const box of root.querySelectorAll('[data-material] [data-files]')) {
        box.addEventListener('click', async event => {
            const button = event.target.closest('[data-move], [data-remove]')
            if (!button) return
            const material = box.closest('[data-material]')
            const gallery = box.closest('.poster-gallery')
            const tile = button.closest('[data-file]')
            const file = Number(tile.dataset.file)
            if (button.hasAttribute('data-remove') && !window.confirm('Hapus poster ini?')) return
            button.disabled = true
            try {
                await serialize(material, async () => {
                    const ids = [...box.querySelectorAll('[data-file]')].map(element => Number(element.dataset.file))
                    if (button.hasAttribute('data-remove')) {
                        const url = new URL(`${box.dataset.deletePrefix}/${file}`)
                        if (box.dataset.publicationId) url.searchParams.set('publication', box.dataset.publicationId)
                        const data = await request(url, { method: 'DELETE' })
                        drawFiles(gallery, data.files)
                    } else {
                        const from = ids.indexOf(file)
                        const to = from + Number(button.dataset.move)
                        if (from < 0 || to < 0 || to >= ids.length) return
                        ;[ids[from], ids[to]] = [ids[to], ids[from]]
                        const data = await request(box.dataset.sort, { method: 'POST', body: { ids } })
                        drawFiles(gallery, data.files)
                    }
                    toast(button.hasAttribute('data-remove') ? 'Poster dihapus.' : 'Susunan poster tersimpan.')
                })
            } catch (error) {
                toast(error.message)
            } finally {
                button.disabled = false
            }
        })
    }
}

bindInteractiveForms(document)

bindPortal(document.querySelector('[data-order-portal]'))
function bindPortal(portal) {
    if (!portal) return
    portal?.addEventListener('click', async event => {
        const button = event.target.closest('[data-copy-qr]')
        if (!button) return
        const input = button.closest('.sandbox-qr').querySelector('input')
        try {
            await navigator.clipboard.writeText(input.value)
            toast('URL QRIS disalin.')
        } catch {
            input.focus()
            input.select()
            toast('URL dipilih. Gunakan perintah Salin di perangkat Anda.')
        }
    })

    if (portal?.querySelector('[data-payment-status]')) {
        const cleanup = new AbortController()
        let running = false
        let nextChannelCheck = 0
        const poll = async event => {
            const box = portal.querySelector('[data-payment-status]')
            if (!box || !portal.isConnected) {
                clearInterval(interval)
                cleanup.abort()
                document.removeEventListener('visibilitychange', poll)
                return
            }
            if (running || document.hidden || portal.querySelector('[data-pay][aria-busy]')) return
            const choosing = !['pending', 'creating', 'unknown', 'failed_payment'].includes(box.dataset.attemptInitial)
            if (choosing && !event && !box.dataset.checkAttempt && Date.now() < nextChannelCheck) return
            nextChannelCheck = Date.now() + 12000
            const output = box.querySelector('[data-payment-feedback]')
            delete box.dataset.checkAttempt
            running = true
            try {
                const state = await request(box.dataset.paymentStatus)
                if (!box.isConnected || portal.querySelector('[data-pay][aria-busy]')) return
                const methodsChanged = choosing && state.channels?.join(',') !== box.dataset.channels
                const expiryChanged = (state.expires_at ?? 0) !== Number(box.querySelector('[data-deadline]')?.dataset.deadline ?? 0)
                if (methodsChanged || expiryChanged || state.payment_status !== box.dataset.paymentInitial
                    || (state.attempt_status ?? '') !== box.dataset.attemptInitial
                    || Number(state.payment_ready) !== Number(box.dataset.paymentReady)) {
                    const updated = await request(portal.dataset.fragmentUrl)
                    if (!box.isConnected || portal.querySelector('[data-pay][aria-busy]')) return
                    const expanded = new Set([...portal.querySelectorAll('.portal-items details[open]')].map(item => item.id))
                    const fragment = htmlFragment(updated.html)
                    for (const item of fragment.querySelectorAll('.portal-items details')) item.open = expanded.has(item.id)
                    portal.replaceChildren(fragment)
                    bindInteractiveForms(portal)
                    animateIn(portal.querySelector('.order-masthead'))
                    toast(methodsChanged ? 'Pilihan pembayaran diperbarui.' : state.payment_status === 'paid' ? 'Pembayaran berhasil. Lengkapi materi publikasi.' : 'Status pembayaran diperbarui.')
                } else {
                    feedback(output, '')
                }
            } catch (error) {
                feedback(output, error.message, true)
            } finally {
                running = false
            }
        }
        const interval = setInterval(poll, 4000)
        document.addEventListener('visibilitychange', poll)
        portal.addEventListener('payment-expiry', poll, { signal: cleanup.signal })
        window.addEventListener('focus', poll, { signal: cleanup.signal })
        poll()
    }
}

const help = document.querySelector('[data-help-search]')
if (help) {
    let timer
    let controller
    const search = async () => {
        const url = new URL(help.action)
        url.searchParams.set('q', help.elements.q.value)
        controller?.abort()
        controller = new AbortController()
        const output = help.nextElementSibling
        feedback(output, 'Mencari panduan…')
        try {
            const data = await request(url, { signal: controller.signal })
            document.getElementById('help-results').innerHTML = data.html
            window.history.replaceState(null, '', url)
            feedback(output, '')
        } catch (error) {
            if (!stale(error)) feedback(output, error.message, true)
        }
    }
    help.addEventListener('input', () => {
        clearTimeout(timer)
        timer = setTimeout(search, 350)
    })
    help.addEventListener('submit', event => {
        event.preventDefault()
        clearTimeout(timer)
        search()
    })
}

const preview = document.getElementById('preview')
document.addEventListener('click', event => {
    const trigger = event.target.closest('a[data-preview]')
    if (!trigger || typeof preview.showModal !== 'function') return
    event.preventDefault()
    const image = preview.querySelector('img')
    image.src = trigger.href
    image.classList.remove('zoomed')
    preview.querySelector('a').href = trigger.dataset.download
    preview.showModal()
})
preview.querySelector('button').addEventListener('click', () => preview.close())
preview.querySelector('img').addEventListener('click', event => event.target.classList.toggle('zoomed'))
