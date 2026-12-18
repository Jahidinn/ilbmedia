import flatpickr from 'flatpickr'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'

const selector = 'input:is([type=date],[type=time],[type=datetime-local],[data-holiday]):enabled:not([readonly])'
const minutes = value => Number(value.slice(0, 2)) * 60 + Number(value.slice(3, 5))
const pad = n => String(n).padStart(2, '0')
const clock = n => pad(Math.floor(n / 60)) + ':' + pad(n % 60)

function slots(options, date) {
    const result = []
    const step = Math.max(Number(options.interval), 1)
    for (let n = minutes(options.opens); n <= minutes(options.closes); n += step) {
        const time = clock(n)
        if (!date || date + ' ' + time + ':00' >= options.earliest) result.push(time)
    }
    return result
}

// The centre row is the selected value. Read scrollTop again on submit
// so a quick tap on "Pilih" also captures the last swipe.
function wheel(element, onChange) {
    let values = []
    let index = -1
    const rowHeight = () => element.firstElementChild.offsetHeight
    function select(next) {
        if (next === index) return
        element.children[index]?.setAttribute('aria-selected', 'false')
        index = next
        const option = element.children[index]
        option.setAttribute('aria-selected', 'true')
        element.setAttribute('aria-activedescendant', option.id)
        onChange?.(values[index])
    }
    function go(next) {
        select(Math.max(0, Math.min(values.length - 1, next)))
        element.scrollTop = index * rowHeight()
    }
    function sync() {
        select(Math.max(0, Math.min(values.length - 1, Math.round(element.scrollTop / rowHeight()))))
    }
    element.onscroll = sync
    element.onclick = event => {
        if (event.target !== element) go(Number(event.target.dataset.index))
    }
    element.onkeydown = event => {
        const targets = { ArrowUp: index - 1, ArrowDown: index + 1, Home: 0, End: values.length - 1 }
        if (!(event.key in targets)) return
        event.preventDefault()
        go(targets[event.key])
    }
    return {
        set(options, preferred) {
            if (values.join() === options.join()) return
            values = options
            index = -1
            element.replaceChildren(...values.map((value, i) => {
                const option = document.createElement('div')
                option.id = element.id + '-' + value
                option.dataset.index = i
                option.setAttribute('role', 'option')
                option.textContent = value
                return option
            }))
            go(values.indexOf(preferred))
        },
        read() {
            sync()
            return values[index]
        },
    }
}

function timeWheels(container, times, value) {
    container.hidden = false
    container.innerHTML = `
        <span>Jam</span><span>Menit</span>
        <div id="picker-hour" role="listbox" aria-label="Jam" tabindex="0"></div>
        <div id="picker-minute" role="listbox" aria-label="Menit" tabindex="0"></div>`
    const numbers = count => Array.from({ length: count }, (_, i) => pad(i))
    const minute = wheel(container.querySelector('#picker-minute'))
    let initial = true
    const hour = wheel(container.querySelector('#picker-hour'), selected => {
        const options = times ? times.filter(time => time.startsWith(selected)).map(time => time.slice(3)) : numbers(60)
        minute.set(options, initial ? value.slice(3, 5) : minute.read())
        initial = false
    })
    hour.set(times ? [...new Set(times.map(time => time.slice(0, 2)))] : numbers(24), value.slice(0, 2))
    return () => hour.read() + ':' + minute.read()
}

// Keep the original form controls for Livewire, validation and AJAX serialization.
function openPicker(field) {
    const holiday = field.hasAttribute('data-holiday')
    const timeOnly = field.type === 'time'
    const hasTime = timeOnly || field.type === 'datetime-local'
    const schedule = field.form?.dataset.schedule ? JSON.parse(field.form.dataset.schedule) : null
    const times = schedule && timeOnly ? slots(schedule, field.form.elements.date.value) : null
    const dialog = document.createElement('dialog')
    dialog.className = 'ilb-picker'
    dialog.setAttribute('aria-labelledby', 'picker-heading')
    dialog.innerHTML = `
        <header><h2 id="picker-heading"></h2><button type="button" aria-label="Tutup">×</button></header>
        <div class="picker-body"><input hidden></div>
        <div class="picker-wheels" hidden></div>
        <footer><button type="button" class="picker-clear">Kosongkan</button>
        <button type="button" class="picker-apply">Pilih</button></footer>`
    dialog.querySelector('h2').textContent = holiday ? 'Pilih hari libur' : timeOnly ? 'Pilih jam (WIB)' : hasTime ? 'Tanggal dan jam (WIB)' : 'Pilih tanggal'
    const clear = dialog.querySelector('.picker-clear')
    const apply = dialog.querySelector('.picker-apply')
    clear.hidden = field.required || holiday
    document.body.append(dialog)
    dialog.showModal()
    const value = times ? (times.includes(field.value) ? field.value : times[0]) : field.value
    const picker = timeOnly ? null : flatpickr(dialog.querySelector('input'), {
        inline: true, disableMobile: true, locale: { ...Indonesian, firstDayOfWeek: 1 },
        dateFormat: 'Y-m-d', defaultDate: value?.slice(0, 10) || undefined,
        minDate: field.min?.slice(0, 10) || undefined,
        maxDate: field.max?.slice(0, 10) || undefined,
        disable: schedule && !timeOnly ? [day => {
            const date = flatpickr.formatDate(day, 'Y-m-d')
            return date !== field.value && (!schedule.days.map(Number).includes(day.getDay() || 7)
                || schedule.holidays.includes(date) || !slots(schedule, date).length)
        }] : [],
        onChange: () => { apply.disabled = !picker.input.value },
    })
    const container = dialog.querySelector('.picker-wheels')
    let readTime
    if (times?.length === 0) {
        container.hidden = false
        container.textContent = 'Tidak ada jam tersedia. Pilih tanggal lain.'
    } else if (hasTime) {
        const current = timeOnly ? value : value.split('T')[1]
        readTime = timeWheels(container, times, current || '09:00')
    }
    apply.disabled = timeOnly ? !readTime : !picker.input.value
    function commit(value) {
        dialog.close()
        field.value = value
        field.dispatchEvent(new Event('input', { bubbles: true }))
        field.dispatchEvent(new Event('change', { bubbles: true }))
        if (holiday) field.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }))
    }
    clear.onclick = () => commit('')
    apply.onclick = () => {
        if (timeOnly) return commit(readTime())
        commit(picker.input.value + (hasTime ? 'T' + readTime() : ''))
    }
    dialog.querySelector('header button').onclick = () => dialog.close()
    dialog.onclose = () => {
        picker?.destroy()
        dialog.remove()
    }
}

function handlePicker(event) {
    if (!event.target.matches?.(selector)) return
    if (event.type === "keydown" && (event.target.hasAttribute("data-holiday") || !['Enter', ' '].includes(event.key))) return
    event.preventDefault()
    if (!document.querySelector('.ilb-picker[open]')) openPicker(event.target)
}
document.addEventListener('click', handlePicker, true)
document.addEventListener('keydown', handlePicker, true)
