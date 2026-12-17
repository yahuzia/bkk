@php
    $jenis = $mou['jenis'] ?? 'bkk';
    $isPkl = $jenis === 'pkl';
    $isLpk = $jenis === 'lpk';
    $schoolName = config('school.name');
    $bkkName = config('school.short_name');
@endphp

<div style="text-align: center; margin-bottom: 14px;">
    <div style="font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px;">
        {{ $mou['judul_dokumen'] }}
    </div>
    <div style="font-size: 11px; font-weight: bold; text-transform: uppercase; margin-top: 2px;">
        ANTARA {{ strtoupper($schoolName) }} DENGAN {{ strtoupper($mou['pihak_kedua_perusahaan']) }}
    </div>
    <div style="font-size: 10.5px; font-weight: bold; margin-top: 3px;">
        TENTANG<br>{{ $mou['subjudul_dokumen'] }}
    </div>
    <div style="font-size: 10px; margin-top: 4px;">
        Nomor: <strong>{{ $mou['nomor_mou'] }}</strong>
    </div>
</div>

<p style="text-align: justify; margin-bottom: 10px;">
    Pada hari ini, <strong>{{ $mou['hari_ttd'] }}</strong> tanggal <strong>{{ $mou['tanggal_ttd_label'] }}</strong>,
    bertempat di <strong>{{ $mou['tempat_ttd'] }}</strong>, kami yang bertanda tangan di bawah ini:
</p>

<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
    <tr>
        <td style="width: 24px; vertical-align: top; font-weight: bold;">1.</td>
        <td style="width: 155px; vertical-align: top;">Nama / Jabatan</td>
        <td style="width: 10px; vertical-align: top;">:</td>
        <td style="vertical-align: top;">
            <strong>{{ $mou['pihak_pertama_nama'] }}</strong> ({{ $mou['pihak_pertama_jabatan'] }})
            @if(!empty($mou['pihak_pertama_nip'])) &mdash; NIP/NUPTK: {{ $mou['pihak_pertama_nip'] }} @endif
        </td>
    </tr>
    <tr>
        <td></td>
        <td style="vertical-align: top;">Instansi</td>
        <td style="vertical-align: top;">:</td>
        <td style="vertical-align: top;">
            <strong>{{ $schoolName }}</strong> @if(!$isPkl) (melalui <strong>{{ $bkkName }}</strong>) @endif,
            beralamat di {{ config('school.address') }}.
        </td>
    </tr>
    <tr>
        <td></td>
        <td colspan="3" style="padding-bottom: 6px;">
            Dalam hal ini bertindak untuk dan atas nama <strong>{{ $schoolName }}</strong>, selanjutnya disebut sebagai <strong>PIHAK PERTAMA</strong>.
        </td>
    </tr>
    <tr>
        <td style="vertical-align: top; font-weight: bold;">2.</td>
        <td style="vertical-align: top;">Nama / Jabatan</td>
        <td style="vertical-align: top;">:</td>
        <td style="vertical-align: top;">
            <strong>{{ $mou['pihak_kedua_nama'] }}</strong> ({{ $mou['pihak_kedua_jabatan'] }})
        </td>
    </tr>
    <tr>
        <td></td>
        <td style="vertical-align: top;">Perusahaan / Industri</td>
        <td style="vertical-align: top;">:</td>
        <td style="vertical-align: top;">
            <strong>{{ $mou['pihak_kedua_perusahaan'] }}</strong>
            @if(!empty($mou['pihak_kedua_nib'])) (NIB: {{ $mou['pihak_kedua_nib'] }}) @endif
            @if($isLpk && !empty($mou['pihak_kedua_izin_lpk'])) (Izin LPK/SO: {{ $mou['pihak_kedua_izin_lpk'] }}) @endif
            &mdash; Bidang Usaha: {{ $mou['pihak_kedua_bidang'] }}, beralamat di {{ $mou['pihak_kedua_alamat'] }}.
        </td>
    </tr>
    <tr>
        <td></td>
        <td colspan="3">
            Dalam hal ini bertindak untuk dan atas nama <strong>{{ $mou['pihak_kedua_perusahaan'] }}</strong>, selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.
        </td>
    </tr>
</table>

<p style="text-align: justify; margin-bottom: 10px;">
    <strong>PIHAK PERTAMA</strong> dan <strong>PIHAK KEDUA</strong> (secara bersama-sama disebut <strong>PARA PIHAK</strong>) sepakat untuk mengadakan Nota Kesepahaman Kerja Sama dengan ketentuan sebagai berikut:
