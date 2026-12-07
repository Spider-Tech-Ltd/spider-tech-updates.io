<?php
class AdminBaseController extends BaseController {
    public function __construct() {
        parent::__construct();
        // Check if we are on the login page to avoid redirect loops
        $currentUrl = $_GET['url'] ?? '';
        if ($currentUrl !== 'admin/login' && !$this->isAdminLoggedIn()) {
            $this->redirect('admin/login');
        }
    }

    protected function isAdminLoggedIn() {
        return isset($_SESSION['admin_id']);
    }

    /**
     * Enforce server-side role-based access control for administrative actions.
     *
     * @param array<int, string> $allowedRoles
     */
    protected function requireRole(array $allowedRoles = ['Super Admin', 'Admin', 'Editor']): void {
        if (!$this->isAdminLoggedIn()) {
            http_response_code(401);
            $this->redirect('admin/login');
        }
        $role = trim((string)($_SESSION['admin_privilege'] ?? ''));
        if ($role === '' || !in_array($role, $allowedRoles, true)) {
            if ($this->isAjax()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Insufficient administrative permissions for this action.']);
                exit();
            }
            http_response_code(403);
            echo '403 Forbidden — Insufficient administrative permissions.';
            exit();
        }
    }

    /**
     * Enforce CSRF token validation on state-changing admin requests.
     */
    protected function requireAdminCsrf(): void {
        if (!Security::validateCsrfRequest()) {
            if ($this->isAjax()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Invalid or expired security token.']);
                exit();
            }
            $_SESSION['admin_lms_error'] = 'Invalid or expired security token. Please refresh and try again.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/admin/lms/courses')));
            exit();
        }
    }

    /**
     * Record a sensitive administrative mutation to admin_audit_logs.
     *
     * @param array<string, mixed> $details
     */
    protected function auditLog(string $action, string $entityType, string|int|null $entityId = null, array $details = []): void {
        $audit = new AuditLogModel($this->db);
        $audit->log(
            (int)($_SESSION['admin_id'] ?? 0),
            (string)($_SESSION['admin_name'] ?? 'Admin'),
            $action,
            $entityType,
            $entityId,
            $details
        );
    }

    protected function renderAdmin($view, $data = []) {
        extract($data);
        $header = ROOT_PATH . "/views/admin/layout/header.php";
        $sidebar = ROOT_PATH . "/views/admin/layout/sidebar.php";
        $viewFile = ROOT_PATH . "/views/admin/$view.php";
        $footer = ROOT_PATH . "/views/admin/layout/footer.php";

        if (file_exists($header)) include $header;
        if (file_exists($sidebar)) include $sidebar;
        if (file_exists($viewFile)) include $viewFile;
        if (file_exists($footer)) include $footer;
    }
}
