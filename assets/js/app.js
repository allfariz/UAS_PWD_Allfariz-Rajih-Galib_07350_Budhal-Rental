// JavaScript untuk semua halaman. Tiap bagian mengecek dulu apakah elemennya ada,
// karena satu file ini dipakai bersama oleh banyak halaman.
 
const rupiah = (angka) => 'Rp' + angka.toLocaleString('id-ID');
 
// Ubah Date menjadi teks YYYY-MM-DD memakai tanggal setempat.
const keTeks = (d) =>
    d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
 
// ---------- Menu di layar kecil ----------
const tombolMenu = document.querySelector('.tombol-menu');
tombolMenu.addEventListener('click', () => {
    const terbuka = document.getElementById('menu-utama').classList.toggle('terbuka');
    tombolMenu.setAttribute('aria-expanded', terbuka);
});
 
// ---------- Tanggal kembali tidak boleh sebelum tanggal ambil ----------
document.querySelectorAll('form[data-rentang]').forEach((form) => {
    const { mulai, selesai } = form.elements;
    const samakan = () => {
        if (!mulai.value) return;
        selesai.min = mulai.value;
        if (!selesai.value || selesai.value < mulai.value) selesai.value = mulai.value;
    };
    mulai.addEventListener('change', samakan);
    samakan();
});
 
// ---------- Saran "Apakah maksud kamu" ----------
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
        // Bandingkan dengan kata utuh dan dengan awalannya, karena orang sering belum selesai mengetik.
        const terdekat = Math.min(...nama.split(' ').map((n) => Math.min(jarak(k, n), jarak(k, n.slice(0, k.length)))));
        if (terdekat > Math.max(1, Math.floor(k.length / 3))) return Infinity;
        total += terdekat;
    }
    return total;
}
 
// ---------- Saring dan urutkan daftar mobil ----------
const saring = document.getElementById('saring');
if (saring) {
    const daftar = document.getElementById('daftar-mobil');
    const kartu = [...daftar.children];
    const nilai = (id) => document.getElementById(id).value;
 
    // Membuat tombol berisi paling banyak 3 nama yang mirip. Hasilnya true kalau ada yang bisa disarankan.
    const tampilkanSaran = (ketikan, tipe, transmisi) => {
        if (ketikan.length < 2) return false; // satu huruf terlalu pendek untuk ditebak
        const mirip = kartu
            .filter((k) => (tipe === '' || k.dataset.tipe === tipe) && (transmisi === '' || k.dataset.transmisi === transmisi))
            .map((k) => ({ nama: k.querySelector('h3').textContent, selisih: selisihNama(ketikan, k.dataset.nama) }))
            .filter((m) => m.selisih < Infinity)
            .sort((a, b) => a.selisih - b.selisih)
            .slice(0, 3);
 
        document.getElementById('saran-teks').textContent = `Tidak ada mobil bernama "${ketikan}". Apakah maksud kamu:`;
        document.getElementById('saran-pilihan').replaceChildren(
            ...mirip.map((m) => {
                const tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.className = 'tombol tombol-garis tombol-kecil';
                tombol.textContent = m.nama;
                tombol.addEventListener('click', () => {
                    document.getElementById('saring-nama').value = m.nama;
                    terapkan();
                });
                return tombol;
            })
        );
        return mirip.length > 0;
    };
 
    const terapkan = () => {
        const nama = nilai('saring-nama').trim().toLowerCase();
        const tipe = nilai('saring-tipe');
        const transmisi = nilai('saring-transmisi');
        let jumlah = 0;
 
        kartu.forEach((k) => {
            const cocok =
                k.dataset.nama.includes(nama) &&
                (tipe === '' || k.dataset.tipe === tipe) &&
                (transmisi === '' || k.dataset.transmisi === transmisi);
            k.hidden = !cocok;
            if (cocok) jumlah++;
        });
 
        const arah = nilai('saring-urut') === 'murah' ? 1 : -1;
        kartu.sort((a, b) => (a.dataset.harga - b.dataset.harga) * arah);
        daftar.append(...kartu); // append memindahkan kartu yang sudah ada ke urutan baru
 
        document.getElementById('jumlah-mobil').textContent = jumlah + ' mobil';
        const adaSaran = jumlah === 0 && tampilkanSaran(nama, tipe, transmisi);
        document.getElementById('saran').hidden = !adaSaran;
        document.getElementById('tidak-ada').hidden = jumlah > 0 || adaSaran;
    };
    saring.addEventListener('input', terapkan);
    terapkan();
}
 
