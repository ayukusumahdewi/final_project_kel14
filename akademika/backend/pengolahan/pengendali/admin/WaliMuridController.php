if ($aksi === 'tambah') {
        $hasil    = $susunPayload($_POST);
        $nama     = $hasil['nama'];
        $siswaId  = $hasil['siswa_id'];
        $data     = $hasil['payload'];

        $inputKodeRaw = bersihkanTeks($_POST['kode_wali'] ?? ($_POST['id_wali'] ?? ''));

        // Tidak membuat akun baru di tabel `users` secara otomatis.
        // Jika ada user_id yang dipilih dari form dan valid, pakai itu; jika tidak, set null.
        if ($kolUserId !== null) {
            $userIdDipilih = (int) ($_POST['user_id'] ?? 0);
            $data[$kolUserId] = $userIdDipilih > 0 ? $userIdDipilih : null;
        }

        $cols = array_keys($data);
        $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
        $sql  = sprintf(
            'INSERT INTO `wali_murid` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
            implode(', ', $phs)
        );
        $stmtIns = $pdo->prepare($sql);
        $stmtIns->execute($data);
        $idBaru = (int) $pdo->lastInsertId();

        $kodeWmFinal = $inputKodeRaw !== ''
            ? $formatKodeWm($inputKodeRaw, max(1, $idBaru))
            : ($kolKodeWali !== null ? $buatKodeWmBerikutnya($pdo, $kolKodeWali, $idBaru) : $formatKodeWm('', max(1, $idBaru)));

        if ($kolKodeWali !== null && $idBaru > 0) {
            $stmtUpdKode = $pdo->prepare("UPDATE `wali_murid` SET `{$kolKodeWali}` = :kode WHERE `id` = :id");
            $stmtUpdKode->execute([
                'kode' => $kodeWmFinal,
                'id'   => $idBaru,
            ]);
        }

        if ($idBaru > 0 && $siswaId > 0) {
            $sinkronRelasiSiswa($pdo, $idBaru, $siswaId);
        }

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'TAMBAH_WALI_MURID',
                "Menambahkan data wali murid baru ({$kodeWmFinal}): " . $nama,
                'wali_murid_id:' . $idBaru
            );
        }

        setFlashPesan('success', "Data wali murid ({$kodeWmFinal}) berhasil ditambahkan.");
    } elseif ($aksi === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID wali murid tidak valid untuk diperbarui.');
        }

        $hasil    = $susunPayload($_POST);
        $nama     = $hasil['nama'];
        $siswaId  = $hasil['siswa_id'];
        $data     = $hasil['payload'];

        if ($kolUserId !== null && array_key_exists('user_id', $_POST)) {
            $userIdDipilih = (int) ($_POST['user_id'] ?? 0);
            $data[$kolUserId] = $userIdDipilih > 0 ? $userIdDipilih : null;
        }

        $inputKodeRaw = bersihkanTeks($_POST['kode_wali'] ?? ($_POST['id_wali'] ?? ''));
        if ($kolKodeWali !== null && $inputKodeRaw !== '') {
            $data[$kolKodeWali] = $formatKodeWm($inputKodeRaw, $id);
        }

        $setParts = [];
        $params   = ['id' => $id];
        foreach ($data as $col => $val) {
            $setParts[]     = "`{$col}` = :{$col}";
            $params[$col] = $val;
        }

        $stmtUpd = $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setParts) . ' WHERE `id` = :id');
        $stmtUpd->execute($params);

        $sinkronRelasiSiswa($pdo, $id, $siswaId);

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'EDIT_WALI_MURID',
                'Memperbarui data wali murid: ' . $nama,
                'wali_murid_id:' . $id
            );
        }

        setFlashPesan('success', 'Data wali murid berhasil diperbarui.');
    }