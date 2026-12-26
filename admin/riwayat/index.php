<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();

$filter = [
    'id_periode' => get_int('id_periode'),
    'id_program' => get_int('id_program'),
    'status'     => get('status'),
    'q'          => get('q'),
];
if (!in_array($filter['status'], ['aktif', 'selesai', 'pindah', 'berhenti'], true)) {
    $filter['status'] = '';
}

$periodeList = periode_all();
$programList = program_all();

$page = max(1, get_int('page', 1));
$perPage = PER_PAGE;
$total = riwayat_list($filter, 1, 0)['total'];
$meta = pagination_meta($total, $perPage, $page);
$list = riwayat_list($filter, $perPage, $meta['offset']);

$query = array_filter([
    'id_periode' => $filter['id_periode'] ?: '',
    'id_program' => $filter['id_program'] ?: '',
    'status'     => $filter['status'],
    'q'          => $filter['q'],
], fn($v) => $v !== '' && $v !== null);

$pageTitle = 'Program Siswa';
$active = 'riwayat';
require VIEW_PATH . '/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" action="<?= e(admin_url('riwayat/index.php')) ?>" class="d-flex flex-wrap gap-2">
        <input type="text" class="form-control" name="q" value="<?= e($filter['q']) ?>" placeholder="Cari nama / kode siswa..." style="min-width:210px;">
        <select name="id_periode" class="form-select" style="width:auto;">
            <option value="">Semua periode</option>
            <?php foreach ($periodeList as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= selected($p['id_periode'], $filter['id_periode']) ?>>
                    <?= e($p['tahun_ajaran']) ?> - <?= e($p['semester']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="id_program" class="form-select" style="width:auto;">
            <option value="">Semua program</option>
            <?php foreach ($programList as $p): ?>
                <option value="<?= (int) $p['id_program'] ?>" <?= selected($p['id_program'], $filter['id_program']) ?>><?= e($p['nama_program']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-select" style="width:auto;">
            <option value="">Semua status</option>
            <?php foreach (['aktif', 'selesai', 'pindah', 'berhenti'] as $st): ?>
                <option value="<?= e($st) ?>" <?= selected($st, $filter['status']) ?>><?= e(ucfirst($st)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($query): ?>
            <a href="<?= e(admin_url('riwayat/index.php')) ?>" class="btn btn-light border">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(admin_url('riwayat/tambah.php')) ?>" class="btn btn-brand">
        <i class="bi bi-plus-lg me-1"></i> Pilihkan Program
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Periode</th>
                    <th>Program</th>
                    <th>Kelas</th>
                    <th>Jenis / Paket</th>
                    <th class="text-end">Tarif</th>
                    <th class="text-end">Dibayar</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="bi bi-diagram-3"></i>Data program siswa tidak ditemukan.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $row): ?>
                    <?php
                    $tarif = (float) $row['tarif'];
                    $dibayar = (float) $row['total_dibayar'];
                    $sisa = max(0, $tarif - $dibayar);
                    $lunas = $row['paket'] === 'semester' && $sisa <= 0.009;
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(admin_url('siswa/detail.php?id=' . (int) $row['id_siswa'])) ?>" class="fw-semibold text-dark">
                                <?= e($row['nama_lengkap']) ?>
                            </a>
                            <div class="text-muted" style="font-size:.72rem;"><?= e($row['kode_siswa']) ?></div>
                        </td>
                        <td>
                            <?= e($row['tahun_ajaran']) ?>
                            <div class="text-muted" style="font-size:.72rem;"><?= e($row['semester']) ?></div>
                        </td>
                        <td class="fw-semibold"><?= e($row['nama_program']) ?></td>
                        <td><?= e($row['nama_kelas'] ?: '-') ?></td>
                        <td><?= e(ucfirst($row['jenis_kelas'])) ?> / <?= e(ucfirst($row['paket'])) ?></td>
                        <td class="text-end"><?= rupiah($tarif) ?></td>
                        <td class="text-end">
                            <span class="fw-semibold"><?= rupiah($dibayar) ?></span>
                            <?php if ($row['paket'] === 'semester'): ?>
                                <div class="small <?= $lunas ? 'text-success' : 'text-muted' ?>">
                                    <?= $lunas ? 'Lunas' : 'Sisa ' . rupiah($sisa) ?>
                                </div>
                            <?php else: ?>
                                <div class="text-muted" style="font-size:.72rem;"><?= (int) $row['jumlah_transaksi'] ?> pertemuan</div>
                            <?php endif; ?>
                        </td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(admin_url('riwayat/detail.php?id=' . (int) $row['id_riwayat'])) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            <a href="<?= e(admin_url('riwayat/edit.php?id=' . (int) $row['id_riwayat'])) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <a href="<?= e(admin_url('pembayaran/tambah.php?id_riwayat=' . (int) $row['id_riwayat'])) ?>"
                               class="btn btn-sm btn-outline-brand" title="Catat pembayaran"><i class="bi bi-cash-coin"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($meta['total'] > 0): ?>
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
            <span class="text-muted small">Menampilkan <?= $meta['from'] ?>-<?= $meta['to'] ?> dari <?= $meta['total'] ?> data</span>
            <?= pagination_links($meta, $query) ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/admin_footer.php'; ?>
