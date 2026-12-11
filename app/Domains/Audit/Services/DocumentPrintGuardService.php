<?php

namespace App\Domains\Audit\Services;

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Domains\Audit\Enums\PrintApprovalStatus;
use App\Domains\Audit\Models\DocumentPrintLog;
use App\Domains\Audit\Models\PrintApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentPrintGuardService
{
    public function __construct(public ActivityLogService $activityLog) {}

    /**
     * Hitung jumlah permintaan cetak ulang yang masih menunggu persetujuan.
     */
    public function pendingCount(): int
    {
        return PrintApprovalRequest::query()
            ->where('status', PrintApprovalStatus::Pending->value)
            ->count();
    }

    /**
     * Tandai tiket izin cetak ulang yang sudah melewati batas waktu sebagai kedaluwarsa.
     */
    public function expireStaleApprovals(?Model $printable = null): void
    {
        $query = PrintApprovalRequest::query()
            ->where('status', PrintApprovalStatus::Approved->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());

        if ($printable !== null) {
            $query->where('printable_type', $printable->getMorphClass())
                ->where('printable_id', $printable->getKey());
        }

        $query->update(['status' => PrintApprovalStatus::Expired->value]);
    }

    /**
     * Ringkasan status cetak untuk semua grup dokumen pada satu transaksi (Penjualan).
     *
     * @return array{
     *     nota: array<string, mixed>,
     *     surat_jalan: array<string, mixed>,
     *     paket: array<string, mixed>,
     *     can_bypass: bool,
     *     can_approve: bool
     * }
     */
    public function getStatusSummary(Model $printable, ?User $user = null): array
    {
        $this->expireStaleApprovals($printable);

        $morphClass = $printable->getMorphClass();
        $key = $printable->getKey();

        $logs = DocumentPrintLog::query()
            ->with(['printer:id,name', 'approver:id,name'])
            ->where('printable_type', $morphClass)
            ->where('printable_id', $key)
            ->orderByDesc('print_number')
            ->orderByDesc('id')
            ->get();

        $requests = PrintApprovalRequest::query()
            ->with(['requester:id,name', 'reviewer:id,name'])
            ->where('printable_type', $morphClass)
            ->where('printable_id', $key)
            ->whereIn('status', [PrintApprovalStatus::Pending->value, PrintApprovalStatus::Approved->value])
            ->latest()
            ->get();

        $canBypass = $user?->can('bypass_print_limit') ?? false;
        $canApprove = $user?->can('approve_reprint_requests') ?? false;

        $notaSummary = $this->buildGroupStatus(DocumentPrintGroup::Nota, $logs, $requests, $canBypass);
        $sjSummary = $this->buildGroupStatus(DocumentPrintGroup::SuratJalan, $logs, $requests, $canBypass);

        $paketPending = $requests->first(
            fn (PrintApprovalRequest $r): bool => $r->status === PrintApprovalStatus::Pending && $r->document_group === DocumentPrintGroup::Paket
        );
        $paketApproved = $requests->first(
            fn (PrintApprovalRequest $r): bool => $r->isUsable() && $r->document_group === DocumentPrintGroup::Paket
        );

        $paketLocked = $notaSummary['locked'] || $sjSummary['locked'];
        $paketCanPrintNow = ! $paketLocked
            || $paketApproved !== null
            || ($notaSummary['can_print_now'] && $sjSummary['can_print_now']);

        return [
            'nota' => $notaSummary,
            'surat_jalan' => $sjSummary,
            'paket' => [
                'document_group' => DocumentPrintGroup::Paket->value,
                'document_label' => DocumentPrintGroup::Paket->label(),
                'locked' => $paketLocked,
                'can_print_now' => $paketCanPrintNow,
                'has_pending_request' => $paketPending !== null,
                'pending_request_id' => $paketPending?->id,
                'has_approved_request' => $paketApproved !== null,
                'approved_request_id' => $paketApproved?->id,
                'approved_expires_at' => $paketApproved?->expires_at?->format('d/m/Y H:i'),
                'can_bypass' => $canBypass,
                'nota_print_count' => $notaSummary['print_count'],
                'sj_print_count' => $sjSummary['print_count'],
            ],
            'can_bypass' => $canBypass,
            'can_approve' => $canApprove,
        ];
    }

    /**
     * Cek akses non-destruktif (untuk halaman preview browser thermal sebelum tombol cetak ditekan).
     *
     * @return array<string, mixed>
     */
    public function inspectAccess(
        Model $printable,
        DocumentPrintGroup $group,
        User $user,
        ?string $approvalToken = null,
        ?string $bypassReason = null
    ): array {
        $summary = $this->getStatusSummary($printable, $user);
        $groupInfo = $summary[$group->value];

        if (! $groupInfo['locked']) {
            return [
                'allowed' => true,
                'is_copy' => false,
                'next_print_number' => 1,
                'authorization_type' => 'original',
                'copy_meta' => $this->buildCopyMeta(1, null, null, null, 'original'),
                'status_info' => $groupInfo,
                'summary' => $summary,
                'error' => null,
            ];
        }

        $cleanToken = $this->normalizeToken($approvalToken);
        if ($cleanToken !== null) {
            $tokenRequest = $this->findUsableTokenRequest($printable, $group, $cleanToken);
            if ($tokenRequest !== null) {
                $nextNumber = ($groupInfo['print_count'] ?? 1) + 1;

                return [
                    'allowed' => true,
                    'is_copy' => true,
                    'next_print_number' => $nextNumber,
                    'authorization_type' => 'otp_token',
                    'copy_meta' => $this->buildCopyMeta(
                        $nextNumber,
                        $tokenRequest->reviewer?->name,
                        $tokenRequest->reviewed_at?->format('d/m/Y H:i'),
                        $tokenRequest->reason,
                        'otp_token'
                    ),
                    'status_info' => $groupInfo,
                    'summary' => $summary,
                    'error' => null,
                ];
            }

            return [
                'allowed' => false,
                'is_copy' => true,
                'next_print_number' => ($groupInfo['print_count'] ?? 1) + 1,
                'authorization_type' => null,
                'copy_meta' => null,
                'status_info' => $groupInfo,
                'summary' => $summary,
                'error' => 'Kode token 6 digit tidak valid, bukan untuk dokumen ini, sudah digunakan, atau sudah kedaluwarsa.',
            ];
        }

        if ($groupInfo['has_approved_request']) {
            $req = PrintApprovalRequest::with('reviewer:id,name')->find($groupInfo['approved_request_id']);
            if ($req !== null && $req->isUsable()) {
                $nextNumber = ($groupInfo['print_count'] ?? 1) + 1;

                return [
                    'allowed' => true,
                    'is_copy' => true,
                    'next_print_number' => $nextNumber,
                    'authorization_type' => 'approved_request',
                    'copy_meta' => $this->buildCopyMeta(
                        $nextNumber,
                        $req->reviewer?->name,
                        $req->reviewed_at?->format('d/m/Y H:i'),
                        $req->reason,
                        'approved_request'
                    ),
                    'status_info' => $groupInfo,
                    'summary' => $summary,
                    'error' => null,
                ];
            }
        }

        $trimmedBypassReason = trim((string) $bypassReason);
        if ($user->can('bypass_print_limit') && $trimmedBypassReason !== '') {
            $nextNumber = ($groupInfo['print_count'] ?? 1) + 1;

            return [
                'allowed' => true,
                'is_copy' => true,
                'next_print_number' => $nextNumber,
                'authorization_type' => 'direct_bypass',
                'copy_meta' => $this->buildCopyMeta(
                    $nextNumber,
                    $user->name,
                    now()->format('d/m/Y H:i'),
                    $trimmedBypassReason,
                    'direct_bypass'
                ),
                'status_info' => $groupInfo,
                'summary' => $summary,
                'error' => null,
            ];
        }

        return [
            'allowed' => false,
            'is_copy' => true,
            'next_print_number' => ($groupInfo['print_count'] ?? 1) + 1,
            'authorization_type' => null,
            'copy_meta' => null,
            'status_info' => $groupInfo,
            'summary' => $summary,
            'error' => "{$group->label()} sudah pernah dicetak {$groupInfo['print_count']}x. Memerlukan izin cetak ulang dari Owner.",
        ];
    }

    /**
     * Konsumsi kuota cetak secara atomik (dengan database lock anti double-click).
     *
     * @return array<string, mixed>
     */
    public function consumePrintQuota(
        Model $printable,
        DocumentPrintGroup $group,
        string $documentFormat,
        User $user,
        ?string $approvalToken = null,
        ?string $bypassReason = null,
        ?string $ipAddress = null
    ): array {
        return DB::transaction(function () use ($printable, $group, $documentFormat, $user, $approvalToken, $bypassReason, $ipAddress): array {
            // Kunci baris dokumen utama agar tidak bisa lolos 2x pada klik bersamaan
            $printable->newQuery()
                ->whereKey($printable->getKey())
                ->lockForUpdate()
                ->first();

            $this->expireStaleApprovals($printable);

            if ($group === DocumentPrintGroup::Paket) {
                return $this->consumePaketLocked($printable, $documentFormat, $user, $approvalToken, $bypassReason, $ipAddress);
            }

            return $this->consumeSingleGroupLocked($printable, $group, $documentFormat, $user, $approvalToken, $bypassReason, $ipAddress);
        });
    }

    /**
     * Staff mengajukan izin cetak ulang online ke Owner / Approver.
     */
    public function requestApproval(
        Model $printable,
        DocumentPrintGroup $group,
        User $requester,
        string $reason
    ): PrintApprovalRequest {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('Alasan cetak ulang minimal 3 karakter.');
        }

        $this->expireStaleApprovals($printable);

        $existingPending = PrintApprovalRequest::query()
            ->where('printable_type', $printable->getMorphClass())
            ->where('printable_id', $printable->getKey())
            ->where('document_group', $group->value)
            ->where('status', PrintApprovalStatus::Pending->value)
            ->first();

        if ($existingPending !== null) {
            $existingPending->update([
                'requested_by' => $requester->id,
                'reason' => $cleanReason,
            ]);

            return $existingPending->fresh(['requester', 'printable']);
        }

        $request = PrintApprovalRequest::create([
            'printable_type' => $printable->getMorphClass(),
            'printable_id' => $printable->getKey(),
            'document_group' => $group->value,
            'requested_by' => $requester->id,
            'reason' => $cleanReason,
            'status' => PrintApprovalStatus::Pending->value,
        ]);

        $docLabel = $group->label();
        $noDoc = $this->resolveDocumentCode($printable);

        $this->activityLog->log(
            'reprint_requested',
            "{$requester->name} mengajukan izin cetak ulang {$docLabel} untuk {$noDoc}. Alasan: {$cleanReason}",
            $printable,
            null,
            [
                'request_id' => $request->id,
                'document_group' => $group->value,
                'reason' => $cleanReason,
            ],
            null,
            $requester->id
        );

        return $request->load(['requester', 'printable']);
    }

    /**
     * Owner / Approver menyetujui permintaan cetak ulang (+1 kuota 24 jam & menerbitkan Kode Token 6 Digit).
     */
    public function approveRequest(
        PrintApprovalRequest $request,
        User $reviewer,
        ?string $reviewNote = null,
        int $validHours = 24
    ): PrintApprovalRequest {
        if (! $reviewer->can('approve_reprint_requests')) {
            throw new RuntimeException('Anda tidak memiliki hak akses untuk menyetujui izin cetak ulang.');
        }

        return DB::transaction(function () use ($request, $reviewer, $reviewNote, $validHours): PrintApprovalRequest {
            $locked = PrintApprovalRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PrintApprovalStatus::Pending) {
                throw new RuntimeException('Permintaan ini sudah diproses sebelumnya.');
            }

            $token = $this->generateUniqueSixDigitToken();

            $locked->update([
                'status' => PrintApprovalStatus::Approved->value,
                'approval_token' => $token,
                'reviewed_by' => $reviewer->id,
                'review_note' => filled($reviewNote) ? trim((string) $reviewNote) : null,
                'reviewed_at' => now(),
                'expires_at' => now()->addHours(max(1, $validHours)),
            ]);

            $printable = $locked->printable;
            $noDoc = $printable ? $this->resolveDocumentCode($printable) : '#'.$locked->printable_id;

            $this->activityLog->log(
                'reprint_approved',
                "{$reviewer->name} menyetujui izin cetak ulang {$locked->document_group->label()} untuk {$noDoc} (berlaku {$validHours} jam).",
                $printable,
                ['status' => PrintApprovalStatus::Pending->value],
                [
                    'request_id' => $locked->id,
                    'status' => PrintApprovalStatus::Approved->value,
                    'expires_at' => $locked->expires_at?->toDateTimeString(),
                ],
                null,
                $reviewer->id
            );

            return $locked->fresh(['requester', 'reviewer', 'printable']);
        });
    }

    /**
     * Owner / Approver menolak permintaan cetak ulang.
     */
    public function rejectRequest(
        PrintApprovalRequest $request,
        User $reviewer,
        ?string $reviewNote = null
    ): PrintApprovalRequest {
        if (! $reviewer->can('approve_reprint_requests')) {
            throw new RuntimeException('Anda tidak memiliki hak akses untuk menolak izin cetak ulang.');
        }

        return DB::transaction(function () use ($request, $reviewer, $reviewNote): PrintApprovalRequest {
            $locked = PrintApprovalRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PrintApprovalStatus::Pending) {
                throw new RuntimeException('Permintaan ini sudah diproses sebelumnya.');
            }

            $cleanNote = filled($reviewNote) ? trim((string) $reviewNote) : 'Ditolak oleh approver';

            $locked->update([
                'status' => PrintApprovalStatus::Rejected->value,
                'reviewed_by' => $reviewer->id,
                'review_note' => $cleanNote,
                'reviewed_at' => now(),
            ]);

            $printable = $locked->printable;
            $noDoc = $printable ? $this->resolveDocumentCode($printable) : '#'.$locked->printable_id;

            $this->activityLog->log(
                'reprint_rejected',
                "{$reviewer->name} menolak izin cetak ulang {$locked->document_group->label()} untuk {$noDoc}. Catatan: {$cleanNote}",
                $printable,
                ['status' => PrintApprovalStatus::Pending->value],
                [
                    'request_id' => $locked->id,
                    'status' => PrintApprovalStatus::Rejected->value,
                    'review_note' => $cleanNote,
                ],
                null,
                $reviewer->id
            );

            return $locked->fresh(['requester', 'reviewer', 'printable']);
        });
    }

    /**
     * Owner / Approver membuat Kode Token 6 Digit sekali pakai secara proaktif (tanpa menunggu pengajuan kasir).
     */
    public function createQuickToken(
        Model $printable,
        DocumentPrintGroup $group,
        User $approver,
        string $reason,
        int $validHours = 24
    ): PrintApprovalRequest {
        if (! $approver->can('approve_reprint_requests')) {
            throw new RuntimeException('Anda tidak memiliki hak akses untuk membuat kode token cetak ulang.');
        }

        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('Alasan pembuatan token minimal 3 karakter.');
        }

        $token = $this->generateUniqueSixDigitToken();

        $request = PrintApprovalRequest::create([
            'printable_type' => $printable->getMorphClass(),
            'printable_id' => $printable->getKey(),
            'document_group' => $group->value,
            'requested_by' => $approver->id,
            'reason' => $cleanReason,
            'status' => PrintApprovalStatus::Approved->value,
            'approval_token' => $token,
            'reviewed_by' => $approver->id,
            'review_note' => 'Token cepat diterbitkan langsung oleh approver',
            'reviewed_at' => now(),
            'expires_at' => now()->addHours(max(1, $validHours)),
        ]);

        $noDoc = $this->resolveDocumentCode($printable);

        $this->activityLog->log(
            'reprint_token_created',
            "{$approver->name} menerbitkan kode token cetak ulang {$group->label()} untuk {$noDoc} (berlaku {$validHours} jam). Alasan: {$cleanReason}",
            $printable,
            null,
            [
                'request_id' => $request->id,
                'document_group' => $group->value,
                'expires_at' => $request->expires_at?->toDateTimeString(),
            ],
            null,
            $approver->id
        );

        return $request->load(['requester', 'reviewer', 'printable']);
    }

    /**
     * Konsumsi kuota untuk 1 grup dokumen (Nota atau Surat Jalan) di dalam transaksi terkunci.
     *
     * @return array<string, mixed>
     */
    private function consumeSingleGroupLocked(
        Model $printable,
        DocumentPrintGroup $group,
        string $documentFormat,
        User $user,
        ?string $approvalToken,
        ?string $bypassReason,
        ?string $ipAddress
    ): array {
        $morphClass = $printable->getMorphClass();
        $key = $printable->getKey();

        $existingCount = DocumentPrintLog::query()
            ->where('printable_type', $morphClass)
            ->where('printable_id', $key)
            ->where('document_group', $group->value)
            ->count();

        if ($existingCount === 0) {
            $log = $this->createPrintLog(
                $printable,
                $group,
                $documentFormat,
                1,
                $user,
                null,
                null,
                'original',
                null,
                $ipAddress
            );

            return [
                'allowed' => true,
                'is_copy' => false,
                'print_number' => 1,
                'log' => $log,
                'copy_meta' => $this->buildCopyMeta(1, null, $log->printed_at?->format('d/m/Y H:i'), null, 'original'),
                'error' => null,
            ];
        }

        $nextNumber = $existingCount + 1;
        $cleanToken = $this->normalizeToken($approvalToken);

        // 1. Jalur Kode Token OTP 6 Digit
        if ($cleanToken !== null) {
            $tokenRequest = $this->findUsableTokenRequest($printable, $group, $cleanToken, true);
            if ($tokenRequest === null) {
                $summary = $this->getStatusSummary($printable, $user);

                return [
                    'allowed' => false,
                    'error' => 'Kode token 6 digit tidak valid, bukan untuk dokumen ini, sudah digunakan, atau sudah kedaluwarsa.',
                    'status_info' => $summary[$group->value],
                    'summary' => $summary,
                ];
            }

            $tokenRequest->update([
                'status' => PrintApprovalStatus::Used->value,
                'used_by' => $user->id,
                'used_at' => now(),
            ]);

            $log = $this->createPrintLog(
                $printable,
                $group,
                $documentFormat,
                $nextNumber,
                $user,
                $tokenRequest->id,
                $tokenRequest->reviewed_by,
                'otp_token',
                $tokenRequest->reason,
                $ipAddress
            );

            return [
                'allowed' => true,
                'is_copy' => true,
                'print_number' => $nextNumber,
                'log' => $log,
                'copy_meta' => $this->buildCopyMeta(
                    $nextNumber,
                    $tokenRequest->reviewer?->name,
                    $log->printed_at?->format('d/m/Y H:i'),
                    $tokenRequest->reason,
                    'otp_token'
                ),
                'error' => null,
            ];
        }

        // 2. Jalur Izin Online yang Sudah Disetujui (Approved Request aktif)
        $approvedRequest = $this->findActiveApprovedRequest($printable, $group, true);
        if ($approvedRequest !== null) {
            $approvedRequest->update([
                'status' => PrintApprovalStatus::Used->value,
                'used_by' => $user->id,
                'used_at' => now(),
            ]);

            $log = $this->createPrintLog(
                $printable,
                $group,
                $documentFormat,
                $nextNumber,
                $user,
                $approvedRequest->id,
                $approvedRequest->reviewed_by,
                'approved_request',
                $approvedRequest->reason,
                $ipAddress
            );

            return [
                'allowed' => true,
                'is_copy' => true,
                'print_number' => $nextNumber,
                'log' => $log,
                'copy_meta' => $this->buildCopyMeta(
                    $nextNumber,
                    $approvedRequest->reviewer?->name,
                    $log->printed_at?->format('d/m/Y H:i'),
                    $approvedRequest->reason,
                    'approved_request'
                ),
                'error' => null,
            ];
        }

        // 3. Jalur Bypass Langsung (Owner / Akun dengan hak bypass_print_limit + wajib alasan)
        $trimmedReason = trim((string) $bypassReason);
        if ($user->can('bypass_print_limit') && $trimmedReason !== '') {
            $log = $this->createPrintLog(
                $printable,
                $group,
                $documentFormat,
                $nextNumber,
                $user,
                null,
                $user->id,
                'direct_bypass',
                $trimmedReason,
                $ipAddress
            );

            return [
                'allowed' => true,
                'is_copy' => true,
                'print_number' => $nextNumber,
                'log' => $log,
                'copy_meta' => $this->buildCopyMeta(
                    $nextNumber,
                    $user->name,
                    $log->printed_at?->format('d/m/Y H:i'),
                    $trimmedReason,
                    'direct_bypass'
                ),
                'error' => null,
            ];
        }

        $summary = $this->getStatusSummary($printable, $user);

        return [
            'allowed' => false,
            'error' => "{$group->label()} sudah pernah dicetak {$existingCount}x. Memerlukan izin cetak ulang dari Owner.",
            'status_info' => $summary[$group->value],
            'summary' => $summary,
        ];
    }

    /**
     * Konsumsi kuota untuk Paket 1-Klik (Struk Kasir + Surat Jalan sekaligus).
     *
     * @return array<string, mixed>
     */
    private function consumePaketLocked(
        Model $printable,
        string $documentFormat,
        User $user,
        ?string $approvalToken,
        ?string $bypassReason,
        ?string $ipAddress
    ): array {
        $morphClass = $printable->getMorphClass();
        $key = $printable->getKey();

        $notaCount = DocumentPrintLog::query()
            ->where('printable_type', $morphClass)
            ->where('printable_id', $key)
            ->where('document_group', DocumentPrintGroup::Nota->value)
            ->count();

        $sjCount = DocumentPrintLog::query()
            ->where('printable_type', $morphClass)
            ->where('printable_id', $key)
            ->where('document_group', DocumentPrintGroup::SuratJalan->value)
            ->count();

        // Kasus 1: Keduanya masih 0 -> Cetak Asli #1 untuk Nota & Surat Jalan
        if ($notaCount === 0 && $sjCount === 0) {
            $notaLog = $this->createPrintLog($printable, DocumentPrintGroup::Nota, $documentFormat, 1, $user, null, null, 'original', null, $ipAddress);
            $sjLog = $this->createPrintLog($printable, DocumentPrintGroup::SuratJalan, $documentFormat, 1, $user, null, null, 'original', null, $ipAddress);

            return [
                'allowed' => true,
                'is_copy' => false,
                'nota_copy_meta' => $this->buildCopyMeta(1, null, $notaLog->printed_at?->format('d/m/Y H:i'), null, 'original'),
                'sj_copy_meta' => $this->buildCopyMeta(1, null, $sjLog->printed_at?->format('d/m/Y H:i'), null, 'original'),
                'error' => null,
            ];
        }

        $notaLocked = $notaCount > 0;
        $sjLocked = $sjCount > 0;
        $cleanToken = $this->normalizeToken($approvalToken);

        // 1. Cek Token OTP 6 Digit
        if ($cleanToken !== null) {
            $allowedGroups = $notaLocked && $sjLocked
                ? [DocumentPrintGroup::Paket->value]
                : ($notaLocked
                    ? [DocumentPrintGroup::Paket->value, DocumentPrintGroup::Nota->value]
                    : [DocumentPrintGroup::Paket->value, DocumentPrintGroup::SuratJalan->value]);

            $tokenRequest = PrintApprovalRequest::query()
                ->with('reviewer:id,name')
                ->activeApproved()
                ->where('printable_type', $morphClass)
                ->where('printable_id', $key)
                ->where('approval_token', $cleanToken)
                ->whereIn('document_group', $allowedGroups)
                ->lockForUpdate()
                ->first();

            if ($tokenRequest === null) {
                $summary = $this->getStatusSummary($printable, $user);

                return [
                    'allowed' => false,
                    'error' => 'Kode token 6 digit tidak valid untuk paket cetak ini, sudah dipakai, atau sudah kedaluwarsa.',
                    'status_info' => $summary['paket'],
                    'summary' => $summary,
                ];
            }

            $tokenRequest->update([
                'status' => PrintApprovalStatus::Used->value,
                'used_by' => $user->id,
                'used_at' => now(),
            ]);

            $notaLog = $this->createPrintLog(
                $printable,
                DocumentPrintGroup::Nota,
                $documentFormat,
                $notaCount + 1,
                $user,
                $notaLocked ? $tokenRequest->id : null,
                $notaLocked ? $tokenRequest->reviewed_by : null,
                $notaLocked ? 'otp_token' : 'original',
                $notaLocked ? $tokenRequest->reason : null,
                $ipAddress
            );

            $sjLog = $this->createPrintLog(
                $printable,
                DocumentPrintGroup::SuratJalan,
                $documentFormat,
                $sjCount + 1,
                $user,
                $sjLocked ? $tokenRequest->id : null,
                $sjLocked ? $tokenRequest->reviewed_by : null,
                $sjLocked ? 'otp_token' : 'original',
                $sjLocked ? $tokenRequest->reason : null,
                $ipAddress
            );

            return [
                'allowed' => true,
                'is_copy' => true,
                'nota_copy_meta' => $this->buildCopyMeta($notaLog->print_number, $notaLocked ? $tokenRequest->reviewer?->name : null, $notaLog->printed_at?->format('d/m/Y H:i'), $notaLocked ? $tokenRequest->reason : null, $notaLog->authorization_type),
                'sj_copy_meta' => $this->buildCopyMeta($sjLog->print_number, $sjLocked ? $tokenRequest->reviewer?->name : null, $sjLog->printed_at?->format('d/m/Y H:i'), $sjLocked ? $tokenRequest->reason : null, $sjLog->authorization_type),
                'error' => null,
            ];
        }

        // 2. Cek Approved Request aktif (Paket atau masing-masing grup yang terkunci)
        $paketApproved = PrintApprovalRequest::query()
            ->with('reviewer:id,name')
            ->activeApproved()
            ->where('printable_type', $morphClass)
            ->where('printable_id', $key)
            ->where('document_group', DocumentPrintGroup::Paket->value)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($paketApproved !== null) {
            $paketApproved->update([
                'status' => PrintApprovalStatus::Used->value,
                'used_by' => $user->id,
                'used_at' => now(),
            ]);

            $notaLog = $this->createPrintLog($printable, DocumentPrintGroup::Nota, $documentFormat, $notaCount + 1, $user, $notaLocked ? $paketApproved->id : null, $notaLocked ? $paketApproved->reviewed_by : null, $notaLocked ? 'approved_request' : 'original', $notaLocked ? $paketApproved->reason : null, $ipAddress);
            $sjLog = $this->createPrintLog($printable, DocumentPrintGroup::SuratJalan, $documentFormat, $sjCount + 1, $user, $sjLocked ? $paketApproved->id : null, $sjLocked ? $paketApproved->reviewed_by : null, $sjLocked ? 'approved_request' : 'original', $sjLocked ? $paketApproved->reason : null, $ipAddress);

            return [
                'allowed' => true,
                'is_copy' => true,
                'nota_copy_meta' => $this->buildCopyMeta($notaLog->print_number, $notaLocked ? $paketApproved->reviewer?->name : null, $notaLog->printed_at?->format('d/m/Y H:i'), $notaLocked ? $paketApproved->reason : null, $notaLog->authorization_type),
                'sj_copy_meta' => $this->buildCopyMeta($sjLog->print_number, $sjLocked ? $paketApproved->reviewer?->name : null, $sjLog->printed_at?->format('d/m/Y H:i'), $sjLocked ? $paketApproved->reason : null, $sjLog->authorization_type),
                'error' => null,
            ];
        }

        $notaApproved = $notaLocked ? $this->findActiveApprovedRequest($printable, DocumentPrintGroup::Nota, true) : null;
        $sjApproved = $sjLocked ? $this->findActiveApprovedRequest($printable, DocumentPrintGroup::SuratJalan, true) : null;

        if ((! $notaLocked || $notaApproved !== null) && (! $sjLocked || $sjApproved !== null)) {
            if ($notaApproved !== null) {
                $notaApproved->update(['status' => PrintApprovalStatus::Used->value, 'used_by' => $user->id, 'used_at' => now()]);
            }
            if ($sjApproved !== null && $sjApproved->id !== $notaApproved?->id) {
                $sjApproved->update(['status' => PrintApprovalStatus::Used->value, 'used_by' => $user->id, 'used_at' => now()]);
            }

            $notaLog = $this->createPrintLog($printable, DocumentPrintGroup::Nota, $documentFormat, $notaCount + 1, $user, $notaApproved?->id, $notaApproved?->reviewed_by, $notaLocked ? 'approved_request' : 'original', $notaApproved?->reason, $ipAddress);
            $sjLog = $this->createPrintLog($printable, DocumentPrintGroup::SuratJalan, $documentFormat, $sjCount + 1, $user, $sjApproved?->id, $sjApproved?->reviewed_by, $sjLocked ? 'approved_request' : 'original', $sjApproved?->reason, $ipAddress);

            return [
                'allowed' => true,
                'is_copy' => true,
                'nota_copy_meta' => $this->buildCopyMeta($notaLog->print_number, $notaApproved?->reviewer?->name, $notaLog->printed_at?->format('d/m/Y H:i'), $notaApproved?->reason, $notaLog->authorization_type),
                'sj_copy_meta' => $this->buildCopyMeta($sjLog->print_number, $sjApproved?->reviewer?->name, $sjLog->printed_at?->format('d/m/Y H:i'), $sjApproved?->reason, $sjLog->authorization_type),
                'error' => null,
            ];
        }

        // 3. Jalur Bypass Langsung (Owner / Akun dengan bypass_print_limit)
        $trimmedReason = trim((string) $bypassReason);
        if ($user->can('bypass_print_limit') && $trimmedReason !== '') {
            $notaLog = $this->createPrintLog($printable, DocumentPrintGroup::Nota, $documentFormat, $notaCount + 1, $user, null, $notaLocked ? $user->id : null, $notaLocked ? 'direct_bypass' : 'original', $notaLocked ? $trimmedReason : null, $ipAddress);
            $sjLog = $this->createPrintLog($printable, DocumentPrintGroup::SuratJalan, $documentFormat, $sjCount + 1, $user, null, $sjLocked ? $user->id : null, $sjLocked ? 'direct_bypass' : 'original', $sjLocked ? $trimmedReason : null, $ipAddress);

            return [
                'allowed' => true,
                'is_copy' => true,
                'nota_copy_meta' => $this->buildCopyMeta($notaLog->print_number, $notaLocked ? $user->name : null, $notaLog->printed_at?->format('d/m/Y H:i'), $notaLocked ? $trimmedReason : null, $notaLog->authorization_type),
                'sj_copy_meta' => $this->buildCopyMeta($sjLog->print_number, $sjLocked ? $user->name : null, $sjLog->printed_at?->format('d/m/Y H:i'), $sjLocked ? $trimmedReason : null, $sjLog->authorization_type),
                'error' => null,
            ];
        }

        $summary = $this->getStatusSummary($printable, $user);
        $lockedParts = [];
        if ($notaLocked) {
            $lockedParts[] = "Faktur/Struk ({$notaCount}x)";
        }
        if ($sjLocked) {
            $lockedParts[] = "Surat Jalan ({$sjCount}x)";
        }

        return [
            'allowed' => false,
            'error' => 'Paket cetak terkunci karena '.implode(' & ', $lockedParts).' sudah pernah dicetak. Memerlukan izin cetak ulang dari Owner.',
            'status_info' => $summary['paket'],
            'summary' => $summary,
        ];
    }

    /**
     * @param  Collection<int, DocumentPrintLog>  $logs
     * @param  Collection<int, PrintApprovalRequest>  $requests
     * @return array<string, mixed>
     */
    private function buildGroupStatus(
        DocumentPrintGroup $group,
        Collection $logs,
        Collection $requests,
        bool $canBypass
    ): array {
        $groupLogs = $logs->where('document_group', $group);
        $printCount = $groupLogs->count();
        $lastLog = $groupLogs->first();

        $pendingReq = $requests->first(
            fn (PrintApprovalRequest $r): bool => $r->status === PrintApprovalStatus::Pending
                && in_array($r->document_group, [$group, DocumentPrintGroup::Paket], true)
        );

        $approvedReq = $requests->first(
            fn (PrintApprovalRequest $r): bool => $r->isUsable()
                && in_array($r->document_group, [$group, DocumentPrintGroup::Paket], true)
        );

        $locked = $printCount > 0;

        return [
            'document_group' => $group->value,
            'document_label' => $group->label(),
            'print_count' => $printCount,
            'locked' => $locked,
            'can_print_now' => ! $locked || $approvedReq !== null,
            'has_pending_request' => $pendingReq !== null,
            'pending_request_id' => $pendingReq?->id,
            'pending_reason' => $pendingReq?->reason,
            'has_approved_request' => $approvedReq !== null,
            'approved_request_id' => $approvedReq?->id,
            'approved_expires_at' => $approvedReq?->expires_at?->format('d/m/Y H:i'),
            'approved_by_name' => $approvedReq?->reviewer?->name,
            'can_bypass' => $canBypass,
            'last_printed_at' => $lastLog?->printed_at?->format('d/m/Y H:i'),
            'last_printed_by' => $lastLog?->printer?->name,
            'last_format_label' => $lastLog?->formatLabel(),
        ];
    }

    private function findUsableTokenRequest(
        Model $printable,
        DocumentPrintGroup $group,
        string $cleanToken,
        bool $forUpdate = false
    ): ?PrintApprovalRequest {
        $query = PrintApprovalRequest::query()
            ->with('reviewer:id,name')
            ->activeApproved()
            ->where('printable_type', $printable->getMorphClass())
            ->where('printable_id', $printable->getKey())
            ->where('approval_token', $cleanToken)
            ->whereIn('document_group', [$group->value, DocumentPrintGroup::Paket->value]);

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function findActiveApprovedRequest(
        Model $printable,
        DocumentPrintGroup $group,
        bool $forUpdate = false
    ): ?PrintApprovalRequest {
        $query = PrintApprovalRequest::query()
            ->with('reviewer:id,name')
            ->activeApproved()
            ->where('printable_type', $printable->getMorphClass())
            ->where('printable_id', $printable->getKey())
            ->whereIn('document_group', [$group->value, DocumentPrintGroup::Paket->value])
            ->orderBy('id');

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function createPrintLog(
        Model $printable,
        DocumentPrintGroup $group,
        string $documentFormat,
        int $printNumber,
        User $user,
        ?int $approvalRequestId,
        ?int $approvedBy,
        string $authorizationType,
        ?string $reason,
        ?string $ipAddress
    ): DocumentPrintLog {
        $log = DocumentPrintLog::create([
            'printable_type' => $printable->getMorphClass(),
            'printable_id' => $printable->getKey(),
            'document_group' => $group->value,
            'document_format' => $documentFormat,
            'print_number' => $printNumber,
            'printed_by' => $user->id,
            'approval_request_id' => $approvalRequestId,
            'approved_by' => $approvedBy,
            'authorization_type' => $authorizationType,
            'reason' => $reason,
            'ip_address' => $ipAddress,
            'printed_at' => now(),
        ]);

        $noDoc = $this->resolveDocumentCode($printable);
        $action = $printNumber > 1 ? 'print_copy' : 'print_original';
        $copyTag = $printNumber > 1 ? "COPY #{$printNumber}" : 'ASLI (#1)';
        $reasonSuffix = filled($reason) ? " | Alasan: {$reason}" : '';

        $this->activityLog->log(
            $action,
            "{$user->name} mencetak {$log->formatLabel()} ({$copyTag}) untuk {$noDoc}{$reasonSuffix}",
            $printable,
            null,
            [
                'document_group' => $group->value,
                'document_format' => $documentFormat,
                'print_number' => $printNumber,
                'authorization_type' => $authorizationType,
                'approved_by' => $approvedBy,
                'reason' => $reason,
            ],
            null,
            $user->id
        );

        return $log->load(['printer:id,name', 'approver:id,name']);
    }

    /**
     * @return array{
     *     is_copy: bool,
     *     print_number: int,
     *     approved_by: ?string,
     *     printed_at: ?string,
     *     reason: ?string,
     *     authorization_type: string
     * }
     */
    private function buildCopyMeta(
        int $printNumber,
        ?string $approvedBy,
        ?string $printedAt,
        ?string $reason,
        string $authorizationType
    ): array {
        return [
            'is_copy' => $printNumber > 1,
            'print_number' => $printNumber,
            'approved_by' => $approvedBy,
            'printed_at' => $printedAt,
            'reason' => $reason,
            'authorization_type' => $authorizationType,
        ];
    }

    private function normalizeToken(?string $token): ?string
    {
        if (! filled($token)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $token);

        return $digits !== '' ? $digits : null;
    }

    private function generateUniqueSixDigitToken(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $exists = PrintApprovalRequest::query()
                ->where('approval_token', $code)
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function resolveDocumentCode(Model $printable): string
    {
        return (string) (
            $printable->no_penjualan
            ?? $printable->no_pembayaran
            ?? $printable->no_pembelian
            ?? '#'.$printable->getKey()
        );
    }
}