</p>

@if($isPkl)
    {{-- ==================== KLAUSUL MOU PKL ==================== --}}
    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 1<br>MAKSUD DAN TUJUAN</div>
    <p style="text-align: justify; margin-bottom: 8px;">
        Nota Kesepahaman ini dimaksudkan sebagai landasan kerja sama penyelenggaraan <strong>Praktik Kerja Lapangan (PKL)</strong> bagi peserta didik {{ $schoolName }}
        pada kompetensi keahlian <strong>{{ $mou['kompetensi_keahlian'] }}</strong> guna membentuk kompetensi teknis, budaya kerja industri, disiplin, dan kesiapan memasuki dunia kerja.
    </p>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 2<br>RUANG LINGKUP KERJA SAMA</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Penempatan dan pelaksanaan Praktik Kerja Lapangan (PKL) siswa {{ $schoolName }} di unit kerja {{ $mou['pihak_kedua_perusahaan'] }} sesuai kuota dan bidang keahlian yang disepakati.</li>
        <li>Penyusunan program, jadwal, dan jurnal kegiatan PKL oleh Pembimbing Sekolah bersama Pembimbing Lapangan/Instruktur Industri.</li>
        <li>Pemantauan berkala, penilaian capaian kompetensi siswa selama PKL, serta penerbitan Surat Keterangan / Sertifikat PKL.</li>
        <li>Sinkronisasi kompetensi keahlian dan peluang penyerapan alumni PKL menjadi calon tenaga kerja bila terdapat kebutuhan formasi.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 3<br>KEWAJIBAN PIHAK PERTAMA (SEKOLAH)</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Melakukan seleksi administrasi dan pembekalan kompetensi dasar, etika profesi, serta kesadaran Keselamatan dan Kesehatan Kerja (K3) sebelum siswa diterjunkan.</li>
        <li>Menugaskan Guru Pembimbing Sekolah untuk melakukan penyerahan, monitoring berkala, serta penjemputan peserta PKL.</li>
        <li>Menjamin kelengkapan surat pengantar resmi, tata tertib siswa, dan perlindungan asuransi kecelakaan kerja/pendidikan siswa selama periode PKL sesuai ketentuan sekolah.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 4<br>KEWAJIBAN PIHAK KEDUA (DUNIA USAHA / INDUSTRI)</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Menyediakan tempat praktik, penugasan relevan dengan kompetensi keahlian, serta menunjuk Instruktur / Pembimbing Lapangan.</li>
        <li>Memberikan orientasi Standard Operating Procedure (SOP), aturan kerja, serta menjaga aspek Keselamatan dan Kesehatan Kerja (K3) bagi peserta PKL.</li>
        <li>Memberikan evaluasi/penilaian objektif pada akhir masa PKL serta menerbitkan Surat Keterangan atau Sertifikat telah melaksanakan PKL.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 5<br>TATA TERTIB DAN PEMBINAAN PESERTA PKL</div>
    <p style="text-align: justify; margin-bottom: 8px;">
        Peserta PKL wajib mematuhi jam kerja, tata tertib, SOP, dan kerahasiaan data/dokumen milik PIHAK KEDUA. Apabila terjadi pelanggaran disiplin, PIHAK KEDUA berhak memberikan teguran dan berkoordinasi dengan PIHAK PERTAMA untuk pembinaan atau penarikan peserta.
    </p>
