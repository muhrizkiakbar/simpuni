<svg xmlns="http://www.w3.org/2000/svg" width="148mm" height="105mm" viewBox="0 0 560 397" role="img" aria-labelledby="ticket-title ticket-description">
  <title id="ticket-title">Karcis sanggah laporan SIMPUNI</title>
  <desc id="ticket-description">Karcis berisi QR dan kode untuk membuka formulir sanggah laporan.</desc>
  <rect x="2" y="2" width="556" height="393" rx="12" fill="#ffffff" stroke="#b9dce9" stroke-width="2"/>
  <path d="M14 2h532a12 12 0 0 1 12 12v5H2v-5A12 12 0 0 1 14 2Z" fill="#4f9fc4"/>

  <g font-family="Arial, Helvetica, sans-serif" fill="#17384a">
    <rect x="22" y="31" width="30" height="30" rx="5" fill="#e7f3f8" stroke="#c5deea"/>
    <text x="37" y="51" text-anchor="middle" font-size="13" font-weight="700" fill="#4f9fc4">S</text>
    <text x="61" y="43" font-size="12" font-weight="700" letter-spacing="1.1">SIMPUNI</text>
    <text x="61" y="56" font-size="7" letter-spacing="1.1" fill="#5f7480">LAYANAN PELAPORAN</text>
    <text x="337" y="43" text-anchor="end" font-size="7" font-weight="700" letter-spacing="1.2" fill="#5f7480">KARCIS AKSES SANGGAH</text>

    <text x="22" y="88" font-size="7" font-weight="700" letter-spacing="1.2" fill="#4f9fc4">LAYANAN SANGGAH PELAPORAN BANGUNAN</text>
    <text x="22" y="115" font-size="23" font-weight="700" letter-spacing="-0.5">Karcis Sanggah</text>
    <text x="22" y="132" font-size="9" fill="#5f7480">Simpan karcis ini. Pindai QR untuk membuka formulir pengajuan sanggah.</text>

    <rect x="22" y="146" width="315" height="55" fill="#f5fafc" stroke="#cfe4ed" stroke-dasharray="3 3"/>
    <text x="34" y="163" font-size="6.5" font-weight="700" letter-spacing="0.8" fill="#5f7480">ID LAPORAN</text>
    <text x="34" y="184" font-size="13" font-weight="700">#{{ $report->id }}</text>
    <line x1="91" y1="157" x2="91" y2="190" stroke="#d7e5eb"/>
    <text x="104" y="163" font-size="6.5" font-weight="700" letter-spacing="0.8" fill="#5f7480">OBJEK / ALAMAT</text>
    <text x="104" y="181" font-size="8.5" font-weight="600">{{ $address }}</text>

    <text x="22" y="222" font-size="8" font-weight="700">PETUNJUK SINGKAT</text>
    <circle cx="29" cy="240" r="7" fill="#e7f3f8" stroke="#a8d1e2"/>
    <text x="29" y="243" text-anchor="middle" font-size="7" font-weight="700" fill="#347c9c">1</text>
    <text x="41" y="239" font-size="7.5" font-weight="700">Pindai QR</text>
    <text x="41" y="250" font-size="6.5" fill="#5f7480">Buka formulir sanggah.</text>

    <circle cx="139" cy="240" r="7" fill="#e7f3f8" stroke="#a8d1e2"/>
    <text x="139" y="243" text-anchor="middle" font-size="7" font-weight="700" fill="#347c9c">2</text>
    <text x="151" y="239" font-size="7.5" font-weight="700">Isi keterangan</text>
    <text x="151" y="250" font-size="6.5" fill="#5f7480">Lampirkan dokumen bukti.</text>

    <circle cx="251" cy="240" r="7" fill="#e7f3f8" stroke="#a8d1e2"/>
    <text x="251" y="243" text-anchor="middle" font-size="7" font-weight="700" fill="#347c9c">3</text>
    <text x="263" y="239" font-size="7.5" font-weight="700">Kirim pengajuan</text>
    <text x="263" y="250" font-size="6.5" fill="#5f7480">Simpan konfirmasi kirim.</text>

    <rect x="22" y="272" width="315" height="32" fill="#f3f8fa"/>
    <rect x="22" y="272" width="3" height="32" fill="#4f9fc4"/>
    <text x="33" y="285" font-size="7" font-weight="700">JAGA KODE AKSES</text>
    <text x="33" y="296" font-size="6.5" fill="#5f7480">Jangan bagikan karcis kepada pihak yang tidak berkepentingan.</text>

    <line x1="22" y1="329" x2="337" y2="329" stroke="#cfe4ed" stroke-dasharray="3 3"/>
    <text x="22" y="345" font-size="6.5" fill="#5f7480">Untuk bantuan, hubungi petugas yang menangani laporan.</text>
    <text x="337" y="345" text-anchor="end" font-size="6.5" font-weight="700" letter-spacing="0.8" fill="#4f9fc4">SIMPUNI · KARCIS LAYANAN</text>
  </g>

  <line x1="363" y1="35" x2="363" y2="360" stroke="#86bdd2" stroke-width="1" stroke-dasharray="4 4"/>
  <circle cx="363" cy="34" r="8" fill="#ffffff" stroke="#b9dce9" stroke-width="1.5"/>
  <circle cx="363" cy="361" r="8" fill="#ffffff" stroke="#b9dce9" stroke-width="1.5"/>

  <g font-family="Arial, Helvetica, sans-serif" text-anchor="middle" fill="#17384a">
    <text x="460" y="61" font-size="8" font-weight="700" letter-spacing="1.1">SCAN UNTUK SANGGAH</text>
    <rect x="400" y="76" width="120" height="120" fill="#ffffff" stroke="#c5deea" stroke-dasharray="3 2"/>
    <image href="{{ $qrDataUri }}" x="407" y="83" width="106" height="106" preserveAspectRatio="xMidYMid meet"/>
    <text x="460" y="211" font-size="6.5" letter-spacing="0.6" fill="#5f7480">PINDAI DENGAN KAMERA PONSEL</text>
    <text x="460" y="242" font-size="6.5" font-weight="700" letter-spacing="1" fill="#5f7480">KODE AKSES MANUAL</text>
    @foreach ($codeParts as $index => $part)
      <text x="460" y="{{ 261 + ($index * 14) }}" font-family="monospace" font-size="11" font-weight="700" letter-spacing="0.8" fill="#347c9c">{{ $part }}</text>
    @endforeach
    <line x1="390" y1="311" x2="530" y2="311" stroke="#cfe4ed" stroke-dasharray="3 3"/>
    <text x="460" y="328" font-size="6.5" fill="#5f7480">SIMPAN KARCIS INI</text>
    <text x="460" y="340" font-size="6" fill="#5f7480">Kode hanya untuk satu laporan.</text>
  </g>
</svg>
