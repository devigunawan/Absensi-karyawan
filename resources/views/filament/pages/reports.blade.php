<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Rekap kehadiran bulanan</x-slot>
        <x-slot name="description">Satu file Excel berisi dua sheet: <b>Rekap</b> (satu baris per karyawan) dan <b>Detail harian</b> (setiap absen masuk/pulang).</x-slot>
        <p class="text-sm text-gray-600 dark:text-gray-400" style="margin-bottom:1rem">
            Kolom: hari kerja terjadwal, hadir, terlambat (kali &amp; menit), pulang cepat, tidak absen pulang, tidak hadir, dan absen yang ditandai mencurigakan.
            Cuti, sakit, lembur, dan biaya operasional akan masuk laporan setelah modul pengajuan selesai (Tahap 2).
        </p>
        {{ $this->attendanceRecapAction }}
    </x-filament::section>
</x-filament-panels::page>
