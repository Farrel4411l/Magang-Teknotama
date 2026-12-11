<?php
/**
 * TeknoResearch — Research Publishing Studio Controller (/teknoresearch/admin/*) (PHP 8.3-strict)
 */

declare(strict_types=1);

final class AdminController
{
    private App $app;
    private string $dataDir;

    public function __construct(App $app, ?string $dataDir = null)
    {
        $this->app = $app;
        $this->dataDir = $dataDir ?? (TR_ROOT . '/data');
    }

    public function handle(string $subPath): void
    {
        $this->sendAdminSecurityHeaders();
        AdminAuth::startSession($this->dataDir);
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if ($subPath === '/admin/api') {
            $this->handleApi($method);
            return;
        }

        if ($subPath === '/admin/setup' && $method === 'POST') {
            $this->handleSetupPost();
            return;
        }

        if ($subPath === '/admin/login' && $method === 'POST') {
            $this->handleLoginPost();
            return;
        }

        if ($subPath === '/admin/logout' && $method === 'POST') {
            if (tr_is_same_origin() && AdminAuth::verifyCsrf($_POST['_csrf'] ?? null, $this->dataDir)) {
                AdminAuth::logout($this->dataDir);
            }
            $this->redirectAdmin();
            return;
        }

        if ($subPath === '/admin/backup.json' && $method === 'GET') {
            $user = AdminAuth::currentUser($this->dataDir);
            if ($user === null || !AdminAuth::isAdmin($user)) {
                http_response_code(403);
                echo 'Forbidden';
                return;
            }
            $this->downloadBackupSnapshot();
            return;
        }

        $user = AdminAuth::currentUser($this->dataDir);
        if ($user === null) {
            $flash = $this->popFlash();
            echo $this->app->renderAdmin('admin-login', [
                'pageTitle'   => 'Sign In | TeknoResearch Studio',
                'setupStatus' => AdminAuth::setupStatus($this->dataDir),
                'csrfToken'   => AdminAuth::getCsrfToken($this->dataDir),
                'flash'       => $flash,
            ]);
            return;
        }

        $repo = $this->app->repo();
        $entities = $repo->getAllEntities(true);
        $authors = $repo->getAllAuthors(true);
        $papers = $repo->getAllPapers(true);
        $trash = AtomicStore::readJson($this->dataDir . '/trash.json', []);
        $auditLogs = AdminAuth::isAdmin($user) ? AtomicStore::readJson($this->dataDir . '/audit_logs.json', []) : [];
        $users = AdminAuth::isAdmin($user) ? array_map([AdminAuth::class, 'safeProfile'], AdminAuth::loadUsers($this->dataDir)) : [];

        echo $this->app->renderAdmin('admin-studio', [
            'pageTitle'  => 'Research Publishing Studio | TeknoResearch',
            'user'       => $user,
            'isAdmin'    => AdminAuth::isAdmin($user),
            'csrfToken'  => AdminAuth::getCsrfToken($this->dataDir),
            'entities'   => $entities,
            'authors'    => $authors,
            'papers'     => $papers,
            'trash'      => is_array($trash) ? $trash : [],
            'auditLogs'  => is_array($auditLogs) ? $auditLogs : [],
            'teamUsers'  => $users,
            'maxPdfMb'   => (int) floor(TR_MAX_PDF_BYTES / 1048576),
            'maxImgMb'   => (int) floor(TR_MAX_IMAGE_BYTES / 1048576),
        ]);
    }

