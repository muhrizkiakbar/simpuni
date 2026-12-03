<table>
    <thead>
    <tr>
        <th>Dibuat pada</th>
        <th>Dilaporkan Oleh</th>
        <th>Tipe Laporan</th>
        <th>Fungsi Bangunan</th>
        <th>Pemilik Bangunan</th>
        <th>Deskripsi</th>
        <th>Alamat</th>
        <th>Kecamatan</th>
        <th>Kelurahan</th>
        <th>RT</th>
        <th>RW</th>
        <th>Longitude</th>
        <th>Latitude</th>
        <th>Warna Bangunan</th>
        <th>Jumlah Lantai</th>
        <th>Material Utama</th>
        <th>Catatan</th>
        <th>Status</th>
        <th>Klasifikasi Alamat ID</th>
        <th>Kode Klasifikasi Alamat</th>
        <th>K1</th>
        <th>K2</th>
        <th>Nama Jalan (Klasifikasi)</th>
        <th>Klasifikasi Bangunan ID</th>
        <th>Klasifikasi Bangunan</th>
        <th>Subfungsi Bangunan ID</th>
        <th>Subfungsi Bangunan</th>
        <th>Ruas Jalan</th>
        <th>Sisi Bangunan</th>
        <th>Nomor Bangunan</th>
        <th>Nama Bangunan</th>
        <th>Tipe Bangunan</th>
        <th>Kategori Pemilik</th>
        <th>Jumlah Massa Bangunan</th>
        <th>Luas Bangunan</th>
        <th>Tinggi Bangunan</th>
        <th>Luas Basement</th>
        <th>Jumlah Lantai Basement</th>
        <th>Jumlah Unit</th>
        <th>Kapasitas Penghuni</th>
        <th>Tingkat Permanensi</th>
        <th>Jenis Permohonan</th>
        <th>Nomor Registrasi</th>
        <th>Nomor Dokumen Izin</th>
        <th>Status Nomor SLF</th>
        <th>Tipe Konsultasi</th>
    </tr>
    </thead>
    <tbody>
    @foreach($denunciations as $denunciation)
        <tr>
            <td>{{ $denunciation->created_at->format('d-m-Y H:i:s') }}</td>
            <td data-type="s">{{ $denunciation->user_pelapor->name ?? null }}</td>
            <td data-type="s">{{ $denunciation->type_denunciation->name ?? null }}</td>
            <td data-type="s">{{ $denunciation->function_building->name ?? null }}</td>
            <td data-type="s">{{ $denunciation->pemilik_bangunan }}</td>
            <td data-type="s">{{ $denunciation->description }}</td>
            <td data-type="s">{{ $denunciation->alamat }}</td>
            <td data-type="s">{{ $denunciation->kecamatan }}</td>
            <td data-type="s">{{ $denunciation->kelurahan }}</td>
            <td data-type="s">{{ $denunciation->rt }}</td>
            <td data-type="s">{{ $denunciation->rw }}</td>
            <td>{{ $denunciation->longitude }}</td>
            <td>{{ $denunciation->latitude }}</td>
            <td data-type="s">{{ $denunciation->warna_bangunan }}</td>
            <td>{{ $denunciation->jumlah_lantai }}</td>
            <td data-type="s">{{ $denunciation->material_utama }}</td>
            <td data-type="s">{{ $denunciation->catatan }}</td>
            <td>{{ $denunciation->state }}</td>
            <td>{{ $denunciation->address_clasification_id }}</td>
            <td data-type="s">{{ $denunciation->address_clasification->kode_klasifikasi ?? null }}</td>
            <td data-type="s">{{ $denunciation->address_clasification->K1 ?? null }}</td>
            <td data-type="s">{{ $denunciation->address_clasification->K2 ?? null }}</td>
            <td data-type="s">{{ $denunciation->address_clasification->nama_jalan ?? null }}</td>
            <td>{{ $denunciation->building_clasification_id }}</td>
            <td data-type="s">{{ $denunciation->building_clasification->nama ?? null }}</td>
            <td>{{ $denunciation->subfunction_building_id }}</td>
            <td data-type="s">{{ $denunciation->subfunction_building->nama ?? null }}</td>
            <td data-type="s">{{ $denunciation->ruas_jalan }}</td>
            <td data-type="s">{{ $denunciation->sisi_bangunan }}</td>
            <td data-type="s">{{ $denunciation->nomor_bangunan }}</td>
            <td data-type="s">{{ $denunciation->nama_bangunan }}</td>
            <td data-type="s">{{ $denunciation->tipe_bangunan }}</td>
            <td data-type="s">{{ $denunciation->kategori_pemilik }}</td>
            <td>{{ $denunciation->jumlah_massa_bangunan }}</td>
            <td>{{ $denunciation->luas_bangunan }}</td>
            <td>{{ $denunciation->tinggi_bangunan }}</td>
            <td>{{ $denunciation->luas_basement }}</td>
            <td>{{ $denunciation->jumlah_lantai_basement }}</td>
            <td>{{ $denunciation->jumlah_unit }}</td>
            <td>{{ $denunciation->kapasitas_penghuni }}</td>
            <td data-type="s">{{ $denunciation->tingkat_permanensi }}</td>
            <td data-type="s">{{ $denunciation->jenis_permohonan }}</td>
            <td data-type="s">{{ $denunciation->nomor_registrasi }}</td>
            <td data-type="s">{{ $denunciation->nomor_dokumen_izin }}</td>
            <td data-type="s">{{ $denunciation->status_nomor_slf }}</td>
            <td data-type="s">{{ $denunciation->tipe_konsultasi }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
