<?php
/**
 * DashboardService — Aggregates data for dashboard views.
 *
 * Combines data from multiple repositories for dashboard display.
 */
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';

class DashboardService
{
    private WorkRepository $workRepo;
    private EmployeeRepository $empRepo;
    private HistoryRepository $histRepo;

    public function __construct()
    {
        $this->workRepo = new WorkRepository();
        $this->empRepo  = new EmployeeRepository();
        $this->histRepo = new HistoryRepository();
    }

    /**
     * Get all dashboard summary stats.
     */
    public function getSummary(): array
    {
        return [
            'work_active'  => $this->workRepo->countByStatus('active'),
            'work_planned' => $this->workRepo->countByStatus('planned'),
            'work_today'   => $this->histRepo->countToday(),
            'emp_total'    => $this->empRepo->countAll(),
            'emp_free'     => $this->empRepo->countByWorkStatus(WORK_STATUS_FREE),
            'emp_busy'     => $this->empRepo->countByWorkStatus(WORK_STATUS_BUSY),
        ];
    }

    /**
     * Get active jobs for dashboard table.
     */
    public function getActiveJobs(): array
    {
        return $this->workRepo->findByStatus('active', 'w.start_time DESC');
    }

    /**
     * Get planned jobs for dashboard table.
     */
    public function getPlannedJobs(): array
    {
        return $this->workRepo->findByStatus('planned', 'w.start_time ASC');
    }
}
