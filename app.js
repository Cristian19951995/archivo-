document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('searchInput');
    const filterBtns = document.querySelectorAll('.filter-btn');
    const cards = document.querySelectorAll('.file-card');

    let currentCategory = 'todos';

    function filtrarTarjetas() {
        const query = searchInput ? searchInput.value.toLowerCase() : '';

        cards.forEach(card => {
            const name = card.dataset.name.toLowerCase();
            const category = card.dataset.category;
            const matchName = name.includes(query);
            const matchCategory = currentCategory === 'todos' || category === currentCategory;

            card.style.display = (matchName && matchCategory) ? 'flex' : 'none';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', filtrarTarjetas);
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentCategory = btn.dataset.filter;
            filtrarTarjetas();
        });
    });
});
