// Pencarian di halaman daftar mobil: menyaring kartu dan menampilkan panel saran di bawah kotak cari.
// Isi panel tergantung keadaan:
//   1. kotak kosong      -> terakhir dicari + yang sering dipesan
//   2. ada yang cocok    -> mobil, tipe, dan bantuan
//   3. salah ketik       -> "Maksud kamu: ...?" + mobil yang mirip
//   4. tidak ada sama sekali -> saran lain + tombol hubungi kami
 
const wadah = document.getElementById('pencarian');
const kotak = document.getElementById('cari-kotak');
const input = document.getElementById('saring-nama');
const panel = document.getElementById('panel-cari');
const pilihTipe = document.getElementById('saring-tipe');
const pilihTransmisi = document.getElementById('saring-transmisi');
const pilihUrut = document.getElementById('saring-urut');
const daftar = document.getElementById('daftar-mobil');
 
const kartu = [...daftar.children];
const artikel = JSON.parse(wadah.dataset.artikel);
const populer = JSON.parse(wadah.dataset.populer).filter((nama) => kartu.some((k) => namaMobil(k) === nama));
 
function namaMobil(k) {
    return k.querySelector('h3').textContent;
}
 
// ---------- Mencocokkan ketikan ----------
 
// Jarak Levenshtein: berapa huruf yang harus diganti, ditambah, atau dihapus
// supaya kata a menjadi kata b. Contoh: "aq" ke "ag" = 1.
function jarak(a, b) {
    let baris = [...Array(b.length + 1).keys()]; // baris pertama: 0, 1, 2, ...
    for (let i = 1; i <= a.length; i++) {
        const baru = [i];
        for (let j = 1; j <= b.length; j++) {
            const ganti = baris[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1);
            baru[j] = Math.min(ganti, baris[j] + 1, baru[j - 1] + 1);
        }
        baris = baru;
    }
    return baris[b.length];
}
 
// Seberapa jauh ketikan dari sebuah nama mobil. Hasil Infinity berarti tidak mirip.
function selisihNama(ketikan, nama) {
    let total = 0;
    for (const k of ketikan.split(/\s+/)) {
        // Dibandingkan dengan kata utuh dan awalannya, karena orang sering belum selesai mengetik.
        const terdekat = Math.min(...nama.split(' ').map((n) => Math.min(jarak(k, n), jarak(k, n.slice(0, k.length)))));
        if (terdekat > Math.max(1, Math.floor(k.length / 3))) return Infinity;
        total += terdekat;
    }
    return total;
}
 
const cocok = (k, ketikan) => k.dataset.nama.includes(ketikan) || k.dataset.tipe.toLowerCase().includes(ketikan);
 
// Paling banyak 3 kartu yang mirip, yang paling mirip di urutan pertama.
function cariMirip(pilihan, ketikan) {
    if (ketikan.length < 2) return []; // satu huruf terlalu pendek untuk ditebak
    return pilihan
        .map((k) => ({ k, selisih: selisihNama(ketikan, k.dataset.nama) }))
        .filter((m) => m.selisih < Infinity)
        .sort((a, b) => a.selisih - b.selisih)
        .slice(0, 3)
        .map((m) => m.k);
}
 
const ketikanSekarang = () => input.value.trim().toLowerCase();
 
// ---------- Menyaring kartu di halaman ----------
function saringKartu() {
    const ketikan = ketikanSekarang();
    const lolos = kartu.filter(
        (k) =>
            (pilihTipe.value === '' || k.dataset.tipe === pilihTipe.value) &&
            (pilihTransmisi.value === '' || k.dataset.transmisi === pilihTransmisi.value)
    );
    let tampil = lolos.filter((k) => cocok(k, ketikan));
    const pas = tampil.length > 0;
    if (!pas) tampil = cariMirip(lolos, ketikan);
 
    kartu.forEach((k) => (k.hidden = !tampil.includes(k)));
    const arah = pilihUrut.value === 'murah' ? 1 : -1;
    kartu.sort((a, b) => (a.dataset.harga - b.dataset.harga) * arah);
    daftar.append(...kartu); // append memindahkan kartu yang sudah ada ke urutan baru
 
    document.getElementById('jumlah-mobil').textContent = tampil.length + (pas || tampil.length === 0 ? ' mobil' : ' mobil yang mirip');
    document.getElementById('tidak-ada').hidden = tampil.length > 0;
}
 