@elseif($isLpk)
    {{-- ==================== KLAUSUL MOU LPK LUAR NEGERI ==================== --}}
    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 1<br>MAKSUD DAN TUJUAN</div>
    <p style="text-align: justify; margin-bottom: 8px;">
        Nota Kesepahaman ini dimaksudkan sebagai landasan kemitraan resmi antara {{ $schoolName }} melalui <strong>{{ $bkkName }}</strong> dengan <strong>{{ $mou['pihak_kedua_perusahaan'] }}</strong>
        dalam penyelenggaraan sosialisasi, pembinaan bahasa dan budaya kerja, serta pemagangan dan penempatan lulusan ke luar negeri (tujuan: <strong>{{ $mou['pihak_kedua_negara_tujuan'] ?? 'Luar Negeri' }}</strong>) secara prosedural, transparan, dan terlindungi hukum.
    </p>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 2<br>RUANG LINGKUP KERJA SAMA</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Sosialisasi program karier luar negeri kepada peserta didik kelas XII, alumni, dan orang tua/wali pada kompetensi keahlian <strong>{{ $mou['kompetensi_keahlian'] }}</strong>.</li>
        <li>Seleksi awal (administrasi, kesehatan dasar/fisik, dan wawancara) serta pelatihan bahasa dan sertifikasi kompetensi yang dipersyaratkan negara tujuan.</li>
        <li>Pengurusan dokumen keberangkatan, kontrak kerja/pemagangan resmi di negara tujuan, serta pendampingan dan pelaporan penempatan alumni kepada BKK.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 3<br>KEWAJIBAN PIHAK PERTAMA (SEKOLAH / BKK)</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Memfasilitasi jadwal sosialisasi resmi di lingkungan sekolah serta membantu penyampaian informasi yang benar kepada siswa/alumni dan orang tua/wali.</li>
        <li>Melakukan verifikasi identitas lulusan, riwayat kompetensi kejuruan, serta memastikan adanya izin tertulis orang tua/wali bagi peserta program luar negeri.</li>
        <li>Memantau perkembangan peserta selama masa pelatihan hingga keberangkatan sebagai bagian dari pelaporan penempatan kerja BKK.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 4<br>KEWAJIBAN DAN LEGALITAS PIHAK KEDUA (LPK / SO)</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Menjamin bahwa PIHAK KEDUA memiliki izin operasional/akreditasi yang sah dan masih berlaku dari Kementerian Ketenagakerjaan RI / BP2MI / otoritas terkait sesuai program penempatan.</li>
        <li>Memberikan rincian tertulis dan transparan mengenai jadwal pelatihan, hak dan kewajiban peserta, skema biaya/dana talangan, serta isi perjanjian penempatan sebelum peserta mendaftar.</li>
        <li>Menjamin penempatan hanya pada mitra/pemberi kerja resmi di negara tujuan serta memberikan perlindungan dan pendampingan selama masa kontrak berlangsung.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 5<br>TRANSPARANSI, PERSETUJUAN ORANG TUA, DAN PELAPORAN</div>
    <p style="text-align: justify; margin-bottom: 8px;">
        Setiap pemungutan atau skema pembiayaan pelatihan wajib diketahui secara tertulis oleh peserta dan orang tua/wali serta disepakati bersama tanpa biaya tersembunyi. PIHAK KEDUA wajib melaporkan daftar peserta yang lulus seleksi dan tanggal keberangkatan ke negara tujuan kepada PIHAK PERTAMA secara berkala.
    </p>
@else
    {{-- ==================== KLAUSUL MOU BKK ==================== --}}
    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 1<br>MAKSUD DAN TUJUAN</div>
    <p style="text-align: justify; margin-bottom: 8px;">
        Nota Kesepahaman ini bertujuan menjalin kemitraan resmi antara {{ $schoolName }} melalui <strong>{{ $bkkName }}</strong> dengan <strong>{{ $mou['pihak_kedua_perusahaan'] }}</strong>
        dalam memfasilitasi informasi lowongan kerja, seleksi rekrutmen calon tenaga kerja, dan penyaluran lulusan/alumni secara profesional, transparan, dan akuntabel.
    </p>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 2<br>RUANG LINGKUP KERJA SAMA</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Publikasi informasi lowongan pekerjaan resmi {{ $mou['pihak_kedua_perusahaan'] }} melalui portal {{ $bkkName }} untuk bidang kompetensi <strong>{{ $mou['kompetensi_keahlian'] }}</strong>.</li>
        <li>Fasilitasi proses seleksi tenaga kerja (seleksi administrasi CV &amp; sertifikat kompetensi, tes tertulis/praktik, maupun wawancara/walk-in interview) secara luring maupun daring.</li>
        <li>Partisipasi dalam kegiatan Bursa Kerja / <em>Job Fair</em> sekolah, seminar karier, serta pendataan penempatan kerja lulusan (<em>Tracer Study</em>).</li>
        <li>Pemberian umpan balik kinerja alumni oleh PIHAK KEDUA sebagai bahan peningkatan mutu pembelajaran dan keselarasan kurikulum SMK.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 3<br>HAK DAN KEWAJIBAN PIHAK PERTAMA (SEKOLAH / BKK)</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Menyiapkan, menyeleksi awal, serta merekomendasikan kandidat alumni yang memenuhi kualifikasi kebutuhan PIHAK KEDUA beserta portofolio CV dan sertifikat kompetensi terverifikasi.</li>
        <li>Membantu koordinasi jadwal pemanggilan peserta tes/wawancara dan menyediakan ruang/sarana seleksi di lingkungan sekolah apabila rekrutmen dilaksanakan di kampus sekolah.</li>
        <li>Menjaga kerahasiaan data rekrutmen serta memastikan tidak ada pungutan biaya dalam bentuk apa pun kepada pelamar di lingkungan BKK.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 4<br>HAK DAN KEWAJIBAN PIHAK KEDUA (PERUSAHAAN MITRA)</div>
    <ol style="margin: 0 0 8px 18px; padding: 0; text-align: justify;">
        <li>Menyampaikan informasi kebutuhan formasi, kualifikasi jabatan, jadwal seleksi, dan lokasi penempatan kerja secara jelas kepada PIHAK PERTAMA melalui portal atau staf BKK.</li>
        <li>Memperbarui status hasil seleksi pelamar pada sistem BKK serta melaporkan data kandidat yang dinyatakan diterima/bekerja sebagai bukti penempatan resmi BKK.</li>
        <li>Menjalankan proses rekrutmen secara adil tanpa membebankan biaya pendaftaran/seleksi kepada lulusan yang melamar melalui BKK.</li>
    </ol>

    <div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 5<br>PERLINDUNGAN DATA DAN ETIKA REKRUTMEN</div>
    <p style="text-align: justify; margin-bottom: 8px;">
        PARA PIHAK sepakat menjaga kerahasiaan data pribadi pelamar, dokumen identitas/berkas pendukung, serta informasi internal perusahaan sesuai peraturan perundang-undangan yang berlaku dan hanya menggunakannya untuk kepentingan proses rekrutmen dan pelaporan resmi BKK ke Dinas terkait.
    </p>
