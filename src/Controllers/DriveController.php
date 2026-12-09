<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Services\ActivityLogService;
use App\Services\CacheService;
use App\Services\AuthService;
use App\Services\DownloadService;
use App\Services\ShareService;
use App\Services\StorageService;
use App\Services\WebhookService;

class DriveController
{
    public static function invalidateUserDriveCache(int $userId): void
    {
        CacheService::delete("user:files_cnt:{$userId}");
        CacheService::delete("user:folders_cnt:{$userId}");
        CacheService::delete("user:shared_cnt:{$userId}");
        CacheService::delete("user:trash_summary:{$userId}");
        CacheService::delete("user:storage_breakdown:{$userId}");
        CacheService::delete("user:log_stats:{$userId}");
        CacheService::delete("users:share_list:{$userId}");
    }

    public function __construct()
    {
        if (!AuthService::check()) {
            header('Location: ?action=login');
            exit;
        }
    }

    public function index(): void
    {
        $userId = (int) AuthService::id();
        $user = AuthService::user();
        $activeTab = $_GET['tab'] ?? 'my_drive';
        $folderId = isset($_GET['folder']) && is_numeric($_GET['folder']) ? (int) $_GET['folder'] : null;
        $search = trim($_GET['q'] ?? '');

        $db = Database::getConnection();

        // 1. Info storage quota
        $storageUsed = (int) ($user['storage_used'] ?? 0);
        $storageQuota = (int) ($user['storage_quota'] ?? 5368709120);
        $quotaPercentage = $storageQuota > 0 ? min(100, round(($storageUsed / $storageQuota) * 100, 1)) : 0;

        // 2. Daftar user lain untuk modal direct share
        $allOtherUsers = CacheService::remember("users:share_list:{$userId}", 120, function () use ($userId) {
            return ShareService::getAllUsersExcept($userId);
        });

        $folders = [];
        $files = [];
        $sharedWithMeFiles = ShareService::getFilesSharedWithUser($userId);
        $sharedWithMeCount = count($sharedWithMeFiles);
        $myPublicShares = ShareService::getUserPublicShares($userId);
        $myPublicSharesCount = count($myPublicShares);
        $breadcrumbs = [['id' => null, 'name' => 'Drive Saya']];
        $activityLogs = [];
        $activityTotal = 0;
        $activityStats = [];
        $filterAction = 'all';
        $logPage = 1;
        $logLimit = 50;

        if ($activeTab === 'my_shares') {
            $breadcrumbs = [['id' => null, 'name' => 'Tautan Publik Saya']];
            if (!empty($search)) {
                $myPublicShares = array_filter($myPublicShares, function ($item) use ($search) {
                    return stripos($item['original_name'], $search) !== false || stripos($item['share_token'], $search) !== false;
                });
                $myPublicShares = array_values($myPublicShares);
            }
            $files = [];
            $folders = [];
        } elseif ($activeTab === 'storage_analyzer') {
            $breadcrumbs = [['id' => null, 'name' => 'Analisis Penyimpanan & Berkas Terbesar']];
            $largestQuery = "
                SELECT f.id, f.folder_id, f.original_name, f.storage_filename, f.storage_path, f.mime_type, f.file_size, f.created_at,
                       fld.name as folder_name,
                       s.share_token, s.is_active as is_shared, (s.password_hash IS NOT NULL AND s.password_hash != '') as has_password,
                       s.expires_at, s.download_count, s.max_downloads,
                       (SELECT COUNT(*) FROM user_shares us WHERE us.file_id = f.id) as user_shares_count
                FROM files f
                LEFT JOIN folders fld ON f.folder_id = fld.id
                LEFT JOIN share_links s ON f.id = s.file_id AND s.is_active = 1
                WHERE f.user_id = :user_id AND f.deleted_at IS NULL
                ORDER BY f.file_size DESC
                LIMIT 25
            ";
            $largestStmt = $db->prepare($largestQuery);
            $largestStmt->execute([':user_id' => $userId]);
            $files = $largestStmt->fetchAll();
            $folders = [];
        } elseif ($activeTab === 'shared_with_me') {
            // Tab Dibagikan ke Saya
            $breadcrumbs = [['id' => null, 'name' => 'Dibagikan ke Saya']];
            if (!empty($search)) {
                $sharedWithMeFiles = array_filter($sharedWithMeFiles, function ($item) use ($search) {
                    return stripos($item['original_name'], $search) !== false || stripos($item['shared_by_username'], $search) !== false;
                });
            }
            $files = array_values($sharedWithMeFiles);
            $folders = [];
        } elseif ($activeTab === 'recent') {
            // Tab Terbaru (50 berkas terbaru yang tidak di tempat sampah)
            $recentQuery = "
                SELECT f.id, f.original_name, f.storage_filename, f.storage_path, f.mime_type, f.file_size, f.created_at,
                       s.share_token, s.is_active as is_shared, (s.password_hash IS NOT NULL AND s.password_hash != '') as has_password,
                       s.expires_at, s.download_count, s.max_downloads,
                       (SELECT COUNT(*) FROM user_shares us WHERE us.file_id = f.id) as user_shares_count
                FROM files f
                LEFT JOIN share_links s ON f.id = s.file_id AND s.is_active = 1
                WHERE f.user_id = :user_id AND f.deleted_at IS NULL
                ORDER BY f.created_at DESC
                LIMIT 50
            ";
            $recentStmt = $db->prepare($recentQuery);
            $recentStmt->execute([':user_id' => $userId]);
            $files = $recentStmt->fetchAll();
            $folders = [];
        } elseif ($activeTab === 'starred') {
            $breadcrumbs = [['id' => null, 'name' => 'Berbintang']];
            $files = [];
            $folders = [];
        } elseif ($activeTab === 'trash') {
            // Tab Sampah (Recycle Bin)
            $breadcrumbs = [['id' => null, 'name' => 'Keranjang Sampah']];

            // Ambil subfolder yang dihapus
            $trashFoldersStmt = $db->prepare("
                SELECT folders.id, folders.name, folders.updated_at, folders.deleted_at,
                       (SELECT COUNT(*) FROM files f WHERE f.folder_id = folders.id) as files_count,
                       (SELECT COUNT(*) FROM folders sub WHERE sub.parent_id = folders.id) as subfolders_count
                FROM folders
                WHERE folders.user_id = :user_id AND folders.deleted_at IS NOT NULL
                ORDER BY folders.deleted_at DESC
            ");
            $trashFoldersStmt->execute([':user_id' => $userId]);
            $folders = $trashFoldersStmt->fetchAll();

            // Ambil file yang dihapus
            $trashFilesStmt = $db->prepare("
                SELECT f.id, f.original_name, f.storage_filename, f.storage_path, f.mime_type, f.file_size, f.created_at, f.deleted_at,
                       0 as is_shared, 0 as has_password, NULL as share_token, 0 as user_shares_count
                FROM files f
                WHERE f.user_id = :user_id AND f.deleted_at IS NOT NULL
                ORDER BY f.deleted_at DESC
            ");
            $trashFilesStmt->execute([':user_id' => $userId]);
            $files = $trashFilesStmt->fetchAll();
        } elseif ($activeTab === 'activity_logs') {
            // Tab Log Aktivitas & Riwayat Unduhan (Audit Trail)
            $breadcrumbs = [['id' => null, 'name' => 'Log Aktivitas & Riwayat Unduhan']];
            $filterAction = trim($_GET['action_type'] ?? 'all');
            $logPage = max(1, (int) ($_GET['log_page'] ?? 1));
            $logLimit = max(10, min(100, (int) ($_GET['log_limit'] ?? 50)));
            $logOffset = ($logPage - 1) * $logLimit;

            $activityLogs = ActivityLogService::getUserLogs($userId, $logLimit, $logOffset, $filterAction, $search);
            $activityTotal = ActivityLogService::countUserLogs($userId, $filterAction, $search);
            $activityStats = ActivityLogService::getUserLogStats($userId);
            $files = [];
            $folders = [];
        } else {
            // Tab Drive Saya (Default)
            $currentFolder = null;
            if ($folderId !== null) {
                $folderStmt = $db->prepare("SELECT id, name, parent_id FROM folders WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL");
                $folderStmt->execute([':id' => $folderId, ':user_id' => $userId]);
                $currentFolder = $folderStmt->fetch();

                if (!$currentFolder) {
                    header('Location: ?action=drive');
                    exit;
                }

                // Bangun hierarki breadcrumb
                $trail = [];
                $tempFolder = $currentFolder;
                while ($tempFolder) {
                    array_unshift($trail, ['id' => $tempFolder['id'], 'name' => $tempFolder['name']]);
                    if ($tempFolder['parent_id'] !== null) {
                        $parentStmt = $db->prepare("SELECT id, name, parent_id FROM folders WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL");
                        $parentStmt->execute([':id' => $tempFolder['parent_id'], ':user_id' => $userId]);
                        $tempFolder = $parentStmt->fetch();
                    } else {
                        $tempFolder = null;
                    }
                }
                $breadcrumbs = array_merge($breadcrumbs, $trail);
            }

            // Ambil subfolder aktif beserta jumlah isinya
            if (!empty($search)) {
                $folderQuery = "
                    SELECT folders.id, folders.name, folders.updated_at,
                           (SELECT COUNT(*) FROM files f WHERE f.folder_id = folders.id AND f.deleted_at IS NULL) as files_count,
                           (SELECT COUNT(*) FROM folders sub WHERE sub.parent_id = folders.id AND sub.deleted_at IS NULL) as subfolders_count
                    FROM folders
                    WHERE folders.user_id = :user_id AND folders.deleted_at IS NULL AND folders.name LIKE :search
                    ORDER BY folders.name ASC
                ";
                $folderParams = [':user_id' => $userId, ':search' => "%{$search}%"];
            } else {
                if ($folderId === null) {
                    $folderQuery = "
                        SELECT folders.id, folders.name, folders.updated_at,
                               (SELECT COUNT(*) FROM files f WHERE f.folder_id = folders.id AND f.deleted_at IS NULL) as files_count,
                               (SELECT COUNT(*) FROM folders sub WHERE sub.parent_id = folders.id AND sub.deleted_at IS NULL) as subfolders_count
                        FROM folders
                        WHERE folders.user_id = :user_id AND folders.deleted_at IS NULL AND folders.parent_id IS NULL
                        ORDER BY folders.name ASC
                    ";
                    $folderParams = [':user_id' => $userId];
                } else {
                    $folderQuery = "
                        SELECT folders.id, folders.name, folders.updated_at,
                               (SELECT COUNT(*) FROM files f WHERE f.folder_id = folders.id AND f.deleted_at IS NULL) as files_count,
                               (SELECT COUNT(*) FROM folders sub WHERE sub.parent_id = folders.id AND sub.deleted_at IS NULL) as subfolders_count
                        FROM folders
                        WHERE folders.user_id = :user_id AND folders.deleted_at IS NULL AND folders.parent_id = :parent_id
                        ORDER BY folders.name ASC
                    ";
                    $folderParams = [':user_id' => $userId, ':parent_id' => $folderId];
                }
            }
            $foldersStmt = $db->prepare($folderQuery);
            $foldersStmt->execute($folderParams);
            $folders = $foldersStmt->fetchAll();

            // Ambil file aktif
            if (!empty($search)) {
                $fileQuery = "
                    SELECT f.id, f.original_name, f.storage_filename, f.storage_path, f.mime_type, f.file_size, f.created_at,
                           s.share_token, s.is_active as is_shared, (s.password_hash IS NOT NULL AND s.password_hash != '') as has_password,
                           s.expires_at, s.download_count, s.max_downloads,
                           (SELECT COUNT(*) FROM user_shares us WHERE us.file_id = f.id) as user_shares_count
                    FROM files f
                    LEFT JOIN share_links s ON f.id = s.file_id AND s.is_active = 1
                    WHERE f.user_id = :user_id AND f.deleted_at IS NULL AND f.original_name LIKE :search
                    ORDER BY f.created_at DESC
                ";
                $fileParams = [':user_id' => $userId, ':search' => "%{$search}%"];
            } else {
                if ($folderId === null) {
                    $fileQuery = "
                        SELECT f.id, f.original_name, f.storage_filename, f.storage_path, f.mime_type, f.file_size, f.created_at,
                               s.share_token, s.is_active as is_shared, (s.password_hash IS NOT NULL AND s.password_hash != '') as has_password,
                               s.expires_at, s.download_count, s.max_downloads,
                               (SELECT COUNT(*) FROM user_shares us WHERE us.file_id = f.id) as user_shares_count
                        FROM files f
                        LEFT JOIN share_links s ON f.id = s.file_id AND s.is_active = 1
                        WHERE f.user_id = :user_id AND f.deleted_at IS NULL AND f.folder_id IS NULL
                        ORDER BY f.created_at DESC
                    ";
                    $fileParams = [':user_id' => $userId];
                } else {
                    $fileQuery = "
                        SELECT f.id, f.original_name, f.storage_filename, f.storage_path, f.mime_type, f.file_size, f.created_at,
                               s.share_token, s.is_active as is_shared, (s.password_hash IS NOT NULL AND s.password_hash != '') as has_password,
                               s.expires_at, s.download_count, s.max_downloads,
                               (SELECT COUNT(*) FROM user_shares us WHERE us.file_id = f.id) as user_shares_count
                        FROM files f
                        LEFT JOIN share_links s ON f.id = s.file_id AND s.is_active = 1
                        WHERE f.user_id = :user_id AND f.deleted_at IS NULL AND f.folder_id = :folder_id
                        ORDER BY f.created_at DESC
                    ";
                    $fileParams = [':user_id' => $userId, ':folder_id' => $folderId];
                }
            }
            $filesStmt = $db->prepare($fileQuery);
            $filesStmt->execute($fileParams);
            $files = $filesStmt->fetchAll();
        }

        // Summary Counts for Modern Dashboard Overview (Cached in Redis for high-speed responsiveness)
        $totalFilesCount = (int) CacheService::remember("user:files_cnt:{$userId}", 60, function () use ($db, $userId) {
            return (int) $db->query("SELECT COUNT(*) FROM files WHERE user_id = {$userId} AND deleted_at IS NULL")->fetchColumn();
        });

        $totalFoldersCount = (int) CacheService::remember("user:folders_cnt:{$userId}", 60, function () use ($db, $userId) {
            return (int) $db->query("SELECT COUNT(*) FROM folders WHERE user_id = {$userId} AND deleted_at IS NULL")->fetchColumn();
        });

        $totalSharedCount = (int) CacheService::remember("user:shared_cnt:{$userId}", 60, function () use ($db, $userId) {
            return (int) $db->query("
                SELECT (
                    (SELECT COUNT(*) FROM share_links WHERE user_id = {$userId} AND is_active = 1) +
                    (SELECT COUNT(*) FROM user_shares WHERE shared_by_user_id = {$userId} OR shared_with_user_id = {$userId})
                )
            ")->fetchColumn();
        });

        $trashSummary = CacheService::remember("user:trash_summary:{$userId}", 60, function () use ($db, $userId) {
            $trashSummaryStmt = $db->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(file_size), 0) as total_bytes FROM files WHERE user_id = :user_id AND deleted_at IS NOT NULL");
            $trashSummaryStmt->execute([':user_id' => $userId]);
            return $trashSummaryStmt->fetch() ?: ['cnt' => 0, 'total_bytes' => 0];
        });

        $storageBreakdown = CacheService::remember("user:storage_breakdown:{$userId}", 120, function () use ($userId) {
            return StorageService::getStorageCategoryBreakdown($userId);
        });
        $csrfToken = AuthService::csrfToken();

        require_once dirname(__DIR__) . '/Views/drive/index.php';
    }

    public function createFolder(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $name = trim($_POST['name'] ?? '');
        $parentId = !empty($_POST['parent_id']) && is_numeric($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;

        if (empty($name)) {
            $this->respondJson(['success' => false, 'error' => 'Nama folder tidak boleh kosong.']);
            return;
        }

        $db = Database::getConnection();
        if ($parentId === null) {
            $checkStmt = $db->prepare("SELECT id FROM folders WHERE user_id = :user_id AND parent_id IS NULL AND name = :name");
            $checkStmt->execute([':user_id' => $userId, ':name' => $name]);
        } else {
            $checkStmt = $db->prepare("SELECT id FROM folders WHERE user_id = :user_id AND parent_id = :parent_id AND name = :name");
            $checkStmt->execute([':user_id' => $userId, ':parent_id' => $parentId, ':name' => $name]);
        }

        if ($checkStmt->fetch()) {
            $this->respondJson(['success' => false, 'error' => 'Folder dengan nama ini sudah ada.']);
            return;
        }

        $insertStmt = $db->prepare("INSERT INTO folders (user_id, parent_id, name) VALUES (:user_id, :parent_id, :name)");
        $insertStmt->execute([':user_id' => $userId, ':parent_id' => $parentId, ':name' => $name]);

        ActivityLogService::log($userId, 'create_folder', $name, $parentId ? "Di dalam subfolder ID: {$parentId}" : "Di folder utama (Root)");

        $this->respondJson(['success' => true]);
    }

    /**
     * Resolve folder path bertingkat (e.g. "Proyek/Dokumen/Desain") di bawah parent folder saat ini.
     * Mengembalikan ID folder terdalam secara otomatis.
     */
    private function resolveFolderPath(int $userId, ?int $baseFolderId, string $relativePath): ?int
    {
        $cleanPath = trim(str_replace('\\', '/', $relativePath), '/');
        if (empty($cleanPath) || $cleanPath === '.') {
            return $baseFolderId;
        }

        $parts = array_filter(explode('/', $cleanPath), fn($p) => trim($p) !== '' && $p !== '.');
        if (empty($parts)) {
            return $baseFolderId;
        }

        $db = Database::getConnection();
        $currentParentId = $baseFolderId;

        foreach ($parts as $folderName) {
            $folderName = trim($folderName);
            if (empty($folderName) || $folderName === '..') {
                continue;
            }

            if (mb_strlen($folderName) > 100) {
                $folderName = mb_substr($folderName, 0, 100);
            }

            if ($currentParentId === null) {
                $checkStmt = $db->prepare("SELECT id FROM folders WHERE user_id = :user_id AND parent_id IS NULL AND name = :name AND deleted_at IS NULL LIMIT 1");
                $checkStmt->execute([':user_id' => $userId, ':name' => $folderName]);
            } else {
                $checkStmt = $db->prepare("SELECT id FROM folders WHERE user_id = :user_id AND parent_id = :parent_id AND name = :name AND deleted_at IS NULL LIMIT 1");
                $checkStmt->execute([':user_id' => $userId, ':parent_id' => $currentParentId, ':name' => $folderName]);
            }

            $existingId = $checkStmt->fetchColumn();
            if ($existingId) {
                $currentParentId = (int) $existingId;
            } else {
                $insertStmt = $db->prepare("INSERT INTO folders (user_id, parent_id, name) VALUES (:user_id, :parent_id, :name)");
                $insertStmt->execute([
                    ':user_id'   => $userId,
                    ':parent_id' => $currentParentId,
                    ':name'      => $folderName
                ]);
                $currentParentId = (int) $db->lastInsertId();
            }
        }

        return $currentParentId;
    }

    public function upload(): void
    {
        try {
            $this->validateCsrf();
            $userId = (int) AuthService::id();
            $folderId = !empty($_POST['folder_id']) && is_numeric($_POST['folder_id']) ? (int) $_POST['folder_id'] : null;
            $relativePath = trim($_POST['relative_path'] ?? '');
            if (!empty($relativePath)) {
                $folderId = $this->resolveFolderPath($userId, $folderId, dirname($relativePath));
            }

            if (!isset($_FILES['file'])) {
                $this->respondJson(['success' => false, 'error' => 'Tidak ada berkas yang diterima.']);
                return;
            }

            $result = StorageService::storeUploadedFile($_FILES['file'], $userId, $folderId);
            $this->respondJson($result);
        } catch (\Throwable $e) {
            $this->respondJson([
                'success' => false,
                'error' => 'Gagal mengunggah berkas: ' . $e->getMessage()
            ]);
        }
    }

    public function checkUploadChunks(): void
    {
        try {
            $this->validateCsrf();
            $userId = (int) AuthService::id();

            $uploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['upload_id'] ?? '');
            $totalChunks = isset($_POST['total_chunks']) ? (int) $_POST['total_chunks'] : 0;
            $totalSize = isset($_POST['total_size']) ? (int) $_POST['total_size'] : 0;

            if (empty($uploadId) || $totalChunks <= 0) {
                $this->respondJson(['success' => false, 'error' => 'Parameter potongan berkas tidak lengkap.']);
                return;
            }

            // Validasi kuota penyimpanan pengguna
            $user = AuthService::user();
            if ($user && ($user['storage_used'] + $totalSize) > $user['storage_quota']) {
                $this->respondJson(['success' => false, 'error' => 'Kapasitas penyimpanan Anda tidak mencukupi untuk berkas ini.']);
                return;
            }

            // Auto-cleanup chunk nganggur > 3 hari secara probabilistik agar disk tidak menumpuk
            if (random_int(1, 25) === 1) {
                StorageService::cleanOldChunks(259200);
            }

            $chunkBaseDir = StorageService::getChunkDir();
            $metaPath = $chunkBaseDir . DIRECTORY_SEPARATOR . $uploadId . '.meta.json';
            $targetTemp = $chunkBaseDir . DIRECTORY_SEPARATOR . $uploadId . '.part';

            $existingChunks = [];
            if (file_exists($metaPath) && file_exists($targetTemp)) {
                @touch($metaPath);
                @touch($targetTemp);
                $meta = json_decode((string)file_get_contents($metaPath), true);
                if (is_array($meta) && isset($meta['chunks']) && is_array($meta['chunks'])) {
                    $existingChunks = array_values(array_unique(array_map('intval', $meta['chunks'])));
                }
            }

            $this->respondJson([
                'success' => true,
                'upload_id' => $uploadId,
                'existing_chunks' => $existingChunks,
                'total_existing' => count($existingChunks),
                'total_chunks' => $totalChunks
            ]);
        } catch (\Throwable $e) {
            $this->respondJson([
                'success' => false,
                'error' => 'Gagal memeriksa status potongan berkas: ' . $e->getMessage()
            ]);
        }
    }

    public function uploadChunk(): void
    {
        @set_time_limit(600);
        try {
            $this->validateCsrf();
            $userId = (int) AuthService::id();

            $uploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['upload_id'] ?? '');
            $chunkIndex = isset($_POST['chunk_index']) ? (int) $_POST['chunk_index'] : -1;
            $totalChunks = isset($_POST['total_chunks']) ? (int) $_POST['total_chunks'] : -1;
            $originalName = basename($_POST['filename'] ?? '');
            $totalSize = isset($_POST['total_size']) ? (int) $_POST['total_size'] : 0;
            $folderId = !empty($_POST['folder_id']) && is_numeric($_POST['folder_id']) ? (int) $_POST['folder_id'] : null;
            $relativePath = trim($_POST['relative_path'] ?? '');
            if (!empty($relativePath)) {
                $folderId = $this->resolveFolderPath($userId, $folderId, dirname($relativePath));
            }

            if (empty($uploadId) || $chunkIndex < 0 || $totalChunks <= 0 || empty($originalName) || !isset($_FILES['file'])) {
                $this->respondJson(['success' => false, 'error' => 'Parameter potongan berkas tidak lengkap.']);
                return;
            }

            // Auto-cleanup chunk nganggur > 3 hari secara probabilistik agar disk tidak menumpuk
            if (random_int(1, 25) === 1) {
                StorageService::cleanOldChunks(259200);
            }

            $chunkBaseDir = StorageService::getChunkDir();
            if (!is_dir($chunkBaseDir)) {
                @mkdir($chunkBaseDir, 0775, true);
            }

            $metaPath = $chunkBaseDir . DIRECTORY_SEPARATOR . $uploadId . '.meta.json';
            $targetTemp = $chunkBaseDir . DIRECTORY_SEPARATOR . $uploadId . '.part';

            // Cek kuota pada potongan pertama atau jika berkas sementara belum ada
            if ($chunkIndex === 0 || !file_exists($targetTemp)) {
                $user = AuthService::user();
                if ($user && ($user['storage_used'] + $totalSize) > $user['storage_quota']) {
                    $this->respondJson(['success' => false, 'error' => 'Kapasitas penyimpanan Anda tidak mencukupi untuk berkas ini.']);
                    return;
                }
            }

            $chunkFile = $_FILES['file'];
            if ($chunkFile['error'] !== UPLOAD_ERR_OK) {
                $this->respondJson(['success' => false, 'error' => 'Gagal menerima potongan berkas.']);
                return;
            }

            // Tulis potongan langsung ke offset byte yang tepat (Direct-Offset Streaming)
            // CHUNK_SIZE default 20MB (20971520 bytes) atau dinamis sesuai kiriman client
            $chunkSizeBytes = isset($_POST['chunk_size']) && (int) $_POST['chunk_size'] > 0
                ? (int) $_POST['chunk_size']
                : (20 * 1024 * 1024);
            $offset = $chunkIndex * $chunkSizeBytes;

            $out = fopen($targetTemp, 'c+b');
            if (!$out) {
                $this->respondJson(['success' => false, 'error' => "Gagal membuka berkas penyimpanan sementara."]);
                return;
            }

            fseek($out, $offset);
            $in = fopen($chunkFile['tmp_name'], 'rb');
            if ($in) {
                stream_copy_to_stream($in, $out);
                fclose($in);
            }
            fclose($out);
            @touch($targetTemp);

            // Catat potongan yang berhasil ke file metadata secara atomik (aman untuk upload chunk paralel)
            $uploadedChunks = [];
            $metaFp = fopen($metaPath, 'c+b');
            if ($metaFp) {
                flock($metaFp, LOCK_EX);
                $rawMeta = stream_get_contents($metaFp);
                $meta = $rawMeta ? (json_decode($rawMeta, true) ?: []) : [];
                $uploadedChunks = isset($meta['chunks']) && is_array($meta['chunks']) ? $meta['chunks'] : [];
                if (!in_array($chunkIndex, $uploadedChunks, true)) {
                    $uploadedChunks[] = $chunkIndex;
                }
                $meta['chunks'] = $uploadedChunks;
                $meta['updated_at'] = time();
                ftruncate($metaFp, 0);
                rewind($metaFp);
                fwrite($metaFp, json_encode($meta));
                fflush($metaFp);
                flock($metaFp, LOCK_UN);
                fclose($metaFp);
            } else {
                $uploadedChunks = [$chunkIndex];
            }
            @touch($metaPath);

            // Jika masih ada potongan berikutnya
            if ($chunkIndex < $totalChunks - 1) {
                $this->respondJson([
                    'success' => true,
                    'completed' => false,
                    'chunk_index' => $chunkIndex,
                    'total_chunks' => $totalChunks
                ]);
                return;
            }

            // Seluruh potongan lengkap, verifikasi integritas
            $missingChunks = [];
            for ($i = 0; $i < $totalChunks; $i++) {
                if (!in_array($i, $uploadedChunks, true)) {
                    $missingChunks[] = $i;
                }
            }

            if (!empty($missingChunks)) {
                $this->respondJson([
                    'success' => false,
                    'error' => "Potongan berkas ke-{$missingChunks[0]} belum lengkap.",
                    'missing_chunks' => $missingChunks
                ]);
                return;
            }

            // Berkas sudah terpasang utuh 100% di disk secara langsung!
            // Simpan berkas gabungan ke storage permanen (instan via rename/move)
            $result = StorageService::storeMergedFile($targetTemp, $originalName, $userId, $folderId);

            // Bersihkan metadata & file sementara setelah berhasil
            if (!empty($result['success'])) {
                @unlink($metaPath);
                @unlink($targetTemp);
            }

            $result['completed'] = true;
            $this->respondJson($result);
        } catch (\Throwable $e) {
            $this->respondJson([
                'success' => false,
                'error' => 'Gagal memproses potongan berkas: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);

        $db = Database::getConnection();
        $fStmt = $db->prepare("SELECT original_name FROM files WHERE id = :id AND user_id = :user_id");
        $fStmt->execute([':id' => $fileId, ':user_id' => $userId]);
        $fName = $fStmt->fetchColumn() ?: "Berkas #{$fileId}";

        $stmt = $db->prepare("UPDATE files SET deleted_at = NOW() WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $fileId, ':user_id' => $userId]);

        ActivityLogService::log($userId, 'delete', $fName, 'Dipindahkan ke keranjang sampah', $fileId);

        $this->respondJson(['success' => true]);
    }

    public function bulkDeleteFiles(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileIds = $_POST['file_ids'] ?? [];

        if (is_string($fileIds)) {
            $decoded = json_decode($fileIds, true);
            if (is_array($decoded)) {
                $fileIds = $decoded;
            }
        }

        if (!is_array($fileIds) || empty($fileIds)) {
            $this->respondJson(['success' => false, 'error' => 'Tidak ada berkas yang dipilih.']);
            return;
        }

        $cleanIds = array_map('intval', $fileIds);
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE files SET deleted_at = NOW() WHERE user_id = ? AND id IN ($placeholders)");
        $stmt->execute(array_merge([$userId], $cleanIds));

        ActivityLogService::log($userId, 'delete', count($cleanIds) . ' berkas sekaligus', 'Dipindahkan ke keranjang sampah secara massal');

        $this->respondJson(['success' => true, 'count' => count($cleanIds)]);
    }

    public function deleteFolder(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $folderId = (int) ($_POST['folder_id'] ?? 0);

        $db = Database::getConnection();
        $fldStmt = $db->prepare("SELECT name FROM folders WHERE id = :id AND user_id = :user_id");
        $fldStmt->execute([':id' => $folderId, ':user_id' => $userId]);
        $fldName = $fldStmt->fetchColumn() ?: "Folder #{$folderId}";

        $stmt = $db->prepare("UPDATE folders SET deleted_at = NOW() WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $folderId, ':user_id' => $userId]);

        ActivityLogService::log($userId, 'delete', $fldName, 'Folder dipindahkan ke keranjang sampah');

        $this->respondJson(['success' => true]);
    }

    public function restoreFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);

        $db = Database::getConnection();
        $fStmt = $db->prepare("SELECT original_name FROM files WHERE id = :id AND user_id = :user_id");
        $fStmt->execute([':id' => $fileId, ':user_id' => $userId]);
        $fName = $fStmt->fetchColumn() ?: "Berkas #{$fileId}";

        $stmt = $db->prepare("UPDATE files SET deleted_at = NULL WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $fileId, ':user_id' => $userId]);

        ActivityLogService::log($userId, 'restore', $fName, 'Dipulihkan dari keranjang sampah', $fileId);

        $this->respondJson(['success' => true]);
    }

    public function restoreFolder(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $folderId = (int) ($_POST['folder_id'] ?? 0);

        $db = Database::getConnection();
        $fldStmt = $db->prepare("SELECT name FROM folders WHERE id = :id AND user_id = :user_id");
        $fldStmt->execute([':id' => $folderId, ':user_id' => $userId]);
        $fldName = $fldStmt->fetchColumn() ?: "Folder #{$folderId}";

        $stmt = $db->prepare("UPDATE folders SET deleted_at = NULL WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $folderId, ':user_id' => $userId]);

        ActivityLogService::log($userId, 'restore', $fldName, 'Folder dipulihkan dari keranjang sampah');

        $this->respondJson(['success' => true]);
    }

    public function permanentDeleteFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);

        $result = StorageService::deleteFile($fileId, $userId);
        $this->respondJson($result);
    }

    public function permanentDeleteFolder(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $folderId = (int) ($_POST['folder_id'] ?? 0);

        $db = Database::getConnection();
        $deleteFolderContents = function (int $fid) use (&$deleteFolderContents, $db, $userId): void {
            $subStmt = $db->prepare("SELECT id FROM folders WHERE parent_id = :pid AND user_id = :uid");
            $subStmt->execute([':pid' => $fid, ':uid' => $userId]);
            foreach ($subStmt->fetchAll() as $sub) {
                $deleteFolderContents((int) $sub['id']);
            }

            $filesStmt = $db->prepare("SELECT id FROM files WHERE folder_id = :fid AND user_id = :uid");
            $filesStmt->execute([':fid' => $fid, ':uid' => $userId]);
            foreach ($filesStmt->fetchAll() as $f) {
                StorageService::deleteFile((int) $f['id'], $userId);
            }
        };

        $deleteFolderContents($folderId);

        $stmt = $db->prepare("DELETE FROM folders WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $folderId, ':user_id' => $userId]);

        $this->respondJson(['success' => true]);
    }

    public function emptyTrash(): void
    {
        try {
            $this->validateCsrf();
            $userId = (int) AuthService::id();
            $db = Database::getConnection();

            // 1. Ambil seluruh berkas yang ada di tong sampah
            $filesStmt = $db->prepare("SELECT id FROM files WHERE user_id = :user_id AND deleted_at IS NOT NULL");
            $filesStmt->execute([':user_id' => $userId]);
            $files = $filesStmt->fetchAll();
            $deletedFilesCount = 0;
            foreach ($files as $f) {
                $res = StorageService::deleteFile((int) $f['id'], $userId);
                if (!empty($res['success'])) {
                    $deletedFilesCount++;
                }
            }

            // 2. Hapus seluruh folder di tong sampah (nonaktifkan foreign key checks sementara agar subfolder tidak konflik)
            $db->exec("SET FOREIGN_KEY_CHECKS = 0");
            $folderStmt = $db->prepare("DELETE FROM folders WHERE user_id = :user_id AND deleted_at IS NOT NULL");
            $folderStmt->execute([':user_id' => $userId]);
            $db->exec("SET FOREIGN_KEY_CHECKS = 1");

            $this->respondJson(['success' => true, 'deleted_files' => $deletedFilesCount]);
        } catch (\Throwable $e) {
            $this->respondJson(['success' => false, 'error' => 'Gagal mengosongkan sampah: ' . $e->getMessage()]);
        }
    }

    public function downloadFolderZip(): void
    {
        $userId = (int) AuthService::id();
        $folderId = (int) ($_GET['folder_id'] ?? 0);

        if ($folderId <= 0) {
            http_response_code(400);
            die('ID folder tidak valid.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, name FROM folders WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL");
        $stmt->execute([':id' => $folderId, ':user_id' => $userId]);
        $folder = $stmt->fetch();

        if (!$folder) {
            http_response_code(404);
            die('Folder tidak ditemukan.');
        }

        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            die('Ekstensi PHP ZipArchive tidak aktif.');
        }

        $zip = new \ZipArchive();
        $tempZipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'folder_' . $folderId . '_' . uniqid() . '.zip';

        if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            die('Gagal membuat arsip ZIP.');
        }

        $tempS3Files = [];
        $s3Client = null;

        $addFolderToZip = function ($currentFolderId, $zipPath) use (&$addFolderToZip, $zip, $db, $userId, &$tempS3Files, &$s3Client) {
            $fileStmt = $db->prepare("SELECT id, original_name, storage_path, storage_filename FROM files WHERE folder_id = :fid AND user_id = :uid AND deleted_at IS NULL");
            $fileStmt->execute([':fid' => $currentFolderId, ':uid' => $userId]);
            $files = $fileStmt->fetchAll();

            foreach ($files as $f) {
                $entryName = ($zipPath !== '' ? $zipPath . '/' : '') . $f['original_name'];
                if (StorageService::isS3Path($f['storage_path'])) {
                    if ($s3Client === null) {
                        $s3Client = new \App\Services\S3Client();
                    }
                    $s3Key = StorageService::getS3Key($f['storage_path'], $f['storage_filename']);
                    $tempLocal = $s3Client->getObjectToTempFile($s3Key);
                    if ($tempLocal && file_exists($tempLocal)) {
                        $tempS3Files[] = $tempLocal;
                        $zip->addFile($tempLocal, $entryName);
                    }
                } else {
                    $fullPath = StorageService::getFullPath($f['storage_path'], $f['storage_filename']);
                    if (file_exists($fullPath) && is_readable($fullPath)) {
                        $zip->addFile($fullPath, $entryName);
                    }
                }
            }

            $subStmt = $db->prepare("SELECT id, name FROM folders WHERE parent_id = :pid AND user_id = :uid AND deleted_at IS NULL");
            $subStmt->execute([':pid' => $currentFolderId, ':uid' => $userId]);
            $subs = $subStmt->fetchAll();

            foreach ($subs as $sub) {
                $subZipPath = ($zipPath !== '' ? $zipPath . '/' : '') . $sub['name'];
                $zip->addEmptyDir($subZipPath);
                $addFolderToZip($sub['id'], $subZipPath);
            }
        };

        $zip->addEmptyDir($folder['name']);
        $addFolderToZip($folderId, $folder['name']);
        $zip->close();

        // Bersihkan berkas sementara S3 yang diunduh untuk ZIP
        foreach ($tempS3Files as $tmp) {
            @unlink($tmp);
        }

        if (!file_exists($tempZipPath)) {
            http_response_code(500);
            die('Berkas ZIP gagal dihasilkan.');
        }

        $cleanZipName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $folder['name']) . '.zip';

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $cleanZipName . '"');
        header('Content-Length: ' . filesize($tempZipPath));
        header('Cache-Control: private, no-transform');
        header('X-Accel-Buffering: no');

        ActivityLogService::log($userId, 'download', $folder['name'] . '.zip', "Unduh seluruh folder sebagai arsip ZIP");

        readfile($tempZipPath);
        @unlink($tempZipPath);
        exit;
    }

    public function bulkDownloadZip(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();

        $raw = $_POST['file_ids'] ?? [];
        $fileIds = [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $fileIds = array_map('intval', $decoded);
            }
        } elseif (is_array($raw)) {
            $fileIds = array_map('intval', $raw);
        }

        $fileIds = array_values(array_filter($fileIds, fn($id) => $id > 0));
        if (empty($fileIds)) {
            http_response_code(400);
            die('Tidak ada berkas yang dipilih.');
        }

        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            die('Ekstensi PHP ZipArchive tidak aktif.');
        }

        $db = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($fileIds), '?'));
        $stmt = $db->prepare("SELECT id, original_name, storage_path, storage_filename FROM files WHERE id IN ($placeholders) AND user_id = ? AND deleted_at IS NULL");
        $stmt->execute([...$fileIds, $userId]);
        $files = $stmt->fetchAll();

