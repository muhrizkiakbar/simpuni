<table>
    <thead>
    <tr>
        <th>Tanggal Dibuat</th>
        <th>Dibuat Oleh</th>
        <th>Nomor Dokumen Bangunan</th>
        <th>Nama</th>
        <th>Fungsi Bangunan</th>
        <th>Address Classification</th>
        <th>Klasifikasi Bangunan</th>
        <th>Klasifikasi Tingkat Risiko</th>
        <th>Kelas BGN</th>
        <th>Sub-Fungsi Bangunan</th>
        <th>Tipe Bangunan (Lantai)</th>
        <th>Kategori Pemilik</th>
        <th>Nama Pemilik</th>
        <th>Jumlah Massa Bangunan</th>
        <th>Luas Basement (m²)</th>
        <th>Jumlah Lantai Basement</th>
        <th>Jumlah Unit</th>
        <th>Kapasitas Penghuni (Okupansi)</th>
        <th>Tingkat Permanensi</th>
        <th>Material Utama</th>
        <th>Warna Dominan Bangunan</th>
        <th>Jenis Permohonan</th>
        <th>Nomor Registrasi</th>
        <th>Status / Nomor SLF</th>
        <th>Tipe Konsultasi</th>
        <th>Keterangan Pengguna</th>
        <th>Catatan Tambahan</th>
        <th>Kecamatan</th>
        <th>Kelurahan</th>
        <th>Rw</th>
        <th>Rt</th>
        <th>Alamat</th>
        <th>No Bangunan</th>
        <th>Luas Bangunan</th>
        <th>Banyak Lantai</th>
        <th>Ketinggian</th>
        <th>Longitude</th>
        <th>Latitude</th>
        <th>Tanggal Diubah</th>
        <th>Diubah Oleh</th>
        <th>Sisi Bangunan</th>
        <th>Ruas Jalan</th>
        <th>Status IMB</th>
        <th>Status PBG</th>
        <th>Status SLF</th>
        <th>Status DOK</th>
    </tr>
    </thead>
    <tbody>
    @foreach($buildings as $building)
        <tr>
            <td>{{ $building->created_at->format('d-m-Y H:i:s') }}</td>
            <td>{{ $building->created_by_user->name ?? null }}</td>
            <td>{{ $building->nomor_dokumen_bangunan }}</td>
            <td>{{ $building->name }}</td>
            <td>{{ $building->function_building->name ?? null }}</td>
            <td>{{ $building->address_clasification->nama_jalan ?? null }}</td>
            <td>{{ $building->klasifikasi_bangunan }}</td>
            <td>{{ $building->klasifikasi_tingkat_risiko }}</td>
            <td>{{ $building->kelas_bgn }}</td>
            <td>{{ $building->subfunction_building->nama ?? null }}</td>
            <td>{{ $building->tipe_bangunan }}</td>
            <td>{{ $building->kategori_pemilik }}</td>
            <td>{{ $building->pemilik_bangunan }}</td>
            <td>{{ $building->jumlah_massa_bangunan }}</td>
            <td>{{ $building->luas_basement }}</td>
            <td>{{ $building->jumlah_lantai_basement }}</td>
            <td>{{ $building->jumlah_unit }}</td>
            <td>{{ $building->kapasitas_penghuni }}</td>
            <td>{{ $building->tingkat_permanensi }}</td>
            <td>{{ $building->material_utama }}</td>
            <td>{{ $building->warna_bangunan }}</td>
            <td>{{ $building->jenis_permohonan }}</td>
            <td>{{ $building->nomor_registrasi }}</td>
            <td>{{ $building->status_nomor_slf }}</td>
            <td>{{ $building->tipe_konsultasi }}</td>
            <td>{{ $building->keterangan_pengguna }}</td>
            <td>{{ $building->catatan_tambahan }}</td>
            <td>{{ $building->kecamatan }}</td>
            <td>{{ $building->kelurahan }}</td>
            <td>{{ $building->rt }}</td>
            <td>{{ $building->rw }}</td>
            <td>{{ $building->alamat }}</td>
            <td>{{ $building->nomor_bangunan }}</td>
            <td>{{ $building->luas_bangunan }}</td>
            <td>{{ $building->banyak_lantai }}</td>
            <td>{{ $building->ketinggian }}</td>
            <td>{{ $building->longitude }}</td>
            <td>{{ $building->latitude }}</td>
            <td>{{ $building->updated_at->format('d-m-Y H:i:s') }}</td>
            <td>{{ $building->updated_by_user->name ?? null }}</td>
            <td>{{ $building->sisi_bangunan }}</td>
            <td>{{ $building->ruas_jalan }}</td>
            <td>{{ $building->status_imb === null ? null : (int) $building->status_imb }}</td>
            <td>{{ $building->status_pbg === null ? null : (int) $building->status_pbg }}</td>
            <td>{{ $building->status_slf === null ? null : (int) $building->status_slf }}</td>
            <td>{{ $building->status_dok === null ? null : (int) $building->status_dok }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
