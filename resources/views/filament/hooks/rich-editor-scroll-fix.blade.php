<script>
    (() => {
        const unlockPageScroll = () => {
            if (document.querySelector('.fi-modal-open')) {
                return
            }

            document.documentElement.style.removeProperty('overflow')
            document.documentElement.style.removeProperty('padding-right')
        }

        document.addEventListener('modal-closed', () => {
            window.setTimeout(unlockPageScroll, 50)
        })

        document.addEventListener('livewire:navigated', unlockPageScroll)
    })()
</script>