// ---------- Riwayat pencarian, disimpan di browser pengunjung ----------
const KUNCI = 'budhal-terakhir-dicari';
 
function bacaRiwayat() {
    try {
        return JSON.parse(localStorage.getItem(KUNCI)) ?? [];
    } catch {
        return []; // penyimpanan dimatikan atau isinya rusak
    }
}
 
function simpanRiwayat(isi) {
    try {
        localStorage.setItem(KUNCI, JSON.stringify(isi.slice(0, 4)));
    } catch {
        // Tanpa riwayat pun pencarian tetap berjalan.
    }
}
 
function catat(teks) {
    if (teks !== '') simpanRiwayat([teks, ...bacaRiwayat().filter((r) => r.toLowerCase() !== teks.toLowerCase())]);
}
 
// ---------- Potongan isi panel ----------
 
// Membuat elemen. Teks selalu lewat textContent, jadi ketikan pengunjung tidak bisa menjadi HTML.
function buat(tag, kelas = '', teks = '') {
    const el = document.createElement(tag);
    el.className = kelas;
    el.textContent = teks;
    return el;
}
 
function tombol(kelas, teks, saatKlik) {
    const t = buat('button', kelas, teks);
    t.type = 'button';
    t.addEventListener('click', saatKlik);
    return t;
}
 
function kelompok(judul, ...isi) {
    const el = buat('div', 'cari-kelompok');
    el.append(buat('p', 'cari-judul', judul), ...isi);
    return el;
}
 
function deretChip(nama, saatKlik) {
    const deret = buat('div', 'cari-deret');
    deret.append(...nama.map((n) => tombol('chip', n, () => saatKlik(n))));
    return deret;
}
 
// Nama mobil dengan bagian yang sudah diketik ditebalkan.
function namaTebal(nama, ketikan) {
    const el = buat('span', 'cari-nama');
    const mulai = ketikan === '' ? -1 : nama.toLowerCase().indexOf(ketikan);
    if (mulai < 0) {
        el.textContent = nama;
    } else {
        el.append(nama.slice(0, mulai), buat('strong', '', nama.slice(mulai, mulai + ketikan.length)), nama.slice(mulai + ketikan.length));
    }
    return el;
}
 
function barisMobil(k, ketikan) {
    const baris = buat('a', 'cari-mobil');
    baris.href = k.querySelector('a').href;
    baris.addEventListener('click', () => catat(namaMobil(k)));
    const gambar = buat('span', 'cari-gambar');
    gambar.append(k.querySelector('.kartu-gambar').firstElementChild.cloneNode(true));
    const teks = buat('span');
    teks.append(namaTebal(namaMobil(k), ketikan), buat('span', 'cari-harga', k.querySelector('.harga').textContent));
    baris.append(gambar, teks);
    return baris;
}
 
function barisArtikel(ketikan) {
    const cocokArtikel = artikel.filter((a) => (a.judul + ' ' + a.isi).toLowerCase().includes(ketikan));
    return (cocokArtikel.length > 0 ? cocokArtikel : artikel).slice(0, 1).map((a) => {
        const el = buat('a', 'cari-bantuan', a.judul);
        el.href = 'artikel.php?id=' + a.id;
        return el;
    });
}
 
// ---------- Empat keadaan panel ----------
function isiKosong() {
    const isi = [];
    const riwayat = bacaRiwayat();
    if (riwayat.length > 0) {
        const baris = riwayat.map((r) => {
            const el = buat('div', 'cari-riwayat');
            const hapus = tombol('cari-hapus', '×', () => {
                simpanRiwayat(bacaRiwayat().filter((x) => x !== r));
                input.focus();
                tampilkanPanel();
            });
            hapus.setAttribute('aria-label', `Hapus ${r} dari riwayat`);
            el.append(tombol('cari-ulang', r, () => cariNama(r)), hapus);
            return el;
        });
        isi.push(kelompok('Terakhir dicari', ...baris));
    }
    if (populer.length > 0) isi.push(kelompok('Sering dipesan', deretChip(populer, cariNama)));
    return isi;
}
 
