<?php
/**
 * EmployeeService — Business logic for employee management.
 *
 * Handles: CRUD employee + account, profile updates, status management.
 */
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../core/Logger.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../config.php';

class EmployeeService
{
    private EmployeeRepository $repo;

    public function __construct()
    {
        $this->repo = new EmployeeRepository();
    }

    /**
     * Create employee + account in a single transaction.
     */
    public function createEmployee(array $input): array
    {
        // Validate ผ่าน Validator ก่อน
        $errors = Validator::employee($input);
        if ($errors) {
            return ['ok' => false, 'msg' => implode(' | ', $errors)];
        }

        $empId    = Validator::str($input['emp_id'] ?? '');
        $fullName = Validator::str($input['full_name'] ?? '');
        $username = Validator::str($input['username'] ?? '');
        $email    = Validator::str($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $role     = $input['role'] ?? 'employee';

        if ($this->repo->empIdExists($empId)) {
            return ['ok' => false, 'msg' => "รหัสพนักงาน $empId มีอยู่ในระบบแล้ว!"];
        }
        if ($this->repo->usernameExists($username)) {
            return ['ok' => false, 'msg' => "Username \"$username\" ถูกใช้งานแล้ว!"];
        }

        $imgName = uploadProfileImage('profile_img', $empId) ?? 'default.png';

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $this->repo->create([
                'emp_id'          => $empId,
                'full_name'       => $fullName,
                'line_id'         => $input['line_id'] ?? '',
                'phone_number'    => $input['phone_number'] ?? '',
                'profile_img'     => $imgName,
                'work_status'     => $input['work_status'] ?? WORK_STATUS_FREE,
                'activity_status' => $input['activity_status'] ?? ACTIVITY_WORK,
            ]);

            $this->repo->createAccount([
                'emp_id'   => $empId,
                'email'    => $email,
                'username' => $username,
                'password' => $password,
                'role'     => $role,
            ]);

            $db->commit();
            return ['ok' => true, 'msg' => 'เพิ่มพนักงานและสร้างบัญชีเรียบร้อยแล้ว!'];
        } catch (Exception $e) {
            $db->rollback();
            Logger::error('createEmployee failed', ['emp_id' => $empId, 'error' => $e->getMessage()]);
            return ['ok' => false, 'msg' => 'เกิดข้อผิดพลาดในการสร้างพนักงาน'];
        }
    }

    /**
     * Update employee info (name, contact, optional profile image).
     */
    public function updateEmployee(string $empId, array $input): array
    {
        if (empty($empId)) {
            return ['ok' => false, 'msg' => 'ข้อมูลไม่ครบ'];
        }

        $imgName = uploadProfileImage('profile_img', $empId);

        $data = [
            'full_name'    => $input['full_name'] ?? '',
            'line_id'      => $input['line_id'] ?? '',
            'phone_number' => $input['phone_number'] ?? '',
        ];
        if ($imgName) {
            $data['profile_img'] = $imgName;
        }

        $success = $this->repo->update($empId, $data);
        return $success
            ? ['ok' => true, 'msg' => 'แก้ไขข้อมูลสำเร็จ!']
            : ['ok' => false, 'msg' => 'เกิดข้อผิดพลาดในการแก้ไข'];
    }

    /**
     * Delete employee.
     */
    public function deleteEmployee(string $empId): array
    {
        $success = $this->repo->delete($empId);
        return $success
            ? ['ok' => true, 'msg' => 'ลบข้อมูลเรียบร้อยแล้ว']
            : ['ok' => false, 'msg' => 'เกิดข้อผิดพลาดในการลบ'];
    }

    /**
     * Login authentication.
     */
    public function authenticate(string $username, string $password): array
    {
        $account = $this->repo->findAccount($username);
        if (!$account) {
            return ['ok' => false, 'msg' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
        }
        if (($account['status'] ?? '') === 'disabled') {
            return ['ok' => false, 'msg' => 'บัญชีนี้ถูกระงับ'];
        }
        if ($password !== $account['password']) {
            return ['ok' => false, 'msg' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
        }

        return [
            'ok'      => true,
            'account' => $account,
        ];
    }

    /**
     * Get dashboard-ready stats.
     */
    public function getStats(): array
    {
        return [
            'total' => $this->repo->countAll(),
            'free'  => $this->repo->countByWorkStatus(WORK_STATUS_FREE),
            'busy'  => $this->repo->countByWorkStatus(WORK_STATUS_BUSY),
        ];
    }
}
