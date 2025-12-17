</div> <footer class="text-center mt-5 py-4 text-muted no-print border-top">
    <small>&copy; <?php echo date('Y'); ?> Sistema de Gestión Académica</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if (isset($_SESSION['alerta_temporal'])): ?>
<script>
    Swal.fire({
        icon: '<?php echo $_SESSION['alerta_temporal']['icon']; ?>',
        title: '<?php echo $_SESSION['alerta_temporal']['title']; ?>',
        text: '<?php echo $_SESSION['alerta_temporal']['text']; ?>'
    });
</script>
<?php unset($_SESSION['alerta_temporal']); endif; ?>

</body>
</html>