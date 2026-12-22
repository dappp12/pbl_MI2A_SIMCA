const cart = new Map();

const rupiah = (value) => "Rp " + Number(value).toLocaleString("id-ID");

const cartItems = document.getElementById("cartItems");
const cartCount = document.getElementById("cartCount");
const totalItems = document.getElementById("totalItems");
const subtotal = document.getElementById("subtotal");
const checkoutButton = document.getElementById("checkoutButton");

let activeCategory = "all";

function renderCart() {
  const items = [...cart.values()];

  const count = items.reduce((sum, item) => sum + item.quantity, 0);
  const total = items.reduce(
    (sum, item) => sum + item.price * item.quantity,
    0,
  );

  cartCount.textContent = count;
  totalItems.textContent = count;
  subtotal.textContent = rupiah(total);
  checkoutButton.disabled = items.length === 0;

  if (items.length === 0) {
    cartItems.innerHTML = `
            <div class="cart-empty">
                <strong>Keranjang masih kosong</strong>
                <p>Pilih menu untuk memulai transaksi.</p>
            </div>
        `;
    return;
  }

  cartItems.innerHTML = items
    .map(
      (item) => `
        <div class="cart-item">
            <div>
                <h4>${escapeHTML(item.name)}</h4>
                <small>${rupiah(item.price)}</small>

                <div class="quantity-control">
                    <button data-action="minus" data-id="${item.id}">−</button>
                    <span>${item.quantity}</span>
                    <button data-action="plus" data-id="${item.id}">+</button>
                </div>
                <button class="remove-item"
                    data-action="remove" data-id="${item.id}">
                    Hapus
                </button>
            </div>

            <div class="cart-item-price">
                ${rupiah(item.price * item.quantity)}
            </div>
        </div>
    `,
    )
    .join("");
}

function escapeHTML(value) {
  return String(value).replace(
    /[&<>"']/g,
    (char) =>
      ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;",
      })[char],
  );
}

function addToCart(card) {
  const id = Number(card.dataset.id);
  const name = card.dataset.name;
  const price = Number(card.dataset.price);

  if (!id || !name || !Number.isSafeInteger(price) || price < 0) {
    return;
  }

  if (cart.has(id)) {
    cart.get(id).quantity++;
  } else {
    cart.set(id, {
      id,
      name,
      price,
      quantity: 1,
    });
  }

  renderCart();
}

document.querySelectorAll(".add-button").forEach((button) => {
  button.addEventListener("click", () => {
    addToCart(button.closest(".menu-card"));
  });
});

cartItems.addEventListener("click", (event) => {
  const button = event.target.closest("button[data-action]");
  if (!button) return;

  const id = Number(button.dataset.id);
  const action = button.dataset.action;
  const item = cart.get(id);

  if (!item) return;

  if (action === "plus") {
    item.quantity++;
  } else if (action === "minus") {
    item.quantity--;

    if (item.quantity <= 0) {
      cart.delete(id);
    }
  } else if (action === "remove") {
    cart.delete(id);
  }

  renderCart();
});

// Pencarian menu
document.getElementById("searchMenu").addEventListener("input", filterMenu);

// Filter kategori
document.querySelectorAll(".category-btn").forEach((button) => {
  button.addEventListener("click", () => {
    document.querySelectorAll(".category-btn").forEach((btn) => {
      btn.classList.remove("active");
    });

    button.classList.add("active");
    activeCategory = button.dataset.category;

    filterMenu();
  });
});

function filterMenu() {
  const keyword = document.getElementById("searchMenu").value.toLowerCase();

  let visible = 0;

  document.querySelectorAll(".menu-card").forEach((card) => {
    const name = card.dataset.name.toLowerCase();
    const category = card.dataset.category;

    const matchName = name.includes(keyword);
    const matchCategory =
      activeCategory === "all" || category === activeCategory;

    const show = matchName && matchCategory;

    card.style.display = show ? "" : "none";

    if (show) visible++;
  });

  document.getElementById("emptyMenu").style.display =
    visible === 0 ? "block" : "none";
}