    private function handleSetupPost(): void
    {
        if (!tr_is_same_origin() || !AdminAuth::verifyCsrf($_POST['_csrf'] ?? null, $this->dataDir)) {
            $this->setFlash('error', 'Sesi keamanan CSRF tidak valid. Muat ulang halaman.');
            $this->redirectAdmin();
            return;
        }
        $res = AdminAuth::createFirstAdmin(
            (string) ($_POST['username'] ?? ''),
            (string) ($_POST['full_name'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['setup_key'] ?? ''),
            $this->dataDir
        );
        if (!$res['ok']) {
            $this->setFlash('error', (string) ($res['error'] ?? 'Gagal mengaktifkan akun admin.'));
        }
        $this->redirectAdmin();
    }

    private function handleLoginPost(): void
    {
        if (!tr_is_same_origin() || !AdminAuth::verifyCsrf($_POST['_csrf'] ?? null, $this->dataDir)) {
            $this->setFlash('error', 'Token keamanan CSRF tidak valid. Muat ulang halaman.');
            $this->redirectAdmin();
            return;
        }
        $res = AdminAuth::attemptLogin(
            (string) ($_POST['username'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            $this->dataDir
        );
        if (!$res['ok']) {
            $this->setFlash('error', (string) ($res['error'] ?? 'Login gagal.'));
        }
        $this->redirectAdmin();
    }

    private function handleApi(string $method): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($method !== 'POST') {
            $this->jsonResponse(405, ['ok' => false, 'error' => 'Method not allowed.']);
            return;
        }

        if (!tr_is_same_origin()) {
            $this->jsonResponse(403, ['ok' => false, 'error' => 'Cross-origin request rejected.']);
            return;
        }

        $user = AdminAuth::currentUser($this->dataDir);
        if ($user === null) {
            $this->jsonResponse(401, ['ok' => false, 'error' => 'Sesi berakhir. Silakan login kembali.']);
            return;
        }

        $rawContentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        $payload = [];
        if (str_contains($rawContentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $payload = is_array($decoded) ? $decoded : [];
        } else {
            $payload = $_POST;
        }

        $csrf = (string) ($_SERVER['HTTP_X_TR_CSRF'] ?? $payload['_csrf'] ?? '');
        if (!AdminAuth::verifyCsrf($csrf, $this->dataDir)) {
            $this->jsonResponse(403, ['ok' => false, 'error' => 'Token CSRF tidak valid. Muat ulang halaman Studio.']);
            return;
        }

        $action = tr_clean_text($payload['action'] ?? '', 40);
        $actor = (string) $user['username'];

        switch ($action) {
            case 'paper_save':
                $this->apiSavePaper($payload, $actor);
                return;
            case 'paper_toggle_status':
                $this->apiTogglePaperStatus($payload, $actor);
                return;
            case 'entity_save':
                $this->apiSaveEntity($payload, $actor);
                return;
            case 'author_save':
                $this->apiSaveAuthor($payload, $actor);
                return;
            case 'soft_delete':
                $this->apiSoftDelete($payload, $actor);
                return;
            case 'trash_restore':
                $this->apiTrashRestore($payload, $actor);
                return;
            case 'trash_purge':
                if (!AdminAuth::isAdmin($user)) {
                    $this->jsonResponse(403, ['ok' => false, 'error' => 'Hanya Managing Editor (admin) yang dapat menghapus permanen.']);
                    return;
                }
                $this->apiTrashPurge($payload, $actor);
                return;
            case 'user_save':
                if (!AdminAuth::isAdmin($user)) {
                    $this->jsonResponse(403, ['ok' => false, 'error' => 'Akses ditolak: khusus Managing Editor (admin).']);
                    return;
                }
                $this->apiSaveTeamUser($payload, $user);
                return;
            case 'password_change':
                $this->apiChangeOwnPassword($payload, $user);
                return;
            default:
                $this->jsonResponse(400, ['ok' => false, 'error' => 'Aksi tidak dikenali.']);
                return;
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiSavePaper(array $payload, string $actor): void
    {
        $repo = $this->app->repo();
        $entitiesMap = $repo->getEntitiesMapById(true);
        $authorsMap = $repo->getAuthorsMapBySlug(true);

        $title = tr_clean_text($payload['title'] ?? '', 240);
        $originalSlug = tr_slugify(tr_clean_text($payload['original_slug'] ?? '', 120));
        $inputSlug = tr_slugify(tr_clean_text($payload['slug'] ?? '', 110));
        $slug = $inputSlug !== '' ? $inputSlug : tr_slugify($title);
        if (strlen($slug) > 105) {
            $slug = trim(substr($slug, 0, 105), '-');
        }

        $existingPaper = $originalSlug !== '' ? $repo->findPaperBySlug($originalSlug, true) : $repo->findPaperBySlug($slug, true);
        if ($originalSlug === '' && $existingPaper !== null && empty($payload['allow_overwrite'])) {
            $this->jsonResponse(422, ['ok' => false, 'error' => "Slug '{$slug}' sudah dipakai. Gunakan slug lain atau edit publikasi tersebut."]);
            return;
        }

        $authorsInput = $payload['authors'] ?? [];
        if (is_string($authorsInput)) {
            $decodedAuthors = json_decode($authorsInput, true);
            $authorsInput = is_array($decodedAuthors)
                ? $decodedAuthors
                : array_filter(array_map('trim', explode(',', $authorsInput)));
        }
        $authorsList = array_values(array_unique(array_filter(array_map(static fn (mixed $a): string => tr_slugify((string) $a), (array) $authorsInput))));

        $topicsRaw = $payload['topics'] ?? '';
        $topics = is_array($topicsRaw)
            ? array_values(array_filter(array_map(static fn (mixed $v): string => tr_clean_text($v, 60), $topicsRaw)))
            : array_values(array_filter(array_map(static fn (string $v): string => tr_clean_text($v, 60), explode(',', (string) $topicsRaw))));

        $keywordsRaw = $payload['keywords'] ?? '';
        $keywords = is_array($keywordsRaw)
            ? array_values(array_filter(array_map(static fn (mixed $v): string => tr_clean_text($v, 60), $keywordsRaw)))
            : array_values(array_filter(array_map(static fn (string $v): string => tr_clean_text($v, 60), explode(',', (string) $keywordsRaw))));

        $splitLines = static function (mixed $raw): array {
            if (is_array($raw)) {
                return array_values(array_filter(array_map(static fn (mixed $l): string => tr_clean_text($l, 320), $raw)));
            }
            $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", (string) $raw));
            return array_values(array_filter(array_map(static fn (string $l): string => tr_clean_text($l, 320), $lines)));
        };

        $entityId = tr_clean_text($payload['entity_id'] ?? 'teknotama', 60);
        $entityObj = $entitiesMap[$entityId] ?? null;

        $seoTitle = tr_clean_text($payload['seo_title'] ?? '', 60);
        if ($seoTitle === '' && $title !== '') {
            $seoTitle = tr_truncate($title, 44) . ' | TeknoResearch';
        }
        $abstract = tr_clean_multiline($payload['abstract'] ?? '', 4000);
        $seoDesc = tr_clean_text($payload['seo_description'] ?? '', 160);
        if ($seoDesc === '' && $abstract !== '') {
            $seoDesc = tr_truncate($abstract, 158);
        }

        $meta = [
            'slug'            => $slug,
            'status'          => (($payload['status'] ?? 'published') === 'draft') ? 'draft' : 'published',
            'featured'        => !empty($payload['featured']) && $payload['featured'] !== '0' && $payload['featured'] !== 'false',
            'type'            => tr_clean_text($payload['type'] ?? 'technical-whitepaper', 40),
            'language'        => (($payload['language'] ?? 'en') === 'id') ? 'id' : 'en',
            'title'           => $title,
            'title_id'        => tr_clean_text($payload['title_id'] ?? '', 240),
            'seo_title'       => $seoTitle,
            'seo_description' => $seoDesc,
            'entity_id'       => $entityId,
            'authors'         => $authorsList,
            'published_date'  => tr_clean_text($payload['published_date'] ?? date('Y-m-d'), 10),
            'updated_date'    => date('Y-m-d'),
            'version'         => tr_clean_text($payload['version'] ?? '1.0', 20) ?: '1.0',
            'doi'             => tr_clean_text($payload['doi'] ?? '', 120),
            'identifier'      => tr_clean_text($payload['identifier'] ?? '', 60),
            'publisher'       => is_array($entityObj) ? (string) $entityObj['name'] : TR_ORG_NAME,
            'topics'          => $topics,
            'keywords'        => $keywords,
            'abstract'        => $abstract,
            'abstract_id'     => tr_clean_multiline($payload['abstract_id'] ?? '', 4000),
            'takeaways'       => $splitLines($payload['takeaways'] ?? ''),
            'takeaways_id'    => $splitLines($payload['takeaways_id'] ?? ''),
            'pdf_file'        => 'paper.pdf',
            'page_count'      => max(1, (int) ($payload['page_count'] ?? 1)),
            'body_file'       => 'body.md',
            'body_id_file'    => 'body_id.md',
        ];

        $errors = SchemaValidator::validatePaperMeta($meta, $entitiesMap, $authorsMap);
        if (count($errors) > 0) {
            $this->jsonResponse(422, ['ok' => false, 'error' => implode(' ', $errors)]);
            return;
        }

        // Validasi PDF (wajib saat buat baru; opsional saat update jika PDF lama sudah ada)
        $hasUploadedPdf = isset($_FILES['pdf_file']) && is_array($_FILES['pdf_file']) && (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $existingPdfPath = $existingPaper !== null ? (string) ($existingPaper['_pdf_path'] ?? '') : '';

        if (!$hasUploadedPdf && ($existingPdfPath === '' || !is_file($existingPdfPath))) {
            $this->jsonResponse(422, ['ok' => false, 'error' => 'File PDF publikasi wajib diunggah (maks 25 MB, format .pdf valid).']);
            return;
        }

        $targetDir = $this->dataDir . '/store/papers/' . $slug;
        AtomicStore::ensureDataStructure($this->dataDir);
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0750, true)) {
            $this->jsonResponse(500, ['ok' => false, 'error' => 'Gagal membuat direktori penyimpanan publikasi.']);
            return;
        }

        $destPdf = $targetDir . '/paper.pdf';
        if ($hasUploadedPdf) {
            $fileErr = (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($fileErr !== UPLOAD_ERR_OK) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Upload PDF gagal (kode PHP: ' . $fileErr . '). Periksa ukuran maks file server.']);
                return;
            }
            $tmpName = (string) ($_FILES['pdf_file']['tmp_name'] ?? '');
            $fileSize = (int) ($_FILES['pdf_file']['size'] ?? 0);
            $origName = strtolower((string) ($_FILES['pdf_file']['name'] ?? ''));
            if (!str_ends_with($origName, '.pdf')) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Ekstensi file wajib .pdf.']);
                return;
            }
            if ($fileSize <= 64 || $fileSize > TR_MAX_PDF_BYTES) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Ukuran PDF tidak valid atau melebihi batas 25 MB.']);
                return;
            }
            if (!SchemaValidator::isValidPdfFile($tmpName)) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'File ditolak: header biner bukan PDF valid (%PDF-).']);
                return;
            }
            $moved = is_uploaded_file($tmpName) ? @move_uploaded_file($tmpName, $destPdf) : @rename($tmpName, $destPdf);
            if (!$moved && !@copy($tmpName, $destPdf)) {
                $this->jsonResponse(500, ['ok' => false, 'error' => 'Gagal menyimpan file PDF ke store/.']);
                return;
            }
        } elseif ($existingPdfPath !== '' && $existingPdfPath !== $destPdf && is_file($existingPdfPath)) {
            @copy($existingPdfPath, $destPdf);
        }

