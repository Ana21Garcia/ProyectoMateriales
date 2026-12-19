{{-- Aplica el modo claro u oscuro antes de pintar la página (sin parpadeo). Ver resources/js/tema.js. --}}
<script>
    (() => {
        let tema = null;
        try { tema = localStorage.getItem('tema'); } catch (e) {}
        const oscuro = tema === 'oscuro' || (tema !== 'claro' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.dataset.tema = oscuro ? 'oscuro' : 'claro';
    })();
</script>