// Tanggal
document.getElementById("currentDate").textContent = new Intl.DateTimeFormat(
  "id-ID",
  {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  },
).format(new Date());

// Checkout sementara
// MODUL PEMBAYARAN
const paymentModal = document.getElementById("paymentModal");
const paymentTotal = document.getElementById("paymentTotal");
const paymentMethod = document.getElementById("paymentMethod");
const cashPayment = document.getElementById("cashPayment");
const cashReceived = document.getElementById("cashReceived");
const changeAmount = document.getElementById("changeAmount");
const paymentError = document.getElementById("paymentError");
const confirmPayment = document.getElementById("confirmPayment");

function getCartTotal() {
  return [...cart.values()].reduce(
    (sum, item) => sum + item.price * item.quantity,
    0,
  );
}

function updateChange() {
  const total = getCartTotal();
  const received = Number(cashReceived.value) || 0;
  const change = Math.max(0, received - total);

  changeAmount.textContent = rupiah(change);
}

function openPayment() {
  if (cart.size === 0) return;

  paymentTotal.textContent = rupiah(getCartTotal());
  paymentError.hidden = true;
  cashReceived.value = "";
  paymentMethod.value = "tunai";

  cashPayment.hidden = false;
  paymentModal.hidden = false;

  updateChange();
}

function closePayment() {
  paymentModal.hidden = true;
}

checkoutButton.addEventListener("click", openPayment);

document.getElementById("closePayment").addEventListener("click", closePayment);

document
  .getElementById("cancelPayment")
  .addEventListener("click", closePayment);

paymentMethod.addEventListener("change", () => {
  const isCash = paymentMethod.value === "tunai";

  cashPayment.hidden = !isCash;

  if (!isCash) {
    cashReceived.value = "";
    changeAmount.textContent = rupiah(0);
  }
});

cashReceived.addEventListener("input", updateChange);

confirmPayment.addEventListener("click", async () => {
  const customer = document.getElementById("customerName").value.trim();
  const orderType = document.getElementById("orderType").value;
  const method = paymentMethod.value;
  const total = getCartTotal();
  const received = method === "tunai" ? Number(cashReceived.value) : total;

  paymentError.hidden = true;

  if (customer.length > 100) {
    paymentError.textContent = "Nama pelanggan maksimal 100 karakter.";
    paymentError.hidden = false;
    return;
  }

  if (!["dine-in", "take-away"].includes(orderType)) {
    paymentError.textContent = "Jenis pesanan tidak valid.";
    paymentError.hidden = false;
    return;
  }

  if (!["tunai", "QRIS", "debit"].includes(method)) {
    paymentError.textContent = "Metode pembayaran tidak valid.";
    paymentError.hidden = false;
    return;
  }

  if (!Number.isSafeInteger(received) || received < 0) {
    paymentError.textContent = "Nominal pembayaran tidak valid.";
    paymentError.hidden = false;
    return;
  }

  if (method === "tunai" && received < total) {
    paymentError.textContent = "Uang yang diterima masih kurang.";
    paymentError.hidden = false;
    return;
  }

  const items = [...cart.values()].map((item) => ({
    id_menu: item.id,
    jumlah: item.quantity,
  }));

  confirmPayment.disabled = true;
  confirmPayment.textContent = "Memproses...";

  try {
    const response = await fetch("/SIMCAKASIR/modules/proses_transaksi.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": window.SIMCA_CSRF_TOKEN,
      },
      body: JSON.stringify({
        nama_pelanggan: customer,
        jenis_pesanan: orderType,
        metode_pembayaran: method,
        uang_diterima: received,
        items: items,
      }),
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.message || "Transaksi gagal diproses.");
    }

    // Buka halaman struk
    if (result.id_transaksi) {
      window.location.href =
        "/SIMCAKASIR/modules/struk.php?id=" + result.id_transaksi;
    } else {
      throw new Error("ID transaksi tidak ditemukan.");
    }
  } catch (error) {
    paymentError.textContent = error.message;
    paymentError.hidden = false;
  } finally {
    confirmPayment.disabled = false;
    confirmPayment.textContent = "Konfirmasi Pembayaran";
  }
  renderCart();
  closePayment();
});
