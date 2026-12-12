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

const csrf = document.querySelector('meta[name="csrf-token"]').content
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
    if (!response.ok || !payload) throw new Error(errorText(response.status, payload))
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
    try {
        await request(button.dataset.quote, { method: 'POST', body: { cart: lines(updated) } })
        saveCart(updated)
        toast('Paket ditambahkan ke keranjang.')
    } catch (error) {
        toast(error.message)
    } finally {
        button.disabled = false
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
        if (Object.keys(cart).length === 0) {
            quote = null
            appliedVoucher = ''
            form.elements.voucher.value = ''
            feedback(quoteFeedback, '')
            draw()
            return false
        }

        const email = form.elements.email.validity.valid ? form.elements.email.value : ''
        try {
            const result = await request(form.dataset.quote, {
                method: 'POST',
                body: { cart: lines(cart), email: email || null, whatsapp: code ? (form.elements.whatsapp.value.trim() || null) : null, voucher: code || null },
            })
            if (version !== quoteVersion) return false
            quote = result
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
        }
    }

    function stage(number) {
        current = number
        for (const section of form.querySelectorAll('[data-stage]')) section.hidden = Number(section.dataset.stage) !== number
        document.querySelectorAll('.checkout-steps li').forEach((li, index) => {
            if (index + 1 === number) li.setAttribute('aria-current', 'step')
            else li.removeAttribute('aria-current')
        })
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
        const button = form.querySelector('[type=submit]')
        if (button.disabled) return
        button.disabled = true
        button.setAttribute('aria-busy', 'true')
        try {
            const data = Object.fromEntries(new FormData(form))
            data.voucher = appliedVoucher
            data.cart = [...eventFields.querySelectorAll('[data-row]')].map(section => ({
                package_id: Number(section.dataset.package), quantity: 1,
                ...Object.fromEntries([...section.querySelectorAll('[data-field]')].map(input => [input.dataset.field, input.value || null])),
            }))
            const result = await request(form.action, { method: 'POST', body: data })
            saveCart({})
            window.location.assign(result.url)
        } catch (error) {
            feedback(mainFeedback, error.message, true)
        } finally {
            button.disabled = false
            button.removeAttribute('aria-busy')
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

function drawFiles(material, files) {
    const box = material.querySelector('[data-files]')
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
        for (const [text, name, direction] of [['↑', 'Geser lebih awal', -1], ['↓', 'Geser lebih akhir', 1], ['×', 'Hapus poster', 0]]) {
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
    material.querySelector('[data-zip]').hidden = files.length === 0
    for (const choices of material.querySelectorAll('[data-slot-poster-choices]')) {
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

function bindInteractiveForms(root) {
    for (const form of root.querySelectorAll('[data-slot-materials]')) {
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
                        for (const slot of material.querySelectorAll('[data-slot-materials][data-unsaved]')) {
                            try {
                                await request(slot.action, { method: 'POST', body: new FormData(slot) })
                                delete slot.dataset.unsaved
                            } catch (error) {
                                slot.closest('details').open = true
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
                    drawFiles(material, data.files)
                }
                if (form.hasAttribute('data-slot-materials')) delete form.dataset.unsaved
                feedback(output, data.message || 'Tersimpan.')
            } catch (error) {
                feedback(output, error.message, true)
            } finally {
                button.disabled = false
                button.removeAttribute('aria-busy')
            }
        })
    })

    for (const form of root.querySelectorAll('[data-draft-form]')) {
        let timer
        form.addEventListener('input', () => {
            form.querySelector('[data-caption-count]').textContent = form.elements.caption.value.length
            clearTimeout(timer)
            timer = setTimeout(async () => {
                if (!form.isConnected) return
                const output = form.querySelector('.form-feedback')
                const material = form.closest('[data-material]')
                try {
                    await serialize(material, () => request(form.action, { method: 'POST', body: new FormData(form) }))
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
        form.addEventListener('submit', async event => {
            event.preventDefault()
            const material = form.closest('[data-material]')
            const button = form.querySelector('button')
            const input = form.querySelector('[type=file]')
            const pending = [...input.files]
            const progress = form.querySelector('[data-upload-progress]')
            const output = form.querySelector('.form-feedback')
            if (!pending.length || button.disabled) return
            button.disabled = input.disabled = true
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
                        drawFiles(material, data.files)
                        pending.shift()
                    }
                })
                input.value = ''
                feedback(output, 'Poster ditambahkan.')
            } catch (error) {
                if (typeof DataTransfer !== 'undefined') {
                    const remainder = new DataTransfer()
                    for (const file of pending) remainder.items.add(file)
                    input.files = remainder.files
                }
                feedback(output, error.message, true)
            } finally {
                button.disabled = input.disabled = false
            }
        })
    }

    for (const box of root.querySelectorAll('[data-material] [data-files]')) {
        box.addEventListener('click', async event => {
            const button = event.target.closest('[data-move], [data-remove]')
            if (!button) return
            const material = box.closest('[data-material]')
            const tile = button.closest('[data-file]')
            const file = Number(tile.dataset.file)
            if (button.hasAttribute('data-remove') && !window.confirm('Hapus poster ini?')) return
            button.disabled = true
            try {
                await serialize(material, async () => {
                    const ids = [...box.querySelectorAll('[data-file]')].map(element => Number(element.dataset.file))
                    if (button.hasAttribute('data-remove')) {
                        const data = await request(`${box.dataset.deletePrefix}/${file}`, { method: 'DELETE' })
                        drawFiles(material, data.files)
                    } else {
                        const from = ids.indexOf(file)
                        const to = from + Number(button.dataset.move)
                        if (from < 0 || to < 0 || to >= ids.length) return
                        ;[ids[from], ids[to]] = [ids[to], ids[from]]
                        const data = await request(material.dataset.sort, { method: 'POST', body: { ids } })
                        drawFiles(material, data.files)
                    }
                    toast('Susunan poster tersimpan.')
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

const portal = document.querySelector('[data-order-portal]')
if (portal?.querySelector('[data-payment-status]')) {
    let running = false
    const poll = async () => {
        const box = portal.querySelector('[data-payment-status]')
        if (!box) {
            clearInterval(interval)
            document.removeEventListener('visibilitychange', poll)
            return
        }
        if (running || document.hidden) return
        const output = box.querySelector('[data-payment-feedback]')
        running = true
        try {
            const state = await request(box.dataset.paymentStatus)
            if (state.payment_status !== box.dataset.paymentInitial
                || (state.attempt_status ?? '') !== box.dataset.attemptInitial
                || Number(state.payment_ready) !== Number(box.dataset.paymentReady)) {
                const updated = await request(portal.dataset.fragmentUrl)
                const expanded = new Set([...portal.querySelectorAll('.portal-items details[open]')].map(item => item.id))
                const fragment = htmlFragment(updated.html)
                for (const item of fragment.querySelectorAll('.portal-items details')) item.open = expanded.has(item.id)
                portal.replaceChildren(fragment)
                bindInteractiveForms(portal)
                toast('Status pembayaran diperbarui.')
            } else {
                feedback(output, '')
            }
        } catch (error) {
            feedback(output, error.message, true)
        } finally {
            running = false
        }
    }
    const interval = setInterval(poll, 12000)
    document.addEventListener('visibilitychange', poll)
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