@endif

<div style="text-align: center; font-weight: bold; margin-top: 10px; margin-bottom: 4px;">PASAL 6<br>JANGKA WAKTU, PERPANJANGAN, DAN PENUTUP</div>
<p style="text-align: justify; margin-bottom: 8px;">
    Nota Kesepahaman ini berlaku selama <strong>{{ $mou['durasi_tahun'] }} ({{ $mou['durasi_tahun'] }}) tahun</strong> terhitung sejak tanggal
    <strong>{{ $mou['tanggal_mulai_label'] }}</strong> sampai dengan <strong>{{ $mou['tanggal_berakhir_label'] }}</strong>, dan dapat diperpanjang atau dievaluasi berdasarkan kesepakatan tertulis PARA PIHAK.
    @if(!empty($mou['ruang_lingkup_tambahan']))
        <br><strong>Ketentuan Tambahan:</strong> {{ $mou['ruang_lingkup_tambahan'] }}
    @endif
</p>
<p style="text-align: justify; margin-bottom: 16px;">
    Apabila di kemudian hari terdapat hal-hal yang belum diatur atau terjadi perbedaan penafsiran, akan diselesaikan secara musyawarah untuk mufakat. Nota Kesepahaman ini dibuat dalam rangkap 2 (dua) bermeterai cukup dan mempunyai kekuatan hukum yang sama bagi masing-masing pihak.
</p>

<table style="width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid;">
    <tr>
        <td style="width: 50%; text-align: center; vertical-align: top; padding-right: 14px;">
            <div>PIHAK PERTAMA,</div>
            <div style="font-weight: bold;">{{ $schoolName }}</div>
            <div>{{ $mou['pihak_pertama_jabatan'] }}</div>
            <div style="height: 68px;"></div>
            <div style="font-weight: bold; text-decoration: underline;">{{ $mou['pihak_pertama_nama'] }}</div>
            @if(!empty($mou['pihak_pertama_nip']))
                <div style="font-size: 9.5px;">NIP/NUPTK. {{ $mou['pihak_pertama_nip'] }}</div>
            @endif
        </td>
        <td style="width: 50%; text-align: center; vertical-align: top; padding-left: 14px;">
            <div>PIHAK KEDUA,</div>
            <div style="font-weight: bold;">{{ $mou['pihak_kedua_perusahaan'] }}</div>
            <div>{{ $mou['pihak_kedua_jabatan'] }}</div>
            <div style="height: 68px;"></div>
            <div style="font-weight: bold; text-decoration: underline;">{{ $mou['pihak_kedua_nama'] }}</div>
            <div style="font-size: 9.5px; color: #64748b;">(Tanda Tangan &amp; Stempel Perusahaan)</div>
        </td>
    </tr>
</table>
