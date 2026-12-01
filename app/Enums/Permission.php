<?php

namespace App\Enums;

enum Permission: string
{
    case ManageUsers = 'users.manage';
    case ManageSupervisi = 'supervisi.manage';
    case ViewAllDocuments = 'documents.view_all';
    case ManageAssignments = 'assignments.manage';
    case ViewAllAnekdot = 'anekdot.view_all';
    case CreateJurnalHarian = 'jurnal.create';
    case UploadBahanAjar = 'bahan_ajar.upload';
    case CreateCatatanAnekdot = 'anekdot.create';
    case ViewOwnPenilaian = 'penilaian.view_own';
    case SubmitPenugasanBukti = 'penugasan.submit_bukti';
    case SubmitRekapKehadiran = 'presensi.submit';
    case ViewAuditTrail = 'audit_trail.view';
}
