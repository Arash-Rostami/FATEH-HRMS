import { describe, expect, test, vi } from 'vitest'
import tagInput from '../tagInput.js'

const mount = (action = 'addTag') => {
    const input = tagInput()
    const call = vi.fn(() => true)
    input.$root = { dataset: { add: action } }
    input.$wire = { [action]: call }
    return { input, call }
}

describe('tagInput', () => {
    test('blank is true for empty and whitespace-only values and false once text exists', () => {
        const { input } = mount()
        expect(input.blank).toBe(true)
        input.value = '   '
        expect(input.blank).toBe(true)
        input.value = 'urgent'
        expect(input.blank).toBe(false)
    })

    test('add sends the trimmed tag to the wire method named by data-add and clears the field once the server answers', async () => {
        const { input, call } = mount('addTag')
        input.value = '  budget  '
        input.add()
        expect(call).toHaveBeenCalledOnce()
        expect(call).toHaveBeenCalledWith('budget')
        expect(input.value).toBe('  budget  ')
        await Promise.resolve()
        await Promise.resolve()
        expect(input.value).toBe('')
    })

    test('add keeps the draft when the server rejects it or the user kept typing meanwhile', async () => {
        const { input, call } = mount()
        call.mockRejectedValueOnce(new Error('no'))
        input.value = 'bad'
        input.add()
        await new Promise(resolve => setTimeout(resolve))
        expect(input.value).toBe('bad')

        let release
        call.mockReturnValueOnce(new Promise(resolve => { release = resolve }))
        input.add()
        input.value = 'bad more'
        release()
        await new Promise(resolve => setTimeout(resolve))
        expect(input.value).toBe('bad more')
    })

    test('add keeps the draft when the server answers false', async () => {
        const { input, call } = mount()
        call.mockReturnValueOnce(false)
        input.value = 'full'
        input.add()
        await new Promise(resolve => setTimeout(resolve))
        expect(input.value).toBe('full')
    })

    test('add uses a custom action name from data-add', () => {
        const { input, call } = mount('addLabel')
        input.value = 'x'
        input.add()
        expect(call).toHaveBeenCalledWith('x')
    })

    test('add sends nothing for a blank value', () => {
        const { input, call } = mount()
        input.value = '   '
        input.add()
        expect(call).not.toHaveBeenCalled()
    })

    test('a click on a data-tags-flush element adds the pending text first, and any other click does not', async () => {
        const { input, call } = mount()
        input.$root = document.createElement('div')
        input.$root.dataset.add = 'addTag'
        document.body.appendChild(input.$root)
        const save = document.createElement('button')
        save.dataset.tagsFlush = ''
        const other = document.createElement('button')
        document.body.append(save, other)
        input.init()

        input.value = 'late'
        other.click()
        expect(call).not.toHaveBeenCalled()

        save.click()
        expect(call).toHaveBeenCalledWith('late')
        await new Promise(resolve => setTimeout(resolve))
        expect(input.value).toBe('')

        input.destroy()
        input.value = 'again'
        save.click()
        expect(call).toHaveBeenCalledOnce()
        input.$root.remove()
        save.remove()
        other.remove()
    })

    test('add does not throw when the wire proxy or the named method is missing', async () => {
        const { input } = mount()
        input.value = 'tag'
        input.$wire = {}
        expect(() => input.add()).not.toThrow()
        input.value = 'tag'
        input.$wire = undefined
        expect(() => input.add()).not.toThrow()
        await new Promise(resolve => setTimeout(resolve))
        expect(input.value).toBe('tag')
    })
})