        if (empty($files)) {
            http_response_code(404);
            die('Tidak ada berkas valid yang ditemukan.');
        }

        $zip = new \ZipArchive();
        $tempZipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bulk_' . $userId . '_' . uniqid() . '.zip';

        if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            die('Gagal membuat arsip ZIP.');
        }

        $usedNames = [];
        $tempS3Files = [];
        $s3Client = null;

        foreach ($files as $f) {
            $name = $f['original_name'];
            if (isset($usedNames[$name])) {
                $usedNames[$name]++;
                $pathInfo = pathinfo($name);
                $ext = !empty($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';
                $name = $pathInfo['filename'] . ' (' . $usedNames[$name] . ')' . $ext;
            } else {
                $usedNames[$name] = 1;
            }

            if (StorageService::isS3Path($f['storage_path'])) {
                if ($s3Client === null) {
                    $s3Client = new \App\Services\S3Client();
                }
                $s3Key = StorageService::getS3Key($f['storage_path'], $f['storage_filename']);
                $tempLocal = $s3Client->getObjectToTempFile($s3Key);
                if ($tempLocal && file_exists($tempLocal)) {
                    $tempS3Files[] = $tempLocal;
                    $zip->addFile($tempLocal, $name);
                }
            } else {
                $fullPath = StorageService::getFullPath($f['storage_path'], $f['storage_filename']);
                if (file_exists($fullPath) && is_readable($fullPath)) {
                    $zip->addFile($fullPath, $name);
                }
            }
        }

        $zip->close();

        // Bersihkan berkas sementara S3
        foreach ($tempS3Files as $tmp) {
            @unlink($tmp);
        }

        if (!file_exists($tempZipPath)) {
            http_response_code(500);
            die('Berkas ZIP gagal dihasilkan.');
        }

        $zipFilename = 'CloudShare_Download_' . date('Ymd_His') . '.zip';

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Length: ' . filesize($tempZipPath));
        header('Cache-Control: private, no-transform');
        header('X-Accel-Buffering: no');

        ActivityLogService::log($userId, 'download', $zipFilename, "Unduh massal " . count($files) . " berkas sebagai arsip ZIP");

        readfile($tempZipPath);
        @unlink($tempZipPath);
        exit;
    }

    public function moveFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();

        // Dukung pemindahan berkas tunggal maupun banyak sekaligus (bulk drag & drop)
        $fileIds = [];
        if (!empty($_POST['file_ids'])) {
            $raw = $_POST['file_ids'];
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) $fileIds = $decoded;
            } elseif (is_array($raw)) {
                $fileIds = $raw;
            }
        }
        if (empty($fileIds) && !empty($_POST['file_id'])) {
            $fileIds = [(int)$_POST['file_id']];
        }

        $folderId = isset($_POST['folder_id']) && $_POST['folder_id'] !== '' && $_POST['folder_id'] !== 'root' && is_numeric($_POST['folder_id'])
            ? (int) $_POST['folder_id']
            : null;

        if (empty($fileIds)) {
            $this->respondJson(['success' => false, 'error' => 'Tidak ada berkas yang dipilih.']);
            return;
        }

        $db = Database::getConnection();

        $targetFolderName = 'Folder Utama (Root)';
        if ($folderId !== null) {
            $checkFolder = $db->prepare("SELECT id, name FROM folders WHERE id = :id AND user_id = :user_id");
            $checkFolder->execute([':id' => $folderId, ':user_id' => $userId]);
            $foundFld = $checkFolder->fetch();
            if (!$foundFld) {
                $this->respondJson(['success' => false, 'error' => 'Folder tujuan tidak ditemukan.']);
                return;
            }
            $targetFolderName = $foundFld['name'];
        }

        $cleanIds = array_map('intval', $fileIds);
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "UPDATE files SET folder_id = ? WHERE user_id = ? AND id IN ($placeholders)";
        $params = array_merge([$folderId, $userId], $cleanIds);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        ActivityLogService::log($userId, 'move', count($cleanIds) . ' berkas dipindahkan', "Pindah ke {$targetFolderName}");

        $this->respondJson(['success' => true, 'count' => count($cleanIds)]);
    }

    public function renameFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);
        $newName = trim($_POST['name'] ?? '');

        if ($fileId <= 0 || empty($newName)) {
            $this->respondJson(['success' => false, 'error' => 'Nama berkas tidak boleh kosong.']);
            return;
        }

        $newName = str_replace(["\0", '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $newName);
        if (empty($newName)) {
            $this->respondJson(['success' => false, 'error' => 'Nama berkas mengandung karakter yang tidak diizinkan.']);
            return;
        }

        if (StorageService::isDangerousExtension($newName)) {
            $this->respondJson(['success' => false, 'error' => 'Berkas tidak boleh diubah ke ekstensi skrip (.php, .phar).']);
            return;
        }

        $db = Database::getConnection();

        $checkStmt = $db->prepare("SELECT id, original_name FROM files WHERE id = :id AND user_id = :user_id");
        $checkStmt->execute([':id' => $fileId, ':user_id' => $userId]);
        $file = $checkStmt->fetch();
        if (!$file) {
            $this->respondJson(['success' => false, 'error' => 'Berkas tidak ditemukan atau bukan milik Anda.']);
            return;
        }

        $oldExt = pathinfo($file['original_name'], PATHINFO_EXTENSION);
        $newExt = pathinfo($newName, PATHINFO_EXTENSION);

        if (empty($newExt) && !empty($oldExt)) {
            $newName .= '.' . $oldExt;
        }

        $stmt = $db->prepare("UPDATE files SET original_name = :name WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':name' => $newName, ':id' => $fileId, ':user_id' => $userId]);

        ActivityLogService::log($userId, 'rename', $newName, "Nama berkas sebelumnya: {$file['original_name']}", $fileId);

        $this->respondJson(['success' => true, 'new_name' => $newName]);
    }

    public function renameFolder(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $folderId = (int) ($_POST['folder_id'] ?? 0);
        $newName = trim($_POST['name'] ?? '');

        if ($folderId <= 0 || empty($newName)) {
            $this->respondJson(['success' => false, 'error' => 'Nama folder tidak boleh kosong.']);
            return;
        }

        $newName = str_replace(["\0", '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $newName);
        if (empty($newName)) {
            $this->respondJson(['success' => false, 'error' => 'Nama folder mengandung karakter yang tidak diizinkan.']);
            return;
        }

        $db = Database::getConnection();

        $checkStmt = $db->prepare("SELECT id, parent_id, name FROM folders WHERE id = :id AND user_id = :user_id");
        $checkStmt->execute([':id' => $folderId, ':user_id' => $userId]);
        $folder = $checkStmt->fetch();
        if (!$folder) {
            $this->respondJson(['success' => false, 'error' => 'Folder tidak ditemukan.']);
            return;
        }

        if ($folder['parent_id'] === null) {
            $dupStmt = $db->prepare("SELECT id FROM folders WHERE user_id = :user_id AND parent_id IS NULL AND name = :name AND id != :id");
            $dupStmt->execute([':user_id' => $userId, ':name' => $newName, ':id' => $folderId]);
        } else {
            $dupStmt = $db->prepare("SELECT id FROM folders WHERE user_id = :user_id AND parent_id = :parent_id AND name = :name AND id != :id");
            $dupStmt->execute([':user_id' => $userId, ':parent_id' => $folder['parent_id'], ':name' => $newName, ':id' => $folderId]);
        }

        if ($dupStmt->fetch()) {
            $this->respondJson(['success' => false, 'error' => 'Folder dengan nama ini sudah ada di lokasi yang sama.']);
            return;
        }

        $stmt = $db->prepare("UPDATE folders SET name = :name WHERE id = :id AND user_id = :user_id");
        $stmt->execute([':name' => $newName, ':id' => $folderId, ':user_id' => $userId]);

        ActivityLogService::log($userId, 'rename', $newName, "Nama folder sebelumnya: " . ($folder['name'] ?? ''), null);

        $this->respondJson(['success' => true, 'new_name' => $newName]);
    }

    public function duplicateFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);

        if ($fileId <= 0) {
            $this->respondJson(['success' => false, 'error' => 'ID berkas tidak valid.']);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM files WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([':id' => $fileId, ':user_id' => $userId]);
        $source = $stmt->fetch();

        if (!$source) {
            $this->respondJson(['success' => false, 'error' => 'Berkas tidak ditemukan atau bukan milik Anda.']);
            return;
        }

        $sourcePath = StorageService::getFullPath($source['storage_path'], $source['storage_filename']);
        if (!file_exists($sourcePath)) {
            $this->respondJson(['success' => false, 'error' => 'Berkas fisik sumber tidak ditemukan di penyimpanan.']);
            return;
        }

        $ext = pathinfo($source['original_name'], PATHINFO_EXTENSION);
        $base = pathinfo($source['original_name'], PATHINFO_FILENAME);
        $copyName = $base . ' (Salinan)' . ($ext !== '' ? '.' . $ext : '');

        $tempCopy = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dup_' . bin2hex(random_bytes(8)) . '.tmp';
        if (!@copy($sourcePath, $tempCopy)) {
            $this->respondJson(['success' => false, 'error' => 'Gagal menyalin berkas fisik.']);
            return;
        }

        $folderId = !empty($source['folder_id']) ? (int) $source['folder_id'] : null;
        $result = StorageService::storeMergedFile($tempCopy, $copyName, $userId, $folderId);
        if (file_exists($tempCopy)) {
            @unlink($tempCopy);
        }

        if ($result['success'] ?? false) {
            ActivityLogService::log($userId, 'duplicate', $copyName, "Disalin dari {$source['original_name']}", $result['file_id'] ?? null);
        }

        $this->respondJson($result);
    }

    public function createTextFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $rawName = trim($_POST['filename'] ?? '');
        $content = (string) ($_POST['content'] ?? '');
        $folderId = isset($_POST['folder_id']) && is_numeric($_POST['folder_id']) && (int) $_POST['folder_id'] > 0
            ? (int) $_POST['folder_id']
            : null;

        if ($rawName === '') {
            $this->respondJson(['success' => false, 'error' => 'Nama berkas tidak boleh kosong.']);
            return;
        }

        $cleanName = str_replace(["\0", '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $rawName);
        if ($cleanName === '') {
            $this->respondJson(['success' => false, 'error' => 'Nama berkas mengandung karakter terlarang.']);
            return;
        }

        $ext = pathinfo($cleanName, PATHINFO_EXTENSION);
        if ($ext === '') {
            $cleanName .= '.txt';
        }

        if (StorageService::isDangerousExtension($cleanName)) {
            $this->respondJson(['success' => false, 'error' => 'Ekstensi skrip server (.php, .phar) tidak diizinkan.']);
            return;
        }

        if (strlen($content) > 2 * 1024 * 1024) {
            $this->respondJson(['success' => false, 'error' => 'Ukuran teks melampaui batas editor langsung (maksimum 2 MB).']);
            return;
        }

        $tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'txt_' . bin2hex(random_bytes(8)) . '.tmp';
        if (file_put_contents($tempFile, $content) === false) {
            $this->respondJson(['success' => false, 'error' => 'Gagal menulis berkas teks sementara.']);
            return;
        }

        $result = StorageService::storeMergedFile($tempFile, $cleanName, $userId, $folderId);
        if (file_exists($tempFile)) {
            @unlink($tempFile);
        }

        if ($result['success'] ?? false) {
            ActivityLogService::log($userId, 'create_text', $cleanName, 'Berkas catatan dibuat via editor kilat', $result['file_id'] ?? null);
        }

        $this->respondJson($result);
    }

    public function saveTextFile(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);
        $content = (string) ($_POST['content'] ?? '');

        if ($fileId <= 0) {
            $this->respondJson(['success' => false, 'error' => 'ID berkas tidak valid.']);
            return;
        }

        if (strlen($content) > 2 * 1024 * 1024) {
            $this->respondJson(['success' => false, 'error' => 'Ukuran teks melampaui batas editor langsung (maksimum 2 MB).']);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM files WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([':id' => $fileId, ':user_id' => $userId]);
        $file = $stmt->fetch();

        if (!$file) {
            $this->respondJson(['success' => false, 'error' => 'Berkas tidak ditemukan atau Anda tidak memiliki izin edit.']);
            return;
        }

        if (StorageService::isDangerousExtension($file['original_name'])) {
            $this->respondJson(['success' => false, 'error' => 'Berkas ini tidak dapat diedit secara langsung.']);
            return;
        }

        $fullPath = StorageService::getFullPath($file['storage_path'], $file['storage_filename']);
        $oldSize = (int) $file['file_size'];
        $newSize = strlen($content);
        $delta = $newSize - $oldSize;

        $user = AuthService::user();
        if ($delta > 0 && $user && (($user['storage_used'] + $delta) > $user['storage_quota'])) {
            $this->respondJson(['success' => false, 'error' => 'Kuota penyimpanan Anda tidak mencukupi untuk menyimpan perubahan ini.']);
            return;
        }

        if (@file_put_contents($fullPath, $content) === false) {
            $this->respondJson(['success' => false, 'error' => 'Gagal menyimpan perubahan ke berkas fisik.']);
            return;
        }

        $newHash = hash_file('sha256', $fullPath) ?: null;

        $db->beginTransaction();
        try {
            $updFile = $db->prepare("UPDATE files SET file_size = :size, file_hash = :hash WHERE id = :id AND user_id = :user_id");
            $updFile->execute([
                ':size'    => $newSize,
                ':hash'    => $newHash,
                ':id'      => $fileId,
                ':user_id' => $userId,
            ]);

            $updUser = $db->prepare("
                UPDATE users 
                SET storage_used = GREATEST(0, CAST(storage_used AS SIGNED) + :delta)
                WHERE id = :user_id
            ");
            $updUser->execute([':delta' => $delta, ':user_id' => $userId]);

            $db->commit();

            ActivityLogService::log($userId, 'edit_text', $file['original_name'], "Diperbarui via editor kilat (" . StorageService::formatBytes($newSize) . ")", $fileId);

            $this->respondJson([
                'success'        => true,
                'file_id'        => $fileId,
                'new_size'       => $newSize,
                'formatted_size' => StorageService::formatBytes($newSize),
            ]);
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->respondJson(['success' => false, 'error' => 'Gagal memperbarui ukuran berkas di database.']);
        }
    }

    public function createShare(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);
        $password = trim($_POST['password'] ?? '');
        $expiry = trim($_POST['expiry'] ?? 'never');
        $maxDownloads = !empty($_POST['max_downloads']) ? (int) $_POST['max_downloads'] : null;
        $allowPreview = isset($_POST['allow_preview']) && (int) $_POST['allow_preview'] === 1;

        $result = ShareService::createShareLink($fileId, $userId, $password ?: null, $expiry, $maxDownloads, $allowPreview);

        if ($result['success'] ?? false) {
            $db = Database::getConnection();
            $fStmt = $db->prepare("SELECT original_name FROM files WHERE id = :id");
            $fStmt->execute([':id' => $fileId]);
            $fName = $fStmt->fetchColumn() ?: "Berkas #{$fileId}";
            ActivityLogService::log($userId, 'share_public', $fName, "Tautan berbagi publik dibuat (Kedaluwarsa: {$expiry})", $fileId);
        }

        $this->respondJson($result);
    }

    public function revokePublicShare(): void
    {
        $this->validateCsrf();
        $userId = (int) AuthService::id();
        $shareId = (int) ($_POST['share_id'] ?? 0);
        $fileId = (int) ($_POST['file_id'] ?? 0);

        $ok = false;
        if ($shareId > 0) {
            $ok = ShareService::revokeShare($shareId, $userId);
        } elseif ($fileId > 0) {
            $ok = ShareService::revokeShareByFileId($fileId, $userId);
        }

        if ($ok) {
            ActivityLogService::log($userId, 'revoke_share', "Tautan Berbagi", "Tautan berbagi publik dinonaktifkan", $fileId ?: null);
        }

        $this->respondJson([
            'success' => $ok,
            'message' => $ok ? 'Tautan publik berhasil dinonaktifkan.' : null,
            'error'   => $ok ? null : 'Tautan publik tidak ditemukan atau sudah dicabut.'
        ]);
    }

    // Direct User-to-User Sharing Endpoints
    public function shareWithUser(): void
    {
        $this->validateCsrf();
        $byUserId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);
        $withUserId = (int) ($_POST['with_user_id'] ?? 0);
        $permission = trim($_POST['permission'] ?? 'download');

        $result = ShareService::shareWithUser($fileId, $byUserId, $withUserId, $permission);

        if ($result['success'] ?? false) {
            $db = Database::getConnection();
            $fStmt = $db->prepare("SELECT original_name FROM files WHERE id = :id");
            $fStmt->execute([':id' => $fileId]);
            $fName = $fStmt->fetchColumn() ?: "Berkas #{$fileId}";
            $uStmt = $db->prepare("SELECT username FROM users WHERE id = :id");
            $uStmt->execute([':id' => $withUserId]);
            $targetUser = $uStmt->fetchColumn() ?: "User #{$withUserId}";
            ActivityLogService::log($byUserId, 'share_user', $fName, "Dibagikan ke @{$targetUser} (Izin: {$permission})", $fileId);
        }

        $this->respondJson($result);
    }

    public function getFileUserShares(): void
    {
        $byUserId = (int) AuthService::id();
        $fileId = (int) ($_GET['file_id'] ?? 0);

        $shares = ShareService::getSharesForFile($fileId, $byUserId);
        $this->respondJson(['success' => true, 'shares' => $shares]);
    }

    public function revokeUserShare(): void
    {
        $this->validateCsrf();
        $byUserId = (int) AuthService::id();
        $fileId = (int) ($_POST['file_id'] ?? 0);
        $withUserId = (int) ($_POST['with_user_id'] ?? 0);

        $result = ShareService::revokeUserShare($fileId, $byUserId, $withUserId);

        if ($result) {
            $db = Database::getConnection();
            $fStmt = $db->prepare("SELECT original_name FROM files WHERE id = :id");
            $fStmt->execute([':id' => $fileId]);
            $fName = $fStmt->fetchColumn() ?: "Berkas #{$fileId}";
            ActivityLogService::log($byUserId, 'revoke_user_share', $fName, "Hak akses pengguna dicabut", $fileId);
        }

        $this->respondJson(['success' => $result]);
    }

    public function downloadDirect(): void
    {
        $userId = (int) AuthService::id();
        $fileId = (int) ($_GET['file_id'] ?? 0);

        $db = Database::getConnection();

        // 1. Cek apakah berkas milik user sendiri (dan tidak di tempat sampah)
        $stmt = $db->prepare("SELECT * FROM files WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([':id' => $fileId, ':user_id' => $userId]);
        $file = $stmt->fetch();

        // 2. Jika bukan milik sendiri, cek apakah dibagikan langsung ke user ini
        $isSharedWithMe = false;
        $permission = 'download';
        if (!$file) {
            $shareStmt = $db->prepare("
                SELECT f.*, us.permission 
                FROM user_shares us
                INNER JOIN files f ON us.file_id = f.id
                WHERE us.file_id = :file_id AND us.shared_with_user_id = :user_id AND f.deleted_at IS NULL
                LIMIT 1
            ");
            $shareStmt->execute([':file_id' => $fileId, ':user_id' => $userId]);
            $sharedRow = $shareStmt->fetch();
            if ($sharedRow) {
                $file = $sharedRow;
                $isSharedWithMe = true;
                $permission = $sharedRow['permission'];
            }
        }

        if (!$file) {
            http_response_code(404);
            echo "Berkas tidak ditemukan atau Anda tidak memiliki akses.";
            exit;
        }

        $forceDownload = (!isset($_GET['preview']) || (int) $_GET['preview'] !== 1) 
            && (!isset($_GET['thumb']) || (int) $_GET['thumb'] !== 1);

        // Jika permission hanya 'view' dan mencoba download langsung, cegah!
        if ($isSharedWithMe && $permission === 'view' && $forceDownload) {
            http_response_code(403);
            echo "Pemilik berkas hanya memberikan izin pratinjau (view only).";
            exit;
        }

        $fullPath = StorageService::getPhysicalPath($file['storage_path'], $file['storage_filename']);

        if ($forceDownload) {
            $currentUser = AuthService::user();
            WebhookService::trigger(
                'download',
                'Berkas Diunduh (Langsung)',
                "Pengguna **" . ($currentUser['username'] ?? 'User') . "** mengunduh berkas **{$file['original_name']}**.",
                [
                    'Berkas'    => $file['original_name'],
                    'Ukuran'    => StorageService::formatBytes((int) $file['file_size']),
                    'Pengunduh' => $currentUser['username'] ?? 'User',
                    'IP'        => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                ]
            );

            ActivityLogService::log(
                $userId,
                'download',
                $file['original_name'],
                $isSharedWithMe ? "Unduh berkas dibagikan (Pemilik ID: {$file['user_id']})" : "Unduh langsung dari drive",
                (int) $file['id']
            );
        }

        DownloadService::stream($fullPath, $file['original_name'], $file['mime_type'], $forceDownload);
    }

    private function validateCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!AuthService::verifyCsrf($token)) {
            $this->respondJson(['success' => false, 'error' => 'Sesi keamanan tidak valid. Silakan muat ulang halaman.']);
            exit;
        }
    }

    private function respondJson(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }
}
