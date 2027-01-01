const isScalar = (value) => value === null || typeof value !== 'object'

const normalise = (value) => {
    if (isScalar(value)) return String(value ?? '')
    if (Array.isArray(value) && value.every(isScalar)) return value.map(String).sort()

    return Object.keys(value).sort().map((key) => [key, normalise(value[key])])
}

const serialise = (value) => JSON.stringify(normalise(value))

const completeDates = (value, path = 'form.answers', found = new Set()) => {
    if (!value || typeof value !== 'object') return found

    if ('Day' in value) {
        if (value.Year && value.Month && value.Day) found.add(path)

        return found
    }

    for (const key in value) completeDates(value[key], `${path}.${key}`, found)

    return found
}

export default function form() {
    let wire, abort, off, timer, base, marked, dates, pending, free

    const answers = () => window.Alpine.raw(wire.form.answers) ?? {}

    const read = () => Object.fromEntries(Object.entries(answers()).map(([key, value]) => [key, serialise(value)]))

    const dirty = () => {
        if (wire.preview) return false

        const now = answers()

        return Object.keys(now).some((key) => serialise(now[key]) !== base[key])
            || Object.keys(base).some((key) => !Object.hasOwn(now, key))
    }

    const rebase = (sent, held) => {
        const received = read()

        for (const target of [base, marked]) {
            if (!target) continue

            for (const key in received) {
                if (sent[key] === target[key] && received[key] !== held[key]) target[key] = received[key]
            }
        }
    }

    return {
        uploading: 0,

        init() {
            wire = this.$wire
            abort = new AbortController()
            base = read()
            marked = null
            dates = completeDates(answers())

            off = wire.$interceptMessage(({ message, onSuccess }) => {
                const byPerson = [...message.actions].some(({ name }) => name === 'addRow' || name === 'removeRow')
                const sent = byPerson ? null : read()

                onSuccess(({ onSync }) => {
                    const held = sent && read()
                    if (sent) marked = { ...sent }

                    onSync(() => {
                        dates = completeDates(answers())
                        if (sent) rebase(sent, held)
                    })
                })
            })

            const { signal } = abort

            document.addEventListener('click', (event) => {
                const target = event.target.closest?.('[data-form-leave], [data-form-stay]')
                if (!target?.matches('[data-form-leave]') || free || !dirty()) return

                event.preventDefault()
                event.stopImmediatePropagation()
                this.leave(() => target.click())
            }, { capture: true, signal })

            document.addEventListener('livewire:navigate', (event) => {
                if (free || !dirty()) return

                const { url } = event.detail
                event.preventDefault()
                document.dispatchEvent(new CustomEvent('livewire:navigate-aborted', { bubbles: true }))
                this.leave(() => window.Livewire.navigate(url))
            }, { signal })

            window.addEventListener('beforeunload', (event) => {
                if (!dirty()) return

                event.preventDefault()
                event.returnValue = ''
            }, { signal })

            window.addEventListener('confirmation-confirmed', (event) => {
                if (event.detail?.method !== 'formLeave' || !pending) return

                const go = pending
                pending = null
                free = true
                go()
                free = false
            }, { signal })
        },

        destroy() {
            clearTimeout(timer)
            abort?.abort()
            off?.()
        },

        onBusy(busy) {
            this.uploading = Math.max(0, this.uploading + (busy ? 1 : -1))
        },

        changed(event, path, type) {
            if (event.target.hasAttribute('x-model')) return

            if (type === 'date') {
                const complete = Object.values(wire.$get(path) ?? {}).filter(Boolean).length === 3
                if (!complete && !dates.has(path)) return

                dates[complete ? 'add' : 'delete'](path)
            }

            if (type !== 'multi_choice') return wire.$refresh()

            clearTimeout(timer)
            timer = setTimeout(() => wire.$refresh(), 500)
        },

        turn(by) {
            this.$root.scrollIntoView({ behavior: 'smooth' })
            wire.$set('step', wire.step + by)
        },

        mark() {
            clearTimeout(timer)
            marked = read()
        },

        saved() {
            base = marked ?? read()
            marked = null
        },

        leave(go) {
            if (!dirty()) return go()

            pending = go
            this.$dispatch('form-leave')
        },
    }
}
