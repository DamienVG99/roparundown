import Sortable from 'sortablejs';

// Sleeplijst voor het regie-rundownscherm. Gebruik: x-init="regieSortable($el, $wire)" op een uurlijst.
// Alleen geplande items die geen nieuws zijn (data-movable="1") kunnen versleept worden.
window.regieSortable = (list, wire) => {
    if (list._sortable) return;

    list._sortable = Sortable.create(list, {
        group: 'rundown',
        handle: '.drag-handle',
        draggable: '[data-movable="1"]',
        animation: 150,
        ghostClass: 'opacity-40',
        // Niet naast items die al gespeeld worden of live zijn.
        onMove: (evt) => evt.related.dataset.status === 'planned',
        onEnd: (evt) => {
            const next = evt.item.nextElementSibling;
            wire.move(
                Number(evt.item.dataset.id),
                Number(evt.to.dataset.hour),
                next ? Number(next.dataset.id) : null,
            );
        },
    });
};