        $meta['pdf_size_bytes'] = is_file($destPdf) ? (int) filesize($destPdf) : 0;

        $bodyMd = tr_clean_multiline($payload['body_md'] ?? '', 150000);
        if ($bodyMd === '') {
            $bodyMd = "## Abstract & Overview\n\n" . $abstract . "\n";
        }
        $bodyIdMd = tr_clean_multiline($payload['body_id_md'] ?? '', 150000);

        AtomicStore::writeJson($targetDir . '/meta.json', $meta);
        @file_put_contents($targetDir . '/body.md', $bodyMd . "\n", LOCK_EX);
        if ($bodyIdMd !== '') {
            @file_put_contents($targetDir . '/body_id.md', $bodyIdMd . "\n", LOCK_EX);
        } elseif (is_file($targetDir . '/body_id.md')) {
            @unlink($targetDir . '/body_id.md');
        }

        // Jika slug berubah pada paper store lama, bersihkan folder lama setelah folder baru sukses ditulis
        if ($originalSlug !== '' && $originalSlug !== $slug && is_dir($this->dataDir . '/store/papers/' . $originalSlug)) {
            AtomicStore::deleteStorePaperDir($originalSlug, $this->dataDir);
        }

        AdminAuth::logAudit('paper_save', "Menyimpan paper '{$slug}' ({$meta['status']})", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true, 'slug' => $slug, 'status' => $meta['status']]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiTogglePaperStatus(array $payload, string $actor): void
    {
        $slug = tr_slugify((string) ($payload['slug'] ?? ''));
        $paper = $this->app->repo()->findPaperBySlug($slug, true);
        if ($paper === null) {
            $this->jsonResponse(404, ['ok' => false, 'error' => 'Paper tidak ditemukan.']);
            return;
        }
        $newStatus = (($paper['status'] ?? 'published') === 'published') ? 'draft' : 'published';
        $targetDir = $this->dataDir . '/store/papers/' . $slug;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0750, true);
        }
        $meta = $paper;
        foreach (array_keys($meta) as $k) {
            if (str_starts_with((string) $k, '_')) {
                unset($meta[$k]);
            }
        }
        $meta['status'] = $newStatus;
        $meta['updated_date'] = date('Y-m-d');
        AtomicStore::writeJson($targetDir . '/meta.json', $meta);

        if (!is_file($targetDir . '/body.md') && !empty($paper['_body_md'])) {
            @file_put_contents($targetDir . '/body.md', (string) $paper['_body_md'], LOCK_EX);
        }
        if (!is_file($targetDir . '/body_id.md') && !empty($paper['_body_id_md'])) {
            @file_put_contents($targetDir . '/body_id.md', (string) $paper['_body_id_md'], LOCK_EX);
        }
        if (!is_file($targetDir . '/paper.pdf') && !empty($paper['_pdf_path']) && is_file((string) $paper['_pdf_path'])) {
            @copy((string) $paper['_pdf_path'], $targetDir . '/paper.pdf');
        }

        AdminAuth::logAudit('paper_status', "Status paper '{$slug}' diubah menjadi {$newStatus}", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true, 'slug' => $slug, 'status' => $newStatus]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiSaveEntity(array $payload, string $actor): void
    {
        $repo = $this->app->repo();
        $existingMap = $repo->getEntitiesMapById(true);

        $name = tr_clean_text($payload['name'] ?? '', 120);
        $idInput = tr_slugify(tr_clean_text($payload['id'] ?? '', 60));
        $id = $idInput !== '' ? $idInput : tr_slugify($name);
        $existing = $existingMap[$id] ?? null;

        $isParent = ($id === 'teknotama') || ($existing !== null && ($existing['type'] ?? '') === 'parent');
        $slug = $isParent ? 'pt-teknotama-prakarsa-mulia' : (tr_slugify(tr_clean_text($payload['slug'] ?? '', 80)) ?: $id);
        $type = $isParent ? 'parent' : (in_array(($payload['type'] ?? ''), ['subsidiary', 'research_lab'], true) ? (string) $payload['type'] : 'subsidiary');

        $focusRaw = $payload['research_focus'] ?? '';
        $focus = is_array($focusRaw)
            ? array_values(array_filter(array_map(static fn (mixed $v): string => tr_clean_text($v, 60), $focusRaw)))
            : array_values(array_filter(array_map(static fn (string $v): string => tr_clean_text($v, 60), explode(',', (string) $focusRaw))));

        $logoFilename = is_array($existing) ? (string) ($existing['logo'] ?? '') : '';
        if (isset($_FILES['logo_file']) && is_array($_FILES['logo_file']) && (int) ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = $this->processImageUpload($_FILES['logo_file'], 'entity-' . $id);
            if (!$uploadRes['ok']) {
                $this->jsonResponse(422, ['ok' => false, 'error' => (string) $uploadRes['error']]);
                return;
            }
            $logoFilename = (string) $uploadRes['filename'];
        }

        $record = [
            'id'             => $id,
            'slug'           => $slug,
            'name'           => $name,
            'short_name'     => tr_clean_text($payload['short_name'] ?? '', 40) ?: $name,
            'type'           => $type,
            'locked'         => $isParent,
            'status'         => 'active',
            'website'        => tr_valid_http_url((string) ($payload['website'] ?? '')),
            'logo'           => $logoFilename,
            'founded_year'   => max(1950, min(2100, (int) ($payload['founded_year'] ?? date('Y')))),
            'headquarters'   => tr_clean_text($payload['headquarters'] ?? 'Jakarta, Indonesia', 80),
            'tagline'        => [
                'en' => tr_clean_text($payload['tagline_en'] ?? '', 200),
                'id' => tr_clean_text($payload['tagline_id'] ?? ($payload['tagline_en'] ?? ''), 200),
            ],
            'description'    => [
                'en' => tr_clean_multiline($payload['description_en'] ?? '', 1200),
                'id' => tr_clean_multiline($payload['description_id'] ?? ($payload['description_en'] ?? ''), 1200),
            ],
            'research_focus' => $focus,
            'created_at'     => is_array($existing) ? (string) ($existing['created_at'] ?? date(DATE_ATOM)) : date(DATE_ATOM),
            'updated_at'     => date(DATE_ATOM),
        ];

        $errors = SchemaValidator::validateEntity($record);
        if (count($errors) > 0) {
            $this->jsonResponse(422, ['ok' => false, 'error' => implode(' ', $errors)]);
            return;
        }

        $storePath = $this->dataDir . '/store/entities.json';
        $overlay = AtomicStore::readJson($storePath, []);
        if (!is_array($overlay)) {
            $overlay = [];
        }
        $byId = [];
        foreach ($overlay as $row) {
            if (is_array($row) && !empty($row['id'])) {
                $byId[(string) $row['id']] = $row;
            }
        }
        $byId[$id] = $record;
        AtomicStore::writeJson($storePath, array_values($byId));

        AdminAuth::logAudit('entity_save', "Menyimpan entitas '{$name}' ({$type})", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true, 'entity' => $record]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiSaveAuthor(array $payload, string $actor): void
    {
        $repo = $this->app->repo();
        $entitiesMap = $repo->getEntitiesMapById(true);
        $authorsMap = $repo->getAuthorsMapBySlug(true);

        $name = tr_clean_text($payload['name'] ?? '', 120);
        $slugInput = tr_slugify(tr_clean_text($payload['slug'] ?? '', 80));
        $slug = $slugInput !== '' ? $slugInput : tr_slugify($name);
        $existing = $authorsMap[$slug] ?? null;

        $avatarFilename = is_array($existing) ? (string) ($existing['avatar'] ?? '') : '';
        if (isset($_FILES['avatar_file']) && is_array($_FILES['avatar_file']) && (int) ($_FILES['avatar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = $this->processImageUpload($_FILES['avatar_file'], 'author-' . $slug);
            if (!$uploadRes['ok']) {
                $this->jsonResponse(422, ['ok' => false, 'error' => (string) $uploadRes['error']]);
                return;
            }
            $avatarFilename = (string) $uploadRes['filename'];
        }

        $record = [
            'id'              => is_array($existing) ? (string) ($existing['id'] ?? $slug) : $slug,
            'slug'            => $slug,
            'name'            => $name,
            'is_organization' => !empty($payload['is_organization']) && $payload['is_organization'] !== '0' && $payload['is_organization'] !== 'false',
            'role'            => [
                'en' => tr_clean_text($payload['role_en'] ?? 'Researcher', 140),
                'id' => tr_clean_text($payload['role_id'] ?? ($payload['role_en'] ?? 'Peneliti'), 140),
            ],
            'entity_id'       => tr_clean_text($payload['entity_id'] ?? 'teknotama', 60),
            'bio'             => [
                'en' => tr_clean_multiline($payload['bio_en'] ?? '', 1200),
                'id' => tr_clean_multiline($payload['bio_id'] ?? ($payload['bio_en'] ?? ''), 1200),
            ],
            'avatar'          => $avatarFilename,
            'links'           => [
                'google_scholar' => tr_valid_http_url((string) ($payload['google_scholar'] ?? '')),
                'orcid'          => tr_valid_http_url((string) ($payload['orcid'] ?? '')),
                'linkedin'       => tr_valid_http_url((string) ($payload['linkedin'] ?? '')),
                'github'         => tr_valid_http_url((string) ($payload['github'] ?? '')),
            ],
            'status'          => 'active',
            'created_at'      => is_array($existing) ? (string) ($existing['created_at'] ?? date(DATE_ATOM)) : date(DATE_ATOM),
            'updated_at'      => date(DATE_ATOM),
        ];

        $errors = SchemaValidator::validateAuthor($record, $entitiesMap);
        if (count($errors) > 0) {
            $this->jsonResponse(422, ['ok' => false, 'error' => implode(' ', $errors)]);
            return;
        }

        $storePath = $this->dataDir . '/store/authors.json';
        $overlay = AtomicStore::readJson($storePath, []);
        if (!is_array($overlay)) {
            $overlay = [];
        }
        $bySlug = [];
        foreach ($overlay as $row) {
            if (is_array($row) && !empty($row['slug'])) {
                $bySlug[(string) $row['slug']] = $row;
            }
        }
        $bySlug[$slug] = $record;
        AtomicStore::writeJson($storePath, array_values($bySlug));

        AdminAuth::logAudit('author_save', "Menyimpan profil peneliti '{$name}'", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true, 'author' => $record]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiSoftDelete(array $payload, string $actor): void
    {
        $itemType = tr_clean_text($payload['item_type'] ?? '', 20);
        $itemKey = tr_clean_text($payload['item_key'] ?? '', 120);
        $repo = $this->app->repo();

        if (!in_array($itemType, ['paper', 'entity', 'author'], true) || $itemKey === '') {
            $this->jsonResponse(422, ['ok' => false, 'error' => 'Parameter penghapusan tidak valid.']);
            return;
        }

        $label = $itemKey;
        $origin = 'store';

        if ($itemType === 'entity') {
            $ent = $repo->findEntityBySlug($itemKey, true);
            if ($ent === null) {
                $this->jsonResponse(404, ['ok' => false, 'error' => 'Entitas tidak ditemukan.']);
                return;
            }
            if (($ent['type'] ?? '') === 'parent' || !empty($ent['locked']) || ($ent['id'] ?? '') === 'teknotama') {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Entitas induk PT Teknotama Prakarsa Mulia terkunci dan tidak dapat dihapus.']);
                return;
            }
            $itemKey = (string) $ent['id'];
            $label = (string) $ent['name'];
            $refs = [];
            foreach ($repo->getAllPapers(true) as $p) {
                if (($p['entity_id'] ?? '') === $itemKey) {
                    $refs[] = (string) $p['slug'];
                }
            }
            if (count($refs) > 0) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Entitas masih dipakai oleh paper: ' . implode(', ', $refs)]);
                return;
            }
        } elseif ($itemType === 'author') {
            $au = $repo->findAuthorBySlug($itemKey, true);
            if ($au === null) {
                $this->jsonResponse(404, ['ok' => false, 'error' => 'Peneliti tidak ditemukan.']);
                return;
            }
            $label = (string) $au['name'];
            $refs = [];
            foreach ($repo->getAllPapers(true) as $p) {
                if (in_array($itemKey, (array) ($p['authors'] ?? []), true)) {
                    $refs[] = (string) $p['slug'];
                }
            }
            if (count($refs) > 0) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Peneliti masih tercantum di paper: ' . implode(', ', $refs)]);
                return;
            }
        } else {
            $paper = $repo->findPaperBySlug($itemKey, true);
            if ($paper === null) {
                $this->jsonResponse(404, ['ok' => false, 'error' => 'Publikasi tidak ditemukan.']);
                return;
            }
            $label = (string) ($paper['title'] ?? $itemKey);
            $origin = !empty($paper['_has_seed']) ? 'seed' : 'store';
        }

        $trashFile = $this->dataDir . '/trash.json';
        $trash = AtomicStore::readJson($trashFile, []);
        if (!is_array($trash)) {
            $trash = [];
        }
        $trashId = bin2hex(random_bytes(6));
        array_unshift($trash, [
            'trash_id'   => $trashId,
            'item_type'  => $itemType,
            'item_key'   => $itemKey,
            'label'      => $label,
            'origin'     => $origin,
            'deleted_by' => $actor,
            'deleted_at' => date(DATE_ATOM),
        ]);
        AtomicStore::writeJson($trashFile, $trash);
        AdminAuth::logAudit('soft_delete', "Memindahkan {$itemType} '{$itemKey}' ke Kotak Sampah", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true, 'trash_id' => $trashId]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiTrashRestore(array $payload, string $actor): void
    {
        $trashId = tr_clean_text($payload['trash_id'] ?? '', 40);
        $trashFile = $this->dataDir . '/trash.json';
        $trash = AtomicStore::readJson($trashFile, []);
        if (!is_array($trash)) {
            $this->jsonResponse(404, ['ok' => false, 'error' => 'Item sampah tidak ditemukan.']);
            return;
        }
        $remaining = [];
        $restored = null;
        foreach ($trash as $entry) {
            if (is_array($entry) && ($entry['trash_id'] ?? '') === $trashId) {
                $restored = $entry;
                continue;
            }
            $remaining[] = $entry;
        }
        if ($restored === null) {
            $this->jsonResponse(404, ['ok' => false, 'error' => 'Item sampah tidak ditemukan.']);
            return;
        }
        AtomicStore::writeJson($trashFile, $remaining);
        AdminAuth::logAudit('trash_restore', "Memulihkan {$restored['item_type']} '{$restored['item_key']}'", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiTrashPurge(array $payload, string $actor): void
    {
        $trashId = tr_clean_text($payload['trash_id'] ?? '', 40);
        $trashFile = $this->dataDir . '/trash.json';
        $trash = AtomicStore::readJson($trashFile, []);
        if (!is_array($trash)) {
            $this->jsonResponse(404, ['ok' => false, 'error' => 'Item sampah tidak ditemukan.']);
            return;
        }
        $remaining = [];
        $target = null;
        foreach ($trash as $entry) {
            if (is_array($entry) && ($entry['trash_id'] ?? '') === $trashId) {
                $target = $entry;
                continue;
            }
            $remaining[] = $entry;
        }
        if ($target === null) {
            $this->jsonResponse(404, ['ok' => false, 'error' => 'Item sampah tidak ditemukan.']);
            return;
        }

        if (($target['origin'] ?? 'store') === 'seed') {
            $this->jsonResponse(422, ['ok' => false, 'error' => 'Item bawaan Git (content/) tidak dapat di-purge lewat UI; biarkan di Kotak Sampah atau ubah ke Draft.']);
            return;
        }

        $type = (string) ($target['item_type'] ?? '');
        $key = (string) ($target['item_key'] ?? '');

        if ($type === 'paper') {
            AtomicStore::deleteStorePaperDir($key, $this->dataDir);
        } elseif ($type === 'entity') {
            $path = $this->dataDir . '/store/entities.json';
            $list = array_values(array_filter((array) AtomicStore::readJson($path, []), static fn (mixed $r): bool => is_array($r) && ($r['id'] ?? '') !== $key));
            AtomicStore::writeJson($path, $list);
        } elseif ($type === 'author') {
            $path = $this->dataDir . '/store/authors.json';
            $list = array_values(array_filter((array) AtomicStore::readJson($path, []), static fn (mixed $r): bool => is_array($r) && ($r['slug'] ?? '') !== $key));
            AtomicStore::writeJson($path, $list);
        }

        AtomicStore::writeJson($trashFile, $remaining);
        AdminAuth::logAudit('trash_purge', "Menghapus permanen {$type} '{$key}'", $actor, $this->dataDir);
        $this->jsonResponse(200, ['ok' => true]);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $actorUser
     */
    private function apiSaveTeamUser(array $payload, array $actorUser): void
    {
        $subMode = tr_clean_text($payload['sub_mode'] ?? 'create', 20);
        $users = AdminAuth::loadUsers($this->dataDir);

        if ($subMode === 'toggle' || $subMode === 'reset_password') {
            $targetUser = strtolower(trim((string) ($payload['username'] ?? '')));
            foreach ($users as $idx => $u) {
                if (strtolower((string) ($u['username'] ?? '')) !== $targetUser) {
                    continue;
                }
                if ($subMode === 'toggle') {
                    if ($targetUser === strtolower((string) $actorUser['username'])) {
                        $this->jsonResponse(422, ['ok' => false, 'error' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
                        return;
                    }
                    $users[$idx]['active'] = isset($u['active']) ? !$u['active'] : false;
                    AdminAuth::saveUsers($users, $this->dataDir);
                    AdminAuth::logAudit('user_toggle', "Status akun '{$targetUser}' diubah", (string) $actorUser['username'], $this->dataDir);
                    $this->jsonResponse(200, ['ok' => true]);
                    return;
                }
                $newPass = (string) ($payload['new_password'] ?? '');
                if (strlen($newPass) < 8) {
                    $this->jsonResponse(422, ['ok' => false, 'error' => 'Password baru minimal 8 karakter.']);
                    return;
                }
                $users[$idx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
                AdminAuth::saveUsers($users, $this->dataDir);
                AdminAuth::logAudit('user_reset_pass', "Password '{$targetUser}' direset oleh admin", (string) $actorUser['username'], $this->dataDir);
                $this->jsonResponse(200, ['ok' => true]);
                return;
            }
            $this->jsonResponse(404, ['ok' => false, 'error' => 'Akun tidak ditemukan.']);
            return;
        }

        $username = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', trim((string) ($payload['username'] ?? ''))) ?? '');
        $fullName = tr_clean_text($payload['full_name'] ?? '', 80);
        $role = (($payload['role'] ?? 'editor') === 'admin') ? 'admin' : 'editor';
        $password = (string) ($payload['password'] ?? '');

        if (strlen($username) < 3 || strlen($username) > 32) {
            $this->jsonResponse(422, ['ok' => false, 'error' => 'Username minimal 3 karakter.']);
            return;
        }
        if (strlen($password) < 8) {
            $this->jsonResponse(422, ['ok' => false, 'error' => 'Password minimal 8 karakter.']);
            return;
        }
        foreach ($users as $u) {
            if (strtolower((string) ($u['username'] ?? '')) === $username) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Username sudah terdaftar.']);
                return;
            }
        }

        $users[] = [
            'user_id'       => 'USR-' . str_pad((string) (count($users) + 1), 3, '0', STR_PAD_LEFT),
            'username'      => $username,
            'full_name'     => $fullName !== '' ? $fullName : $username,
            'role'          => $role,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'active'        => true,
            'created_at'    => date(DATE_ATOM),
            'last_login_at' => '',
        ];
        AdminAuth::saveUsers($users, $this->dataDir);
        AdminAuth::logAudit('user_create', "Menambahkan akun '{$username}' ({$role})", (string) $actorUser['username'], $this->dataDir);
        $this->jsonResponse(200, ['ok' => true, 'username' => $username]);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $user
     */
    private function apiChangeOwnPassword(array $payload, array $user): void
    {
        $curr = (string) ($payload['current_password'] ?? '');
        $next = (string) ($payload['new_password'] ?? '');
        if (strlen($next) < 8) {
            $this->jsonResponse(422, ['ok' => false, 'error' => 'Password baru minimal 8 karakter.']);
            return;
        }
        $users = AdminAuth::loadUsers($this->dataDir);
        $target = strtolower((string) $user['username']);
        foreach ($users as $idx => $u) {
            if (strtolower((string) ($u['username'] ?? '')) !== $target) {
                continue;
            }
            if (!password_verify($curr, (string) ($u['password_hash'] ?? ''))) {
                $this->jsonResponse(422, ['ok' => false, 'error' => 'Password saat ini tidak cocok.']);
                return;
            }
            $users[$idx]['password_hash'] = password_hash($next, PASSWORD_BCRYPT, ['cost' => 12]);
            AdminAuth::saveUsers($users, $this->dataDir);
            AdminAuth::logAudit('password_change', 'Mengubah password akun sendiri', $target, $this->dataDir);
            $this->jsonResponse(200, ['ok' => true]);
            return;
        }
        $this->jsonResponse(404, ['ok' => false, 'error' => 'Akun tidak ditemukan.']);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, filename?: string, error?: string}
     */
    private function processImageUpload(array $file, string $prefix): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload gambar gagal (kode: ' . $err . ').'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > TR_MAX_IMAGE_BYTES) {
            return ['ok' => false, 'error' => 'Ukuran gambar maksimal 2 MB.'];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $origName = strtolower((string) ($file['name'] ?? ''));
        if (str_ends_with($origName, '.svg')) {
            return ['ok' => false, 'error' => 'Upload SVG ditolak demi keamanan. Gunakan PNG, JPG, atau WebP.'];
        }
        $imgInfo = @getimagesize($tmp);
        if (!is_array($imgInfo)) {
            return ['ok' => false, 'error' => 'File bukan gambar valid (PNG, JPG, atau WebP).'];
        }
        $mime = (string) ($imgInfo['mime'] ?? '');
        $extMap = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            return ['ok' => false, 'error' => 'Format gambar wajib PNG, JPG, atau WebP.'];
        }

        AtomicStore::ensureDataStructure($this->dataDir);
        $cleanPrefix = tr_slugify($prefix) ?: 'media';
        $filename = substr($cleanPrefix, 0, 50) . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $extMap[$mime];
        $dest = $this->dataDir . '/store/media/' . $filename;

        $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $dest) : @rename($tmp, $dest);
        if (!$moved && !@copy($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan berkas gambar ke store/media/.'];
        }
        return ['ok' => true, 'filename' => $filename];
    }

    private function downloadBackupSnapshot(): void
    {
        $repo = $this->app->repo();
        $snapshot = [
            'exported_at' => date(DATE_ATOM),
            'entities'    => $repo->getAllEntities(true),
            'authors'     => $repo->getAllAuthors(true),
            'papers'      => array_map(static function (array $p): array {
                foreach (array_keys($p) as $k) {
                    if (str_starts_with((string) $k, '_')) {
                        unset($p[$k]);
                    }
                }
                return $p;
            }, $repo->getAllPapers(true)),
            'trash'       => AtomicStore::readJson($this->dataDir . '/trash.json', []),
            'audit_logs'  => AtomicStore::readJson($this->dataDir . '/audit_logs.json', []),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="teknoresearch-backup-' . date('Ymd-His') . '.json"');
        echo json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function sendAdminSecurityHeaders(): void
    {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Cache-Control: no-store, private');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
    }

    private function redirectAdmin(): void
    {
        http_response_code(302);
        header('Location: ' . tr_url('admin/'));
    }

    /**
     * @param array<string, mixed> $body
     */
    private function jsonResponse(int $code, array $body): void
    {
        http_response_code($code);
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['tr_flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return ?array{type: string, message: string}
     */
    private function popFlash(): ?array
    {
        $flash = $_SESSION['tr_flash'] ?? null;
        unset($_SESSION['tr_flash']);
        return is_array($flash) ? $flash : null;
    }
}
