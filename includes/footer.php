<footer class="footer">
    <p>Zero Glitch &copy; 2026</p>
</footer>

<script>window.ZG = <?php echo json_encode(["usuario" => function_exists("zg_usuario") && zg_usuario() !== null, "csrf" => function_exists("csrf_token") ? csrf_token() : ""]); ?>;</script>
<script src="assets/js/main.js?v=3"></script>
</body>
</html>