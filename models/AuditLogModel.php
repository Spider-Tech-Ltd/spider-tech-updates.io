<?php

/**
 * AuditLogModel - Persists immutable audit entries for sensitive administrative actions.
 */
class AuditLogModel
{
    private ?PDO $db;

    public function __construct(?PDO $db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $this->db = (new Database())->getConnection();
        }
    }

    /**
     * Record an administrative action safely (non-fatal if table not yet migrated).
     *
     * @param array<string, mixed> $details
     */
    public function log(
        int $adminId,
        string $adminName,
        string $action,
        string $entityType,
        string|int|null $entityId = null,
        array $details = []
    ): bool {
        if (!$this->db) {
            return false;
        }
        try {
            $stmt = $this->db->prepare("
                INSERT INTO admin_audit_logs (admin_id, admin_name, action, entity_type, entity_id, details_json, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            return $stmt->execute([
                $adminId,
                substr($adminName, 0, 100),
                substr($action, 0, 80),
                substr($entityType, 0, 50),
                $entityId !== null ? substr((string)$entityId, 0, 64) : null,
                !empty($details) ? json_encode($details) : null,
                Security::getClientIp(),
                substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $e) {
            error_log('AuditLogModel::log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve recent audit logs for admin review.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentLogs(int $limit = 100): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM admin_audit_logs ORDER BY created_at DESC, id DESC LIMIT :lim");
            $stmt->bindValue(':lim', max(1, min(500, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }
}
