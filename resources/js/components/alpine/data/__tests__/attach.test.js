import { describe, expect, test, vi } from 'vitest'
import attach, { screen, extOf } from '../attach.js'

const msg = { type: 'type', size: 'size', count: 'count', total: 'total' }
const file = (name, size = 1024) => ({ name, size })
const rules = (over = {}) => ({ accept: ['pdf', 'png'], maxBytes: 10 * 1024, totalBytes: 0, maxFiles: 0, count: 0, usedBytes: 0, msg, ...over })

describe('attach.screen', () => {
    test('accepts allowed files and rejects wrong type, with a reason per file', () => {
        const { accepted, rejected } = screen([file('a.pdf'), file('b.exe')], rules())
        expect(accepted.map((f) => f.name)).toEqual(['a.pdf'])
        expect(rejected).toEqual([{ name: 'b.exe', size: 1024, reason: 'type' }])
    })

    test('rejects oversize files', () => {
        const { accepted, rejected } = screen([file('a.pdf', 20 * 1024)], rules())
        expect(accepted).toEqual([])
        expect(rejected[0].reason).toBe('size')
    })

    test('count cap includes files already staged on the server', () => {
        const { accepted, rejected } = screen([file('a.pdf'), file('b.pdf')], rules({ maxFiles: 3, count: 2 }))
        expect(accepted).toHaveLength(1)
        expect(rejected[0].reason).toBe('count')
    })

    test('total cap includes bytes already staged', () => {
        const { accepted, rejected } = screen([file('a.pdf', 6 * 1024)], rules({ totalBytes: 10 * 1024, usedBytes: 6 * 1024 }))
        expect(accepted).toEqual([])
        expect(rejected[0].reason).toBe('total')
    })

    test('no accept list means no client type check', () => {
        const { accepted } = screen([file('page.html')], rules({ accept: [] }))
        expect(accepted).toHaveLength(1)
    })

    test('extension is case-insensitive', () => {
        expect(extOf('Scan.PDF')).toBe('pdf')
        expect(screen([file('Scan.PDF')], rules()).accepted).toHaveLength(1)
    })
})

describe('attach.view', () => {
    const picked = (c, f) => c.picked.set(`${f.name}:${f.size}`, f)

    test('opens a blob url in a new tab for a known file and revokes it on destroy', () => {
        const c = attach()
        const f = file('a.pdf', 2048)
        picked(c, f)
        const create = vi.fn(() => 'blob:x')
        const revoke = vi.fn()
        const open = vi.spyOn(window, 'open').mockImplementation(() => null)
        vi.stubGlobal('URL', { createObjectURL: create, revokeObjectURL: revoke })

        c.view('a.pdf', 2048)

        expect(create).toHaveBeenCalledWith(f)
        expect(open).toHaveBeenCalledWith('blob:x', '_blank', 'noopener')

        c.destroy()
        expect(revoke).toHaveBeenCalledWith('blob:x')
        vi.unstubAllGlobals()
        open.mockRestore()
    })

    test('is a no-op for an unknown file', () => {
        const c = attach()
        const create = vi.fn()
        const open = vi.spyOn(window, 'open').mockImplementation(() => null)
        vi.stubGlobal('URL', { createObjectURL: create, revokeObjectURL: vi.fn() })

        c.view('missing.pdf', 1)

        expect(create).not.toHaveBeenCalled()
        expect(open).not.toHaveBeenCalled()
        vi.unstubAllGlobals()
        open.mockRestore()
    })

    test('has reflects the picked map', () => {
        const c = attach()
        picked(c, file('a.pdf', 10))
        expect(c.has('a.pdf', 10)).toBe(true)
        expect(c.has('a.pdf', 11)).toBe(false)
        expect(c.has('b.pdf', 10)).toBe(false)
    })
})
