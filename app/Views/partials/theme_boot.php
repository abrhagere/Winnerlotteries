<script>
(function () {
    var theme = 'blue';
    try {
        var saved = localStorage.getItem('winner-theme');
        if (saved === 'gold' || saved === 'blue') {
            theme = saved;
        }
    } catch (error) {}
    document.documentElement.setAttribute('data-theme', theme);
})();
</script>
