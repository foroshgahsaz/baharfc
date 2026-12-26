const { Mark, mergeAttributes } = window.FilamentRichEditor.tiptap.core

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
                    if (! attributes.size) {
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