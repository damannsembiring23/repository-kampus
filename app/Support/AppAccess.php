<?php

namespace App\Support;

class AppAccess
{
    public const PERMISSIONS = [
        'repo.submit' => 'Mengunggah karya sendiri (mahasiswa, dosen)',
        'repo.verify' => 'Pustakawan: memverifikasi, menerbitkan, menarik karya, statistik',
    ];

    public const ROLES = [
        'mahasiswa' => ['dashboard.view', 'repo.submit'],
        'dosen' => ['dashboard.view', 'repo.submit'],
        'pustakawan' => ['dashboard.view', 'repo.verify', 'repo.submit', 'announcements.manage', 'reports.view', 'master.manage'],
    ];
}