function isiHasil(hasil, ketikan) {
    const isi = [kelompok('Mobil', ...hasil.slice(0, 4).map((k) => barisMobil(k, ketikan)))];
    const tipe = [...new Set(hasil.map((k) => k.dataset.tipe))].slice(0, 4);
    isi.push(kelompok('Tipe', deretChip(tipe, cariTipe)));
    if (artikel.length > 0) isi.push(kelompok('Bantuan', ...barisArtikel(ketikan)));
    return isi;
}
 
function isiMirip(mirip) {
    const nama = namaMobil(mirip[0]);
    const tanya = tombol('cari-maksud', 'Maksud kamu: ', () => cariNama(nama));
    tanya.append(buat('strong', '', nama), '?');
    const baris = buat('div', 'cari-kelompok');
    baris.append(...mirip.map((k) => barisMobil(k, '')));
    return [tanya, baris];
}
 
function isiBuntu() {
    const el = buat('div', 'cari-buntu');
    const saran = populer.length > 0 ? populer : kartu.slice(0, 3).map(namaMobil);
    const kontak = buat('a', 'tombol tombol-kecil', 'Hubungi kami');
    kontak.href = 'kontak.php';
    el.append(buat('p', '', 'Belum ada yang cocok. Coba ini:'), deretChip(saran, cariNama), kontak);
    return [el];
}
 
function tampilkanPanel() {
    const ketikan = ketikanSekarang();
    const hasil = kartu.filter((k) => cocok(k, ketikan));
    const mirip = hasil.length === 0 ? cariMirip(kartu, ketikan) : [];
 
    let isi;
    if (ketikan === '') isi = isiKosong();
    else if (hasil.length > 0) isi = isiHasil(hasil, ketikan);
    else if (mirip.length > 0) isi = isiMirip(mirip);
    else isi = isiBuntu();
 
    panel.replaceChildren(...isi);
    panel.hidden = isi.length === 0;
    input.setAttribute('aria-expanded', !panel.hidden);
}
 
function tutupPanel() {
    panel.hidden = true;
    input.setAttribute('aria-expanded', false);
}
 
// ---------- Yang terjadi saat saran dipilih ----------
function cariNama(nama) {
    input.value = nama;
    pilihTipe.value = '';
    pilihTransmisi.value = '';
    catat(nama);
    saringKartu();
    tutupPanel();
}
 
function cariTipe(tipe) {
    input.value = '';
    pilihTipe.value = tipe;
    pilihTransmisi.value = '';
    saringKartu();
    tutupPanel();
}
 
// ---------- Kejadian ----------
wadah.addEventListener('input', saringKartu);
input.addEventListener('input', tampilkanPanel);
input.addEventListener('focus', tampilkanPanel);
input.addEventListener('click', tampilkanPanel);
 
kotak.addEventListener('keydown', (kejadian) => {
    if (kejadian.key === 'Escape') {
        tutupPanel();
    } else if (kejadian.key === 'Enter' && kejadian.target === input) {
        catat(input.value.trim());
        tutupPanel();
    } else if ((kejadian.key === 'ArrowDown' || kejadian.key === 'ArrowUp') && !panel.hidden) {
        // Panah atas dan bawah berpindah antara kotak cari dan pilihan di panel.
        kejadian.preventDefault();
        const urutan = [input, ...panel.querySelectorAll('a, button')];
        const tujuan = urutan.indexOf(document.activeElement) + (kejadian.key === 'ArrowDown' ? 1 : -1);
        urutan[Math.max(0, Math.min(tujuan, urutan.length - 1))].focus();
    }
});
 
// Panel ditutup kalau pengunjung mengeklik atau berpindah ke luar kotak cari.
// composedPath dipakai karena tombol yang diklik bisa sudah hilang dari panel.
for (const jenis of ['pointerdown', 'focusin']) {
    document.addEventListener(jenis, (kejadian) => {
        if (!kejadian.composedPath().includes(kotak)) tutupPanel();
    });
}
 
saringKartu();
 