document.addEventListener("DOMContentLoaded", () => {

  // ==========================================================================
  // KONFIGURASI JAM BOOKING — ubah di sini jika jam operasional berubah
  // ==========================================================================
  const TIME_CONFIG = {
    startHour: 10,        // Jam mulai (10:00)
    endHour: 22,          // Jam akhir eksklusif (stop di 21:55)
    intervalMinutes: 5,   // Kelipatan menit
  };

  // ==========================================================================
  // 1. GENERATE OPSI DROPDOWN SECARA DINAMIS
  // ==========================================================================
  const selectTime = document.getElementById("selectTime");

  if (selectTime) {
    const { startHour, endHour, intervalMinutes } = TIME_CONFIG;

    for (let mins = startHour * 60; mins < endHour * 60; mins += intervalMinutes) {
      const h = String(Math.floor(mins / 60)).padStart(2, "0");
      const m = String(mins % 60).padStart(2, "0");
      const opt = document.createElement("option");
      opt.value = `${h}:${m}`;
      opt.textContent = `${h}:${m} WIB`;
      selectTime.appendChild(opt);
    }
  }

  // ==========================================================================
  // 2. ELEMEN & STATE
  // ==========================================================================
  const elements = {
    paketCards: document.querySelectorAll(".paket-card"),
    inputDate:  document.getElementById("inputDate"),
    sumDate:    document.getElementById("sumDate"),
    sumTime:    document.getElementById("sumTime"),
    sumPaket:   document.getElementById("sumPaket"),
    sumDuration:document.getElementById("sumDuration"),
    sumPlayers: document.getElementById("sumPlayers"),
    sumTotal:   document.getElementById("sumTotal"),
    confirmBtn: document.querySelector(".confirm-btn"),
    formBooking:document.getElementById("formBooking"),
  };

  let booking = {
    time: "", packageId: "", packageName: "",
    duration: "", price: 0, players: "",
  };

  // ==========================================================================
  // 3. FORMAT RUPIAH
  // ==========================================================================
  const formatRupiah = (n) =>
    new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", minimumFractionDigits: 0 }).format(n);

  // ==========================================================================
  // 4. SINKRONISASI RINGKASAN & HIDDEN INPUTS
  // ==========================================================================
  const sync = () => {
    if (elements.sumDate)     elements.sumDate.textContent     = elements.inputDate?.value || "-";
    if (elements.sumTime)     elements.sumTime.textContent     = booking.time || "-";
    if (elements.sumPaket)    elements.sumPaket.textContent    = booking.packageName || "-";
    if (elements.sumDuration) elements.sumDuration.textContent = booking.duration || "-";
    if (elements.sumPlayers)  elements.sumPlayers.textContent  = booking.players ? `${booking.players} Orang` : "-";
    if (elements.sumTotal)    elements.sumTotal.textContent    = formatRupiah(booking.price);

    const set = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
    set("hiddenPaketId",    booking.packageId);
    set("hiddenTanggal",    elements.inputDate?.value || "");
    set("hiddenJam",        booking.time);
    set("hiddenJumlahOrang",booking.players);
    set("hiddenTotalHarga", booking.price);
  };

  // ==========================================================================
  // 5. EVENT: DROPDOWN JAM
  // ==========================================================================
  if (selectTime) {
    selectTime.addEventListener("change", () => {
      booking.time = selectTime.value;
      sync();
    });
  }

  // ==========================================================================
  // 6. EVENT: PILIH PAKET
  // ==========================================================================
  elements.paketCards.forEach((card) => {
    card.addEventListener("click", () => {
      elements.paketCards.forEach((c) => c.classList.remove("active"));
      card.classList.add("active");
      booking.packageId   = card.dataset.id;
      booking.packageName = card.dataset.name;
      booking.duration    = card.dataset.duration;
      booking.price       = parseInt(card.dataset.price) || 0;
      booking.players     = card.dataset.players;
      sync();
    });
  });

  // ==========================================================================
  // 7. EVENT: UBAH TANGGAL
  // ==========================================================================
  if (elements.inputDate) {
    elements.inputDate.addEventListener("change", sync);
  }

  // ==========================================================================
  // 8. EVENT: SUBMIT VIA FETCH
  // ==========================================================================
  if (elements.formBooking) {
    elements.formBooking.addEventListener("submit", (e) => {
      e.preventDefault();

      if (!booking.time || !booking.packageId) {
        alert("Harap pilih Jam dan Paket terlebih dahulu!");
        return;
      }

      elements.confirmBtn.disabled = true;
      elements.confirmBtn.textContent = "Memproses...";

      const fd = new FormData();
      fd.append("tanggal_booking", elements.inputDate.value);
      fd.append("jam_booking",     booking.time);
      fd.append("paket_id",        booking.packageId);
      fd.append("jumlah_orang",    booking.players);
      fd.append("total_harga",     booking.price);

      fetch("proses_booking.php", { method: "POST", body: fd })
        .then((r) => r.text())
        .then((result) => {
          const id = result.trim().replace(/\D/g, "");
          if (id) {
            alert("🎉 Booking Berhasil! Silakan lakukan pembayaran.");
            window.location.href = "../pembayaran/pembayaran.php?id=" + id;
          } else if (result.includes("error_session")) {
            alert("Sesi Anda telah berakhir. Silakan login kembali.");
            window.location.href = "../login.php";
          } else {
            alert("Gagal menyimpan booking.\nRespon: " + result.trim());
            elements.confirmBtn.disabled = false;
            elements.confirmBtn.textContent = "Konfirmasi Booking";
          }
        })
        .catch(() => {
          alert("Koneksi ke server bermasalah. Coba lagi.");
          elements.confirmBtn.disabled = false;
          elements.confirmBtn.textContent = "Konfirmasi Booking";
        });
    });
  }

  // ==========================================================================
  // 9. LOGOUT HANDLER
  // ==========================================================================
  const logoutBtn = document.querySelector(".logout-btn");
  if (logoutBtn) {
    logoutBtn.removeAttribute("onclick");
    logoutBtn.addEventListener("click", (e) => {
      e.preventDefault();
      if (confirm("Apakah Anda yakin ingin keluar?")) {
        window.location.href = "../logout.php";
      }
    });
  }

  // Inisialisasi ringkasan awal
  sync();
});