<?php
/**
 * TeknoTools — Request & Voting Repository Abstraction (PHP 8.3-strict)
 *
 * Antarmuka terpisah memudahkan migrasi penyimpanan Fase 2 (mis. ke Supabase)
 * tanpa mengubah logika API maupun tampilan frontend.
 */

declare(strict_types=1);

interface TktRequestRepositoryInterface
{
    public function listRequests(string $voterHash, string $sort = 'top', string $category = 'all'): array;

    public function createRequest(string $title, string $description, string $category, string $lang, string $authorHash): array;

    public function toggleVote(int $requestId, string $voterHash): array;
}

class TktSqliteRequestRepository implements TktRequestRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listRequests(string $voterHash, string $sort = 'top', string $category = 'all'): array
    {
        $where = ["r.status != 'hidden'"];
        $params = [$voterHash];

        if ($category !== 'all' && $category !== '') {
            $where[] = 'r.category = ?';
            $params[] = $category;
        }

        $orderSql = $sort === 'newest'
            ? 'r.created_at DESC, r.votes_count DESC'
            : 'r.votes_count DESC, r.created_at DESC';

        $sql = '
            SELECT
                r.id,
                r.title,
                r.description,
                r.category,
                r.lang,
                r.status,
                r.votes_count,
                r.created_at,
                CASE WHEN v.voter_hash IS NOT NULL THEN 1 ELSE 0 END AS has_voted
            FROM tool_requests r
            LEFT JOIN tool_votes v
                ON v.request_id = r.id AND v.voter_hash = ?
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ' . $orderSql . '
            LIMIT 100
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id'          => (int) $row['id'],
                'title'       => (string) $row['title'],
                'description' => (string) $row['description'],
                'category'    => (string) $row['category'],
                'lang'        => (string) $row['lang'],
                'status'      => (string) $row['status'],
                'votes_count' => (int) $row['votes_count'],
                'created_at'  => (int) $row['created_at'],
                'has_voted'   => ((int) $row['has_voted']) === 1,
            ];
        }
        return $out;
    }

    public function createRequest(string $title, string $description, string $category, string $lang, string $authorHash): array
    {
        $now = time();
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO tool_requests (title, description, category, lang, status, votes_count, author_hash, created_at)
                VALUES (?, ?, ?, ?, ?, 1, ?, ?)
            ');
            $stmt->execute([$title, $description, $category, $lang, 'open', $authorHash, $now]);
            $newId = (int) $this->pdo->lastInsertId();

            $voteStmt = $this->pdo->prepare('INSERT INTO tool_votes (request_id, voter_hash, created_at) VALUES (?, ?, ?)');
            $voteStmt->execute([$newId, $authorHash, $now]);
            $this->pdo->exec('COMMIT');

            return [
                'id'          => $newId,
                'title'       => $title,
                'description' => $description,
                'category'    => $category,
                'lang'        => $lang,
                'status'      => 'open',
                'votes_count' => 1,
                'created_at'  => $now,
                'has_voted'   => true,
            ];
        } catch (Throwable $e) {
            try {
                $this->pdo->exec('ROLLBACK');
            } catch (Throwable $ignored) {
            }
            throw $e;
        }
    }

    public function toggleVote(int $requestId, string $voterHash): array
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $reqStmt = $this->pdo->prepare("SELECT id, votes_count FROM tool_requests WHERE id = ? AND status != 'hidden'");
            $reqStmt->execute([$requestId]);
            $req = $reqStmt->fetch();
            if (!$req) {
                $this->pdo->exec('COMMIT');
                return ['found' => false];
            }

            $chk = $this->pdo->prepare('SELECT 1 FROM tool_votes WHERE request_id = ? AND voter_hash = ?');
            $chk->execute([$requestId, $voterHash]);
            $alreadyVoted = $chk->fetchColumn() !== false;

            if ($alreadyVoted) {
                $del = $this->pdo->prepare('DELETE FROM tool_votes WHERE request_id = ? AND voter_hash = ?');
                $del->execute([$requestId, $voterHash]);
                $upd = $this->pdo->prepare('UPDATE tool_requests SET votes_count = MAX(0, votes_count - 1) WHERE id = ?');
                $upd->execute([$requestId]);
                $hasVoted = false;
            } else {
                $ins = $this->pdo->prepare('INSERT INTO tool_votes (request_id, voter_hash, created_at) VALUES (?, ?, ?)');
                $ins->execute([$requestId, $voterHash, time()]);
                $upd = $this->pdo->prepare('UPDATE tool_requests SET votes_count = votes_count + 1 WHERE id = ?');
                $upd->execute([$requestId]);
                $hasVoted = true;
            }

            $cntStmt = $this->pdo->prepare('SELECT votes_count FROM tool_requests WHERE id = ?');
            $cntStmt->execute([$requestId]);
            $newCount = (int) $cntStmt->fetchColumn();
            $this->pdo->exec('COMMIT');

            return [
                'found'       => true,
                'id'          => $requestId,
                'votes_count' => $newCount,
                'has_voted'   => $hasVoted,
            ];
        } catch (Throwable $e) {
            try {
                $this->pdo->exec('ROLLBACK');
            } catch (Throwable $ignored) {
            }
            throw $e;
        }
    }
}
