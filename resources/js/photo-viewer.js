/**
 * Public gallery: category filters and a full-screen viewer made for phones and tablets
 * (swipe left/right, swipe down to close, pinch to zoom, "back" button closes the photo).
 */
export default () => ({
    category: '',
    index: 0,
    total: 0,
    photo: { src: '', caption: '', video: false, poster: '' },
    start: null,
    copied: false,

    init() {
        this.onPopState = () => {
            if (this.$refs.viewer.open) this.$refs.viewer.close();
        };
        window.addEventListener('popstate', this.onPopState);
    },

    destroy() {
        window.removeEventListener('popstate', this.onPopState);
    },

    /** Photos of the selected category, in display order. */
    links() {
        return [...this.$refs.grid.querySelectorAll('a')].filter(
            (link) => !this.category || link.dataset.category === this.category,
        );
    },

    open(link) {
        this.show(this.links().indexOf(link));
        this.$refs.viewer.showModal();
        // One history entry, so the phone's back button closes the photo instead of leaving the page.
        history.pushState({ photo: true }, '');
    },

    show(index) {
        const links = this.links();
        this.total = links.length;
        this.index = (index + links.length) % links.length;
        const link = links[this.index];
        this.photo = {
            src: link.href,
            caption: link.dataset.caption,
            video: 'video' in link.dataset,
            poster: link.dataset.poster,
        };
        this.copied = false;

        // The neighbours are fetched ahead, so swiping does not show an empty screen on mobile data.
        [-1, 1].forEach((step) => {
            const next = links[(this.index + step + links.length) % links.length];
            if (!('video' in next.dataset)) new Image().src = next.href;
        });
    },

    step(direction) {
        this.show(this.index + direction);
    },

    close() {
        this.$refs.viewer.close();
    },

    /** Whatever closed the dialog (button, Escape, swipe), drop the history entry we added. */
    closed() {
        // Removes the <video> element, so its sound stops with the viewer.
        this.photo = { src: '', caption: '', video: false, poster: '' };
        if (history.state?.photo) history.back();
    },

    touchStart(event) {
        // Two fingers, or an already zoomed page: the visitor is zooming or moving around, not swiping.
        const zoomed = (window.visualViewport?.scale ?? 1) > 1.05;
        // Dragging along the bottom of a video is its progress bar, not a swipe.
        const seeking = event.target.tagName === 'VIDEO' && event.touches[0].clientY > event.target.getBoundingClientRect().bottom - 80;
        this.start = event.touches.length === 1 && !zoomed && !seeking
            ? { x: event.touches[0].clientX, y: event.touches[0].clientY }
            : null;
    },

    touchEnd(event) {
        if (!this.start) return;

        const dx = event.changedTouches[0].clientX - this.start.x;
        const dy = event.changedTouches[0].clientY - this.start.y;
        this.start = null;

        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) this.step(dx < 0 ? 1 : -1);
        else if (dy > 90 && dy > Math.abs(dx)) this.close();
    },

    async share() {
        try {
            if (navigator.share) {
                await navigator.share({ title: document.title, url: this.photo.src });
            } else {
                await navigator.clipboard.writeText(this.photo.src);
                this.copied = true;
            }
        } catch {
            // Sharing cancelled by the visitor: nothing to do.
        }
    },
});
