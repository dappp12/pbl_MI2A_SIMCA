// script.js - perilaku umum

document.addEventListener("DOMContentLoaded", function () {
  // Tampilkan / sembunyikan password
  var pwToggle = document.getElementById("pwToggle");
  var pwInput = document.getElementById("password");
  if (pwToggle && pwInput) {
    pwToggle.addEventListener("click", function () {
      var tampil = pwInput.type === "password";
      pwInput.type = tampil ? "text" : "password";
      pwToggle.textContent = tampil ? "Sembunyikan" : "Lihat";
      pwToggle.setAttribute("aria-pressed", tampil ? "true" : "false");
      pwToggle.setAttribute("aria-label", tampil ? "Sembunyikan password" : "Tampilkan password");
    });
  }

  // Validasi form login di sisi browser + cegah klik ganda
  var form = document.querySelector(".login-form");
  if (form) {
    form.addEventListener("submit", function (e) {
      var u = form.username.value.trim();
      var p = form.password.value;
      if (!u || !p) {
        e.preventDefault();
        var info = form.querySelector(".alert");
        if (!info) {
          info = document.createElement("div");
          info.className = "alert";
          info.setAttribute("role", "alert");
          form.insertBefore(info, form.querySelector('input[name="token"]'));
        }
        info.textContent = "Isi username dan password.";
        (u ? form.password : form.username).focus();
        return;
      }
      var btn = document.getElementById("btnMasuk");
      btn.disabled = true;
      btn.textContent = "Memeriksa...";
    });
  }

  // Menu samping di layar kecil
  var menuBtn = document.getElementById("menuBtn");
  var sidebar = document.getElementById("sidebar");
  var lapis = document.getElementById("sidebarLapis");
  function tutup() { sidebar && sidebar.classList.remove("buka"); lapis && lapis.classList.remove("buka"); }
  if (menuBtn && sidebar) {
    menuBtn.addEventListener("click", function () {
      sidebar.classList.toggle("buka");
      lapis.classList.toggle("buka");
    });
    lapis.addEventListener("click", tutup);
  }

  // Konfirmasi untuk tautan yang punya data-konfirmasi (contoh: Keluar, Hapus)
  document.querySelectorAll("[data-konfirmasi]").forEach(function (el) {
    el.addEventListener("click", function (e) {
      if (!confirm(el.getAttribute("data-konfirmasi"))) e.preventDefault();
    });
  });
});