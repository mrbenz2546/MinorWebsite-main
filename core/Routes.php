<?php
/**
 * Routes — Centralized URL paths for the application.
 *
 * Usage:  href="<?= Routes::INDEX ?>"
 *         header('Location: ' . Routes::LOGIN);
 *
 * All paths are relative to BASE_URL, which is defined in config.php.
 * Include after config.php is loaded.
 */
final class Routes
{
    // ========== Main ==========
    const INDEX    = BASE_URL . '/index.php';
    const LOGIN    = BASE_URL . '/login.php';
    const LOGOUT   = BASE_URL . '/logout.php';

    // ========== Dashboard ==========
    const DASHBOARD = BASE_URL . '/dashboard/dashboard.php';

    // ========== Planning ==========
    const PLANNING       = BASE_URL . '/planning.php';
    const PLANNING_TODAY = BASE_URL . '/planning.php?view=today';

    // ========== History ==========
    const HISTORY        = BASE_URL . '/history/history.php';
    const HISTORY_DETAIL = BASE_URL . '/history/history_detail.php';
    const EXPORT_EXCEL   = BASE_URL . '/history/export_history_excel.php';
    const EXPORT_PDF     = BASE_URL . '/history/export_history_pdf.php';

    // ========== Employee ==========
    const EMPLOYEE_LIST   = BASE_URL . '/employee/employee_index.php';
    const EMPLOYEE_ADD    = BASE_URL . '/employee/add_employee.php';
    const EMPLOYEE_EDIT   = BASE_URL . '/employee/edit_employee.php';
    const EMPLOYEE_INDEX  = BASE_URL . '/employee_index.php';

    // ========== Map ==========
    const MAP_OVERVIEW    = BASE_URL . '/map/map_overview.php';
    const MAP_MANAGE      = BASE_URL . '/map/manage_store.php';

    // ========== Calendar ==========
    const SCHEDULE        = BASE_URL . '/calendar/schedule_table.php';

    // ========== Work (AJAX endpoints) ==========
    const WORK_ADD        = BASE_URL . '/work/add_work_ajax.php';
    const WORK_START      = BASE_URL . '/work/start_work_ajax.php';
    const WORK_END        = BASE_URL . '/work/end_work_ajax.php';
    const WORK_DELETE     = BASE_URL . '/work/delete_work_ajax.php';
    const WORK_GET        = BASE_URL . '/work/get_works_ajax.php';
    const WORK_CHECKINS   = BASE_URL . '/work/checkins.php';
    const WORK_EVENTS     = BASE_URL . '/work/events_stream.php';
}
