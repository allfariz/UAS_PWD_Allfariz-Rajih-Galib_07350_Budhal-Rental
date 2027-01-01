// Menggeser gambar di belakang kotak "Mau budhal kapan?" setiap beberapa detik.
const JEDA = 5000; // 5000 milidetik = 5 detik

const slide = [...document.querySelectorAll('#slider .slide')];
const wadahTitik = document.getElementById('slider-titik');
const kurangiGerakan = matchMedia('(prefers-reduced-motion: reduce)').matches;
let sekarang = 0;
let pengatur; // id dari setInterval

function tampilkan(tujuan) {
    if (tujuan === sekarang) return;
    const lama = slide[sekarang];
    const baru = slide[tujuan];

    slide.forEach((s) => s.classList.remove('keluar')); // gambar yang tadi keluar kembali menunggu di kanan
    void baru.offsetWidth; // paksa browser menerapkan posisi itu dulu sebelum animasi dimulai
    lama.classList.replace('aktif', 'keluar');
    baru.classList.add('aktif');

    sekarang = tujuan;
    tandaiTitik();
}

function tandaiTitik() {
    [...wadahTitik.children].forEach((titik, i) => {
        if (i === sekarang) titik.setAttribute('aria-current', 'true');
        else titik.removeAttribute('aria-current');
    });
}

function mulaiHitung() {
    clearInterval(pengatur);
    // Pengunjung yang mengatur perangkatnya "kurangi gerakan" memindah gambar lewat titik saja.
    if (kurangiGerakan) return;
    pengatur = setInterval(() => tampilkan((sekarang + 1) % slide.length), JEDA); // setelah gambar terakhir, kembali ke 0
}

// Kalau gambarnya cuma satu, tidak ada yang perlu digeser.
if (slide.length > 1) {
    slide.forEach((_, i) => {
        const titik = document.createElement('button');
        titik.type = 'button';
        titik.setAttribute('aria-label', `Tampilkan gambar ${i + 1}`);
        titik.addEventListener('click', () => {
            tampilkan(i);
            mulaiHitung(); // hitungan 5 detik diulang supaya gambar yang dipilih tidak langsung berganti
        });
        wadahTitik.append(titik);
    });
    tandaiTitik();
    mulaiHitung();
}
