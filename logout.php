<?php
session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Logging out…</title></head>
<body>
<script type="module">
import { auth, signOut } from '/landers2/assets/js/firebase-init.js';
try { await signOut(auth); } catch (e) { /* session may already be cleared */ }
window.location.href = '/landers2/login.php';
</script>
<p style="font-family:sans-serif;text-align:center;margin-top:3rem;">Logging out…</p>
</body></html>
