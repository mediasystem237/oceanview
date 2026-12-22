/**
 * Reorders cards inside a form: the server reads the order of the submitted fields.
 * Mouse: drag the [draggable] handle of a [data-sortable-item]. Touch and keyboard: move() buttons.
 */
export default function sortableList() {
    const itemOf = (element) => element.closest('[data-sortable-item]');

    return {
        dragged: null,

        dragStart(event) {
            this.dragged = itemOf(event.target);
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setDragImage(this.dragged, 20, 20);
        },

        dragOver(event) {
            const target = itemOf(event.target);
            if (!this.dragged || !target || target === this.dragged) return;

            const follows = this.dragged.compareDocumentPosition(target) & Node.DOCUMENT_POSITION_FOLLOWING;
            follows ? target.after(this.dragged) : target.before(this.dragged);
        },

        dragEnd() {
            this.dragged = null;
        },

        move(button, direction) {
            const item = itemOf(button);
            const sibling = direction < 0 ? item.previousElementSibling : item.nextElementSibling;
            if (!sibling) return;

            direction < 0 ? sibling.before(item) : sibling.after(item);
            button.focus();
        },
    };
}
