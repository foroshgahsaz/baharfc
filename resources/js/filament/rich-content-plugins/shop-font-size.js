const { Mark, mergeAttributes } = window.FilamentRichEditor.tiptap.core

function openShopFontSizePopover(editor, el) {
    if (!editor) {
        return
    }

    document.querySelector('.fi-shop-font-size-popover')?.remove()

    const currentRaw = editor.getAttributes('shopFontSize')?.size
    const current = Math.max(
        10,
        Math.min(96, parseInt(currentRaw ?? '16', 10) || 16),
    )

    const panel = document.createElement('div')
    panel.className = 'fi-shop-font-size-popover'

    const label = document.createElement('label')
    label.textContent = 'اندازه متن (px)'

    const input = document.createElement('input')
    input.type = 'number'
    input.min = '10'
    input.max = '96'
    input.step = '1'
    input.value = String(current)

    const actions = document.createElement('div')
    actions.className = 'fi-shop-font-size-popover-actions'

    const cancelButton = document.createElement('button')
    cancelButton.type = 'button'
    cancelButton.textContent = 'بستن'

    const doneButton = document.createElement('button')
    doneButton.type = 'button'
    doneButton.className = 'is-primary'
    doneButton.textContent = 'تایید'

    actions.append(cancelButton, doneButton)
    panel.append(label, input, actions)
    document.body.appendChild(panel)

    const clamp = (value) =>
        Math.max(10, Math.min(96, parseInt(value, 10) || current))

    const apply = () => {
        const size = String(clamp(input.value))
        editor.chain().focus().setShopFontSize(size).run()
    }

    const position = () => {
        const tool =
            el?.closest?.('[data-rich-editor-tool]') ?? document.activeElement
        const rect = tool?.getBoundingClientRect?.()
        if (!rect) {
            panel.style.top = '20%'
            panel.style.left = '50%'
            panel.style.transform = 'translateX(-50%)'
            return
        }

        panel.style.top = `${rect.bottom + 8}px`
        panel.style.left = `${Math.max(8, rect.left)}px`
        panel.style.transform = 'none'
    }

    const remove = () => {
        document.removeEventListener('mousedown', onOutside, true)
        panel.remove()
    }

    const onOutside = (event) => {
        if (!panel.contains(event.target)) {
            remove()
        }
    }

    input.addEventListener('input', apply)
    cancelButton.addEventListener('click', remove)
    doneButton.addEventListener('click', () => {
        apply()
        remove()
    })

    position()
    input.focus()
    input.select()
    window.setTimeout(() => {
        document.addEventListener('mousedown', onOutside, true)
    }, 0)
}

window.openShopFontSizePopover = openShopFontSizePopover

export default Mark.create({
    name: 'shopFontSize',

    addAttributes() {
        return {
            size: {
                default: null,
                parseHTML: (element) => {
                    const match = element.style?.fontSize?.match(/^(\d+(?:\.\d+)?)px$/)

                    return match ? match[1] : null
                },
                renderHTML: (attributes) => {
                    if (!attributes.size) {
                        return {}
                    }

                    return {
                        style: `font-size: ${attributes.size}px`,
                    }
                },
            },
        }
    },

    parseHTML() {
        return [
            {
                tag: 'span',
                getAttrs: (element) =>
                    element.style?.fontSize ? {} : false,
            },
        ]
    },

    renderHTML({ HTMLAttributes }) {
        return ['span', mergeAttributes(HTMLAttributes), 0]
    },

    addCommands() {
        return {
            setShopFontSize:
                (size) =>
                ({ commands }) =>
                    commands.setMark(this.name, { size: String(size) }),
            unsetShopFontSize:
                () =>
                ({ commands }) =>
                    commands.unsetMark(this.name),
        }
    },
})