</div> <!-- content-area -->
</div> <!-- app-wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');

    btn.addEventListener('click', function () {
        sidebar.classList.toggle('collapsed');
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
