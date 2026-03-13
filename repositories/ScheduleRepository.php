<?php
/**
 * ScheduleRepository — Database queries for employee_schedule + shift_settings tables.
 *
 * Tables: employee_schedule, shift_settings
 */
require_once __DIR__ . '/../core/BaseRepository.php';

class ScheduleRepository extends BaseRepository
{
    public function getByMonth(int $year, int $month): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        return $this->fetchAll(
            "SELECT * FROM employee_schedule WHERE work_date BETWEEN ? AND ? ORDER BY work_date, emp_id",
            "ss", [$startDate, $endDate]
        );
    }

    public function getByEmployee(string $empId, string $startDate, string $endDate): array
    {
        return $this->fetchAll(
            "SELECT * FROM employee_schedule WHERE emp_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date",
            "sss", [$empId, $startDate, $endDate]
        );
    }

    public function getTodaySchedules(string $date): array
    {
        return $this->fetchAll(
            "SELECT * FROM employee_schedule WHERE work_date = ?",
            "s", [$date]
        );
    }

    public function save(array $data): void
    {
        $existing = $this->fetchOne(
            "SELECT id FROM employee_schedule WHERE emp_id = ? AND work_date = ?",
            "ss", [$data['emp_id'], $data['work_date']]
        );

        if ($existing) {
            $this->execute(
                "UPDATE employee_schedule SET shift_code=?, status_to_update=?, job_location_link=?, job_name=? WHERE id=?",
                "ssssi",
                [$data['shift_code'], $data['status_to_update'], $data['job_location_link'] ?? '', $data['job_name'] ?? '', $existing['id']]
            );
        } else {
            $this->execute(
                "INSERT INTO employee_schedule (emp_id, work_date, shift_code, status_to_update, job_location_link, job_name)
                 VALUES (?, ?, ?, ?, ?, ?)",
                "ssssss",
                [$data['emp_id'], $data['work_date'], $data['shift_code'], $data['status_to_update'],
                 $data['job_location_link'] ?? '', $data['job_name'] ?? '']
            );
        }
    }

    public function delete(string $empId, string $workDate): bool
    {
        return $this->execute(
            "DELETE FROM employee_schedule WHERE emp_id = ? AND work_date = ?",
            "ss", [$empId, $workDate]
        ) > 0;
    }

    public function getShiftSettings(): array
    {
        return $this->fetchAll("SELECT * FROM shift_settings ORDER BY shift_code");
    }
}
