<?php
// footer.php - bagian bawah semua halaman
$halaman_login = $halaman_login ?? false;
?>
<?php if (!$halaman_login): ?>
      </div><!-- .konten -->
      <footer class="footer">&copy; <?= date('Y') ?> Sudut Kafe</footer>
    </div><!-- .app-isi -->
  </div><!-- .app -->
<?php endif; ?>
<script src="script.js"></script>
</body>
</html>