// ---------- Halaman detail: kalender dan hitung total ----------
const kalender = document.getElementById('kalender');
if (kalender) {
    const form = document.getElementById('form-hitung');
    const hasil = document.getElementById('hasil-hitung');
    const terisi = JSON.parse(kalender.dataset.terisi); // [{mulai, selesai}, ...] dari PHP
    const hariIni = kalender.dataset.hariIni;
    const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
 
    let [tahun, bulan] = (form.elements.mulai.value || hariIni).split('-').map(Number); // bulan: 1 sampai 12
 
    const gambarKalender = () => {
        const mulai = form.elements.mulai.value;
        const selesai = form.elements.selesai.value;
        const jumlahHari = new Date(tahun, bulan, 0).getDate();
        const geser = (new Date(tahun, bulan - 1, 1).getDay() + 6) % 7; // supaya minggu dimulai hari Senin
 
        let isi = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map((h) => `<b>${h}</b>`).join('');
        for (let t = 1; t <= jumlahHari; t++) {
            const tgl = keTeks(new Date(tahun, bulan - 1, t));
            // Format YYYY-MM-DD bisa dibandingkan langsung sebagai teks.
            const penuh = terisi.some((p) => tgl >= p.mulai && tgl <= p.selesai);
            let kelas = '';
            if (tgl < hariIni) kelas = 'lewat';
            else if (penuh) kelas = 'terisi';
            else if (mulai && tgl >= mulai && tgl <= selesai) kelas = 'dipilih';
            const posisi = t === 1 ? ` style="grid-column-start:${geser + 1}"` : '';
            isi += `<span class="${kelas}"${posisi}${penuh ? ' title="Sudah dipesan"' : ''}>${t}</span>`;
        }
        document.getElementById('kalender-hari').innerHTML = isi;
        document.getElementById('kalender-judul').textContent = namaBulan[bulan - 1] + ' ' + tahun;
        document.getElementById('bulan-lalu').disabled = `${tahun}-${String(bulan).padStart(2, '0')}` <= hariIni.slice(0, 7);
    };
 
    const pindahBulan = (langkah) => {
        const d = new Date(tahun, bulan - 1 + langkah, 1);
        tahun = d.getFullYear();
        bulan = d.getMonth() + 1;
        gambarKalender();
    };
 
    const hitung = () => {
        const mulai = form.elements.mulai.value;
        const selesai = form.elements.selesai.value;
        if (!mulai || !selesai) return;
 
        const lama = Math.round((new Date(selesai) - new Date(mulai)) / 86400000) + 1; // 86.400.000 ms = 1 hari
        const bentrok = terisi.some((p) => mulai <= p.selesai && selesai >= p.mulai);
        const harga = Number(form.dataset.harga) + (form.elements.sopir.checked ? Number(form.dataset.sopir) : 0);
 
        let salah = '';
        if (bentrok) salah = 'Tanggal itu bentrok dengan pesanan lain. Lihat kalender untuk hari yang kosong.';
        else if (lama > Number(form.dataset.maks)) salah = `Lama sewa paling banyak ${form.dataset.maks} hari.`;
 
        hasil.classList.toggle('salah', salah !== '');
        hasil.textContent = salah || `${rupiah(harga)} x ${lama} hari = ${rupiah(harga * lama)}`;
        form.querySelector('button').disabled = salah !== '';
    };
 
    document.getElementById('bulan-lalu').addEventListener('click', () => pindahBulan(-1));
    document.getElementById('bulan-depan').addEventListener('click', () => pindahBulan(1));
    form.addEventListener('change', (kejadian) => {
        if (kejadian.target.name === 'mulai' && kejadian.target.value) {
            [tahun, bulan] = kejadian.target.value.split('-').map(Number);
        }
        gambarKalender();
        hitung();
    });
    gambarKalender();
    hitung();
}
 
// ---------- Tanya dulu sebelum menghapus atau membatalkan ----------
document.querySelectorAll('form[data-tanya]').forEach((form) => {
    form.addEventListener('submit', (kejadian) => {
        if (!confirm(form.dataset.tanya)) kejadian.preventDefault();
    });
});
 
// ---------- Cek ukuran dan pratinjau gambar sebelum diunggah ----------
document.querySelectorAll('input[type=file]').forEach((input) => {
    const pratinjau = document.getElementById('pratinjau');
    input.addEventListener('change', () => {
        const file = input.files[0];
        const terlaluBesar = file && file.size > 2 * 1024 * 1024;
        input.setCustomValidity(terlaluBesar ? 'Ukuran gambar paling besar 2 MB.' : '');
        input.reportValidity();
        pratinjau.hidden = !file || terlaluBesar;
        if (!pratinjau.hidden) pratinjau.src = URL.createObjectURL(file);
    });
});
 
// ---------- Tombol cetak ----------
document.querySelectorAll('[data-cetak]').forEach((tombol) => tombol.addEventListener('click', () => print()));
 