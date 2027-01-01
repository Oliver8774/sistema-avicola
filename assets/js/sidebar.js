document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.sidebar');
    const btnToggle = document.getElementById('btnToggleSidebar');

    if (!sidebar || !btnToggle) return;

    // Restaurar estado guardado
    if (localStorage.getItem('sidebarColapsada') === '1') {
        sidebar.classList.add('colapsada');
    }

    btnToggle.addEventListener('click', () => {
        sidebar.classList.toggle('colapsada');
        const estaColapsada = sidebar.classList.contains('colapsada');
        localStorage.setItem('sidebarColapsada', estaColapsada ? '1' : '0');
    });
});