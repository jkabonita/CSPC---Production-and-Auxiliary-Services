<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;

/** Durable copies of private uploads; the deployment filesystem is only a cache. */
class VehiclePassDocumentStorage
{
    public const FIELDS = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
    private const TABLE = 'vehicle_pass_document_chunks';
    // Bound each INSERT well below MySQL's packet limit, including base64 overhead.
    private const CHUNK_BYTES = 262144;
    private BaseConnection $db;
    private string $directory;

    public function __construct(?BaseConnection $db = null, ?string $directory = null)
    {
        $this->db = $db ?? Database::connect();
        $this->directory = $directory ?? WRITEPATH . 'uploads/vehicle_pass_documents/';
    }

    /** Called before an application references an uploaded filename. */
    public function store(string $filename): void
    {
        $this->validateFilename($filename);
        $content = @file_get_contents($this->directory . $filename);
        if ($content === false || $content === '' || strlen($content) > 5 * 1024 * 1024) {
            throw new RuntimeException('Document could not be saved. Please upload it again.');
        }
        $this->ensureTable();
        $digest = hash('sha256', $content);
        if (!$this->db->transBegin()) {
            throw new RuntimeException('Document storage is unavailable. Please try again.');
        }
        try {
            if (!$this->db->table(self::TABLE)->where('filename', $filename)->delete()) {
                throw new RuntimeException('Could not replace document copy.');
            }
            foreach (str_split($content, self::CHUNK_BYTES) as $index => $chunk) {
                $saved = $this->db->table(self::TABLE)->insert([
                    'filename' => $filename,
                    'chunk_index' => $index,
                    'content_base64' => base64_encode($chunk),
                    'byte_size' => strlen($content),
                    'sha256' => $digest,
                ]);
                if (!$saved) {
                    throw new RuntimeException('Could not save document copy.');
                }
            }
            if (!$this->db->transStatus()) {
                throw new RuntimeException('Document storage failed.');
            }
            if (!$this->db->transCommit()) {
                throw new RuntimeException('Document storage could not be committed.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw new RuntimeException('Document could not be saved. Please try uploading again.', 0, $e);
        }
    }

    /** Remove a newly staged upload when its application save failed. */
    public function discard(string $filename): void
    {
        $this->validateFilename($filename);
        if ($this->db->tableExists(self::TABLE) && !$this->db->table(self::TABLE)->where('filename', $filename)->delete()) {
            throw new RuntimeException('Could not remove staged document.');
        }
        if (is_file($this->directory . $filename)) unlink($this->directory . $filename);
    }

    public function read(string $filename): ?string
    {
        $this->validateFilename($filename);
        $rows = $this->db->tableExists(self::TABLE)
            ? $this->db->table(self::TABLE)->where('filename', $filename)->orderBy('chunk_index')->get()->getResultArray()
            : [];
        if ($rows) {
            $content = '';
            foreach ($rows as $index => $row) {
                $chunk = base64_decode($row['content_base64'], true);
                if ((int) $row['chunk_index'] !== $index || $chunk === false) {
                    throw new RuntimeException('Stored document is incomplete.');
                }
                $content .= $chunk;
            }
            if (strlen($content) !== (int) $rows[0]['byte_size'] || !hash_equals($rows[0]['sha256'], hash('sha256', $content))) {
                throw new RuntimeException('Stored document failed its integrity check.');
            }
            return $content;
        }

        // Existing disk uploads continue to work and are archived when first opened.
        $content = @file_get_contents($this->directory . $filename);
        if ($content === false || $content === '') {
            return null;
        }
        try {
            $this->store($filename);
        } catch (\Throwable $e) {
            log_message('error', 'Unable to archive an existing vehicle document: {error}', ['error' => $e->getMessage()]);
        }
        return $content;
    }

    /** Check all cards without fetching document contents. */
    public function availability(array $application): array
    {
        $filenames = array_filter(array_intersect_key($application, array_flip(self::FIELDS)));
        $stored = [];
        if ($filenames && $this->db->tableExists(self::TABLE)) {
            $stored = array_column($this->db->table(self::TABLE)->select('filename')->distinct()
                ->whereIn('filename', array_values($filenames))->get()->getResultArray(), 'filename');
        }
        $available = [];
        foreach (self::FIELDS as $field) {
            $filename = $application[$field] ?? '';
            $available[$field] = $filename && (in_array($filename, $stored, true)
                || (basename($filename) === $filename && is_file($this->directory . $filename)));
        }
        return $available;
    }

    /** Only call after the controller has checked authentication and ownership. */
    public function respond(ResponseInterface $response, string $filename, bool $download = false): ResponseInterface
    {
        $response->setHeader('Cache-Control', 'private, no-store');
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $content = $this->read($filename);
        if ($content === null) {
            return $response->setStatusCode(404)->setJSON([
                'message' => 'This document is no longer available. Please request a reupload from the applicant.',
            ]);
        }
        $mime = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ][strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        return $response->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) strlen($content))
            ->setBody($content);
    }

    private function validateFilename(string $filename): void
    {
        if (!preg_match('/\A[a-zA-Z0-9_.-]+\z/', $filename) || strlen($filename) > 255 || $filename === '.' || $filename === '..') {
            throw new RuntimeException('Invalid document filename.');
        }
    }

    private function ensureTable(): void
    {
        if ($this->db->tableExists(self::TABLE)) {
            return;
        }
        // MySQL DDL implicitly commits: uploads call store BEFORE the application transaction.
        if ($this->db->transDepth > 0) {
            throw new RuntimeException('Initialize document storage before starting a transaction.');
        }
        $forge = Database::forge($this->db);
        $forge->addField([
            'filename' => ['type' => 'VARCHAR', 'constraint' => 255],
            'chunk_index' => ['type' => 'INT', 'unsigned' => true],
            'content_base64' => ['type' => 'MEDIUMTEXT'],
            'byte_size' => ['type' => 'INT', 'unsigned' => true],
            'sha256' => ['type' => 'CHAR', 'constraint' => 64],
        ]);
        $forge->addKey(['filename', 'chunk_index'], true);
        if (!$forge->createTable(self::TABLE, true, $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [])) {
            throw new RuntimeException('Document storage could not be initialized.');
        }
    }
}
