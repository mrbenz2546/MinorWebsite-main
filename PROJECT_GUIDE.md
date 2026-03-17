# MinorWebsite — คู่มือโปรเจคฉบับตกผลึก

> **เป้าหมาย:** อ่านไฟล์นี้ไฟล์เดียว → เข้าใจโปรเจคทั้งหมด
> ระบบบริหารจัดการงานพนักงาน (Work Management System) สร้างด้วย PHP + MariaDB + Bootstrap 5

---

## สารบัญ

1. [ภาพรวมระบบ](#1-ภาพรวมระบบ)
2. [โครงสร้างไฟล์](#2-โครงสร้างไฟล์)
3. [Data Flow — การไหลของข้อมูล](#3-data-flow)
4. [Layer Architecture](#4-layer-architecture)
5. [Core Layer — รากฐานของระบบ](#5-core-layer)
6. [Repository Layer — ชั้นข้อมูล](#6-repository-layer)
7. [Service Layer — ชั้น Business Logic](#7-service-layer)
8. [View Layer — หน้าที่ผู้ใช้เห็น](#8-view-layer)
9. [Security — ระบบความปลอดภัย](#9-security)
10. [Work Lifecycle — วงจรชีวิตของงาน](#10-work-lifecycle)
11. [ฟังก์ชันสำคัญ ทุกจุด](#11-ฟังก์ชันสำคัญ)
12. [Assets (JS / CSS)](#12-assets)
13. [Real-time: SSE + Polling](#13-real-time)
14. [connect.php vs Database.php](#14-legacy-vs-new)
15. [Calendar / Schedule System](#15-calendar-system)
16. [Export: Excel + PDF](#16-export)
17. [Debug Guide — ตามหาปัญหา](#17-debug-guide)
18. [Database Schema ย่อ](#18-database-schema)
19. [แผนการเรียน 1 วัน](#19-แผนการเรียน)

---

## 1. ภาพรวมระบบ

```
ผู้ใช้ 2 กลุ่ม:
  admin / super_admin  →  จัดการงาน, พนักงาน, แผนงาน, ประวัติ
  employee             →  ดูงานของตัวเอง, check-in, รับ/ปิดงาน
```

**Features หลัก:**
| Feature | ไฟล์หลัก |
|---------|----------|
| Dashboard | `index.php`, `dashboard/dashboard.php` |
| มอบหมายงาน (Planning) | `planning.php`, `work/add_work_ajax.php` |
| เริ่ม/ปิดงาน | `work/start_work_ajax.php`, `work/end_work_ajax.php` |
| ประวัติงาน | `history/history.php`, `history/history_detail.php` |
| จัดการพนักงาน | `employee/employee_index.php`, `employee/add_employee.php` |
| แผนที่/สาขา | `map/map_overview.php`, `map/manage_store.php` |
| ตารางกะงาน | `calendar/schedule_table.php` |
| Notifications | `notifications/get_notifications.php` |

---

## 2. โครงสร้างไฟล์

```
MinorWebsite-main/
│
├── config.php              ← Helper functions + Constants ทั้งหมด
├── connect.php             ← Legacy $conn (MySQLi ดั้งเดิม — บางจุดยังใช้)
├── auth_guard.php          ← ตรวจ session, role, timeout
├── index.php               ← Dashboard Admin (หน้าหลัก)
├── login.php               ← หน้า Login
├── logout.php              ← ล้าง session + redirect
├── planning.php            ← หน้ามอบหมายงาน
├── employee_index.php      ← หน้า Employee (role: employee)
│
├── core/                   ← รากฐาน (ไม่มี business logic)
│   ├── Database.php        ← Singleton DB wrapper
│   ├── BaseRepository.php  ← Abstract base สำหรับ Repository ทุกตัว
│   ├── WorkStatus.php      ← Constants: สถานะงาน + Priority
│   ├── Validator.php       ← Validate input ทุกประเภท
│   ├── Logger.php          ← เขียน log ไฟล์
│   ├── Routes.php          ← URL constants ทั้งระบบ
│   └── JsonResponse.php    ← Helper ส่ง JSON response
│
├── repositories/           ← ชั้นเดียวที่คุยกับ DB โดยตรง
│   ├── WorkRepository.php
│   ├── EmployeeRepository.php
│   ├── HistoryRepository.php
│   ├── DeviceRepository.php
│   ├── MapRepository.php
│   ├── ScheduleRepository.php
│   └── NotificationRepository.php
│
├── services/               ← Business logic (ไม่รู้จัก DB โดยตรง)
│   ├── WorkService.php
│   ├── EmployeeService.php
│   └── DashboardService.php
│
├── layout/                 ← HTML ที่ใช้ซ้ำ
│   ├── header.php          ← <head> + include CSS
│   ├── navbar.php          ← Navigation bar
│   └── footer.php          ← </body> + include JS
│
├── employee/               ← Pages + partials สำหรับพนักงาน
├── work/                   ← AJAX endpoints สำหรับจัดการงาน
├── history/                ← ดูประวัติ + export
├── map/                    ← จัดการสาขา/อุปกรณ์ (AJAX)
├── calendar/               ← ตารางกะ/schedule
├── notifications/          ← Notification endpoints
├── dashboard/              ← Dashboard API + view
│
├── assets/
│   ├── css/                ← CSS แยกต่อหน้า + style.css global
│   └── js/                 ← JS แยกต่อหน้า + main.js global
│
└── uploads/
    ├── checkin/            ← รูปถ่าย check-in
    └── work_reports/       ← รูปรายงานงาน
```

---

## 3. Data Flow

### กรณี: Admin กด "มอบหมายงาน"

```
[Browser] form submit
    ↓
planning.php  →  POST  →  work/add_work_ajax.php
                              ↓
                         verifyCsrf()              ← ตรวจ CSRF token
                              ↓
                         WorkService::createWork()
                              ↓
                    ┌─────────────────────┐
                    │  Validator::work()  │  ← validate input
                    └─────────────────────┘
                              ↓
                    MapRepository::getPlaceName()
                    EmployeeRepository::getFullName()
                              ↓
                    WorkRepository::create()       ← INSERT work
                    DeviceRepository::addToWork()  ← INSERT work_devices
                    NotificationRepository::create() ← INSERT notification
                              ↓
                    JsonResponse::success([...])
                              ↓
[Browser] JS รับ JSON → อัปเดต UI โดยไม่ reload
```

### กรณี: Admin กด "ปิดงาน"

```
[Browser] click ปิดงาน
    ↓ AJAX POST
work/end_work_ajax.php
    ↓
WorkService::endWork($workId)
    ↓
Database::beginTransaction()
    ↓
    ├── HistoryRepository::create()        ← copy งาน → history table
    ├── DeviceRepository::addToHistory()   ← copy อุปกรณ์ → history_devices
    ├── WorkRepository::deleteWork()       ← ลบงานจาก work table
    └── EmployeeRepository::setFree()      ← อัปเดตสถานะพนักงาน
    ↓
Database::commit()   (ถ้า error → rollback ทั้งหมด)
    ↓
NotificationRepository::create('completed')
    ↓
JsonResponse::success()
```

---

## 4. Layer Architecture

```
┌──────────────────────────────────────┐
│  VIEW (PHP + HTML)                   │  ← index.php, planning.php, ...
│  รับ request → แสดงผล               │
└───────────────┬──────────────────────┘
                │ เรียกใช้
┌───────────────▼──────────────────────┐
│  SERVICE LAYER                       │  ← WorkService, EmployeeService
│  Business logic + ประสานงาน         │
└───────────────┬──────────────────────┘
                │ เรียกใช้
┌───────────────▼──────────────────────┐
│  REPOSITORY LAYER                    │  ← WorkRepository, ...
│  SQL queries อย่างเดียว              │
└───────────────┬──────────────────────┘
                │ ใช้
┌───────────────▼──────────────────────┐
│  CORE: Database (Singleton)          │  ← Database.php
│  MySQLi connection + prepared stmts  │
└──────────────────────────────────────┘
```

**กฎสำคัญ:**
- View ห้ามเขียน SQL โดยตรง
- Repository ห้ามมี business logic (ไม่ตัดสินใจ ทำได้แค่ query)
- Service ไม่รู้จัก `$_POST`, `$_SESSION` — รับแค่ array ที่สะอาดแล้ว

---

## 5. Core Layer

### 5.1 `core/Database.php` — Singleton DB Wrapper

```
Pattern: Singleton (มี connection เดียวตลอด request)

วิธีใช้:
  $db = Database::getInstance();   ← ได้ instance เดิมเสมอ

Methods:
  fetchAll($sql, $types, $params)  → array[]   ← SELECT หลายแถว
  fetchOne($sql, $types, $params)  → ?array    ← SELECT แถวเดียว
  execute($sql, $types, $params)   → int       ← INSERT/UPDATE/DELETE (คืน affected_rows)
  insert($sql, $types, $params)    → int       ← INSERT (คืน insert_id)
  beginTransaction()               → void
  commit()                         → void
  rollback()                       → void
  getConnection()                  → mysqli    ← ดึง raw connection (ใช้น้อย)
```

**$types คืออะไร?**
```php
// MySQLi bind_param types:
"i"  = integer
"s"  = string
"d"  = double/float
"b"  = blob

// ตัวอย่าง:
$db->fetchAll("SELECT * FROM work WHERE emp_id = ? AND status = ?", "ss", [$empId, $status]);
//                                                                    ^^
//                                                          emp_id=string, status=string
```

---

### 5.2 `core/BaseRepository.php` — Abstract Base

```php
abstract class BaseRepository {
    protected Database $db;  // ทุก Repository ได้ DB ผ่าน constructor

    // Proxy methods — ส่งต่อไป Database
    protected function fetchAll(...)  → array
    protected function fetchOne(...)  → ?array
    protected function execute(...)   → int
    protected function insert(...)    → int
    protected function conn()         → mysqli   // raw connection (ใช้ใน transaction)
}
```

---

### 5.3 `core/WorkStatus.php` — Constants

```php
final class WorkStatus {
    const PLANNED = 'planned';   ← งานที่ยังไม่เริ่ม
    const ACTIVE  = 'active';    ← งานที่กำลังทำ
    const DONE    = 'done';      ← งานที่จบแล้ว (ใช้ใน getLatestPerEmployee)
    const ALL     = [self::PLANNED, self::ACTIVE, self::DONE];
}

final class Priority {
    const CRITICAL = 'critical';  ← ด่วนมาก (แดง)
    const HIGH     = 'high';      ← ด่วน (เหลือง)
    const NORMAL   = 'normal';    ← ปกติ (น้ำเงิน)
    const LOW      = 'low';       ← ต่ำ (เทา)
    const ORDER_SQL = "FIELD(priority,'critical','high','normal','low')";
    //                                       ↑ ใช้ใน ORDER BY เพื่อเรียงตาม priority
}
```

---

### 5.4 `core/Validator.php` — Input Validation

```php
final class Validator {
    // ใช้ก่อนทุก Service method ที่รับ user input

    static work(array $data): string[]     // validate สร้างงาน
    static employee(array $data): string[] // validate สร้างพนักงาน
    static login(array $data): string[]    // validate login

    static str(string $value): string      // trim + strip_tags
    static int(mixed $value): int          // max(0, (int)value)
}

// Pattern การใช้:
$errors = Validator::work($input);
if ($errors) {
    return ['ok' => false, 'msg' => implode(' | ', $errors)];
}
```

---

### 5.5 `core/Logger.php` — Logging

```php
// เขียน log ที่ /logs/app-YYYY-MM-DD.log

Logger::error('endWork failed', ['work_id' => 51, 'error' => $e->getMessage()]);
Logger::info('Login failed',    ['username' => 'john', 'ip' => '192.168.1.1']);
Logger::audit('delete_work',    'admin01', ['work_id' => 51]);
```

---

### 5.6 `core/Routes.php` — URL Constants

```php
// ใช้แทน hardcoded URL string เพื่อให้แก้ที่เดียว
Routes::INDEX           → BASE_URL . '/index.php'
Routes::PLANNING        → BASE_URL . '/planning.php'
Routes::PLANNING_TODAY  → BASE_URL . '/planning.php?view=today'
Routes::EMPLOYEE_EDIT   → BASE_URL . '/employee/edit_employee.php'
Routes::WORK_ADD        → BASE_URL . '/work/add_work_ajax.php'
Routes::WORK_START      → BASE_URL . '/work/start_work_ajax.php'
Routes::WORK_END        → BASE_URL . '/work/end_work_ajax.php'
// ... ดูทั้งหมดใน core/Routes.php
```

---

## 6. Repository Layer

### 6.1 `WorkRepository.php`

| Method | SQL Table | คืนค่า | ใช้ที่ |
|--------|-----------|--------|--------|
| `findById($id)` | work + employee_info | ?array | WorkService |
| `findByStatus($status)` | work + employee_info | array[] | planning.php |
| `findByStatusWithContact($status)` | work + employee_info + map | array[] | index.php |
| `countByStatus($status)` | work | int | dashboard |
| `getSummary()` | work | array | DashboardService |
| `getByEmployeeAndStatus($empId, $status)` | work | array[] | employee pages |
| `getActiveDevices()` | work_devices + work | array[] | index.php |
| `getActiveCheckins()` | work + employee_info + map | array[] | checkins.php |
| `getLatestPerEmployee()` | work UNION history | array[] | index.php |
| `getRemainingByEmployee()` | work | array[] | index.php |
| `create($data)` | work | int (insert_id) | WorkService |
| `startWork($id)` | work | bool | WorkService |
| `updateEmployee($id, $empId)` | work | bool | WorkService |
| `deleteWork($id)` | work + work_devices | bool | WorkService |

**SQL Injection Protection ใน ORDER BY:**
```php
private const ALLOWED_ORDERS = ['start_time DESC', 'start_time ASC', "FIELD(...)"];
private function safeOrder(string $order): string {
    return in_array($order, self::ALLOWED_ORDERS, true) ? $order : 'start_time DESC';
}
```

---

### 6.2 `EmployeeRepository.php`

| Method | ใช้ที่ |
|--------|--------|
| `findAll()` | index.php, modals |
| `findById($empId)` | edit pages |
| `findByWorkDate($date)` | index.php (พนักงานทำงานวันนี้) |
| `findAccount($username)` | EmployeeService::authenticate |
| `empIdExists($id)` | EmployeeService::createEmployee |
| `usernameExists($username)` | EmployeeService::createEmployee |
| `countAll()` | DashboardService |
| `countByWorkStatus($status)` | DashboardService |
| `create($data)` | EmployeeService |
| `createAccount($data)` | EmployeeService |
| `update($empId, $data)` | EmployeeService |
| `delete($empId)` | EmployeeService |
| `setWorking($empId)` | WorkService::startWork |
| `setFree($empId)` | WorkService::endWork |
| `getFullName($empId)` | WorkService |

---

### 6.3 `DeviceRepository.php` — Centralized Device Logic

```
ก่อน Refactor: WorkRepository และ HistoryRepository ต่างมี addDevice() ของตัวเอง
หลัง Refactor:  รวมทุกอย่างใน DeviceRepository เดียว

work_devices table:
  addToWork($workId, $dev)     ← เพิ่มอุปกรณ์ตอนสร้างงาน
  getByWorkId($workId)         ← ดึงอุปกรณ์ของงาน
  getByWorkIds($workIds[])     ← ดึงหลายงานพร้อมกัน (IN clause)
  deleteByWorkId($workId)      ← ลบอุปกรณ์ตอนลบงาน

history_devices table:
  addToHistory($historyId, $dev) ← copy อุปกรณ์ตอนปิดงาน
  getByHistoryId($historyId)    ← ดึงอุปกรณ์จากประวัติ
```

---

### 6.4 `HistoryRepository.php`

```
history table = งานที่จบแล้ว (เมื่อ endWork() ถูกเรียก)

create($data)           → int (history_id)
findAll($filters)       → array[] (พร้อม filter date/search)
findById($historyId)    → ?array
countAll()              → int
```

---

### 6.5 `MapRepository.php`

```
map table = ข้อมูลสาขา/สถานที่

getPlaceName($mapId)    → string (ชื่อสาขา)
findAll()               → array[]
findById($mapId)        → ?array
```

---

### 6.6 `NotificationRepository.php`

```
notifications table

create($data)           → void (INSERT notification)
getByEmployee($empId)   → array[] (notification ของพนักงาน)
markRead($id)           → void
markAllRead($empId)     → void
delete($id)             → void
```

---

## 7. Service Layer

### 7.1 `WorkService.php` — Business Logic ของงาน

**Dependencies (Injected in constructor):**
```
WorkService
  ├── WorkRepository
  ├── EmployeeRepository
  ├── HistoryRepository
  ├── DeviceRepository
  ├── MapRepository
  └── NotificationRepository
```

**Methods:**

```php
createWork(array $input): array
  1. Validator::work($input)          ← ตรวจ input
  2. MapRepository::getPlaceName()    ← ดึงชื่อสาขา
  3. EmployeeRepository::getFullName() ← ดึงชื่อพนักงาน
  4. WorkRepository::create()         ← INSERT work
  5. DeviceRepository::addToWork()    ← INSERT devices (loop)
  6. NotificationRepository::create() ← INSERT notification 'assigned'
  7. ถ้า status = active → empRepo::setWorking() + notif 'started'
  คืน: ['ok' => bool, 'work_id' => int, 'msg' => string]

startWork(int $workId): array
  1. ตรวจว่า work มีอยู่ + status = 'planned'
  2. WorkRepository::startWork()      ← UPDATE status='active'
  3. EmployeeRepository::setWorking() ← UPDATE work_status='ไม่ว่าง'
  4. NotificationRepository::create() ← INSERT 'started'
  คืน: ['ok' => bool, ...]

endWork(int $workId, string $solution): array
  *** ใช้ Transaction ***
  1. ตรวจว่า work มีอยู่ + status = 'active'
  2. beginTransaction()
  3.   HistoryRepository::create()          ← INSERT history
  4.   DeviceRepository::addToHistory()     ← INSERT history_devices (loop)
  5.   WorkRepository::deleteWork()         ← DELETE work + work_devices
  6.   EmployeeRepository::setFree()        ← UPDATE work_status='ว่าง'
  7. commit() / rollback() ถ้า error
  8. NotificationRepository::create('completed') ← นอก transaction
  คืน: ['ok' => bool, 'history_id' => int, ...]

deleteWork(int $workId): array
  1. ตรวจว่า status ≠ 'active' (ห้ามลบงานที่กำลังทำ)
  2. WorkRepository::deleteWork()

swapEmployee(int $workId, string $newEmpId): array
  1. WorkRepository::updateEmployee()
  2. คืนชื่อพนักงานใหม่
```

---

### 7.2 `EmployeeService.php` — Business Logic ของพนักงาน

```php
createEmployee(array $input): array
  1. Validator::employee($input)      ← ตรวจ input ทั้งหมด
  2. ตรวจ empId + username ซ้ำ
  3. uploadProfileImage()             ← ตรวจ MIME จริง (ป้องกัน spoofing)
  4. beginTransaction()
  5.   repo::create()                 ← INSERT employee_info
  6.   repo::createAccount()          ← INSERT accounts (password_hash)
  7. commit() / rollback()

authenticate(string $username, string $password): array
  *** Brute-force Protection ***
  1. ดึง fail count จาก Session (key = 'login_fail_' + md5(IP))
  2. ถ้า count >= 5 ในช่วง 15 นาที → return error + เวลาที่เหลือ
  3. repo::findAccount($username)
  4. ตรวจ account status ≠ 'disabled'
  5. password_verify($password, $hash)
  6. ถ้าผิด → recordFailedLogin() + Logger::info()
  7. ถ้าถูก → ล้าง throttle key ออกจาก session
  คืน: ['ok' => bool, 'account' => [...]]
```

---

## 8. View Layer

### 8.1 Request Flow ทุกหน้า

```php
// ทุก PHP view page เริ่มด้วย pattern นี้:
session_start();
require_once __DIR__ . '/auth_guard.php';    // ตรวจ session + timeout
requireRole(['admin', 'super_admin']);        // ตรวจ role

require_once __DIR__ . '/config.php';        // constants + helpers
require_once __DIR__ . '/connect.php';       // $conn legacy

// ... require repositories / services

$pageTitle = 'ชื่อหน้า';
$pageCss   = ['filename.css'];   // CSS เฉพาะหน้า
$pageJs    = ['filename.js'];    // JS เฉพาะหน้า
require_once __DIR__ . '/layout/header.php'; // render <head> + load CSS

// ... PHP logic + HTML content

require_once __DIR__ . '/layout/footer.php'; // render </body> + load JS
```

---

### 8.2 `layout/header.php`

```
รับตัวแปร: $pageTitle, $pageCss[]
สิ่งที่ include:
  - Bootstrap 5.3.0 (CDN)
  - FontAwesome 6.5.0 (CDN)
  - assets/css/style.css (global)
  - assets/css/{$css} (เฉพาะหน้า)
  - layout/navbar.php
```

### 8.3 `layout/footer.php`

```
รับตัวแปร: $pageJs[]
สิ่งที่ include:
  - Bootstrap 5.3.0 JS (CDN)
  - assets/js/main.js (global)
  - assets/js/{$js} (เฉพาะหน้า)
  - define BASE_URL ใน JS window object
```

---

### 8.4 หน้าหลัก `index.php` (Admin Dashboard)

```
ข้อมูลที่ดึง:
  WorkRepository::getLatestPerEmployee()     → งานล่าสุดต่อพนักงาน (UNION 3 tables)
  WorkRepository::getActiveDevices()         → อุปกรณ์ที่กำลังใช้
  WorkRepository::getRemainingByEmployee()   → งานค้างต่อพนักงาน
  EmployeeRepository::findByWorkDate($today) → พนักงานที่ทำงานวันนี้
  EmployeeRepository::findAll()              → พนักงานทั้งหมด (สำหรับ swap modal)
  WorkRepository::findByStatusWithContact()  → planned/active cards

แสดง:
  1. ตารางพนักงาน (งานล่าสุด, งานค้างเหลือ, กะงาน)
  2. การ์ด "แผนงาน (ยังไม่เริ่ม)"
  3. การ์ด "งานที่กำลังทำ"
  4. Modal เปลี่ยนพนักงาน (swap)
```

---

### 8.5 AJAX Endpoints (`work/`)

| File | Method | Action | Response |
|------|--------|--------|----------|
| `add_work_ajax.php` | POST | สร้างงาน | JSON |
| `start_work_ajax.php` | POST | เริ่มงาน | JSON |
| `end_work_ajax.php` | POST | ปิดงาน | JSON |
| `delete_work_ajax.php` | POST | ลบงาน | JSON |
| `get_works_ajax.php` | GET | ดึงรายการงาน | JSON |
| `update_planned_emp_ajax.php` | POST | swap พนักงาน | JSON |
| `events_stream.php` | GET | SSE stream | text/event-stream |
| `checkins.php` | GET | ดู check-in | HTML |

---

## 9. Security

### 9.1 CSRF Protection

```php
// ทุก form ต้องมี:
<?= csrfField() ?>
// จะ render: <input type="hidden" name="csrf_token" value="abc123...">

// AJAX: ส่ง header
headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }

// ทุก POST endpoint ต้องเริ่มด้วย:
verifyCsrf();
// ถ้า token ไม่ตรง → redirect + ?err=session_expired
```

### 9.2 Session Timeout

```php
define('SESSION_TIMEOUT', 8 * 3600);  // 8 ชั่วโมง

// ทุก request ที่ผ่าน requireLogin():
if (time() - $_SESSION['last_active'] > SESSION_TIMEOUT) {
    session_destroy();
    → redirect login.php?expired=1
}
$_SESSION['last_active'] = time();  // รีเซ็ตนาฬิกา
```

### 9.3 Brute-force Login Protection

```
กลไก: Session-based, ต่อ IP
Limit: 5 ครั้งที่ผิด → ล็อค 15 นาที

Session key: 'login_fail_' + md5($ip)
Structure:   ['count' => int, 'last' => timestamp]

ขั้นตอน:
1. ดึง fail record จาก session
2. ถ้า count >= 5 และ time() - last < 900 → reject + แสดงเวลาที่เหลือ
3. ถ้าพ้น 15 นาทีแล้ว → reset count
4. ล็อกอินผิด → count + 1
5. ล็อกอินถูก → unset session key
```

### 9.4 File Upload Security

```php
// config.php: uploadProfileImage()
$allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES[$input]['tmp_name']);  // ตรวจ MIME จริง (ไม่ใช่ extension)
// ← ป้องกัน: rename shell.php → shell.jpg แล้ว upload

if ($_FILES[$input]['size'] > 5 * 1024 * 1024) return null; // จำกัด 5MB
```

### 9.5 SQL Injection Prevention

```php
// ทุก query ใช้ Prepared Statements
$db->fetchAll("SELECT * FROM work WHERE status = ?", "s", [$status]);
// ไม่มีการต่อ string ใน SQL โดยตรง (ยกเว้น ORDER BY)

// ORDER BY ใช้ allowlist:
private const ALLOWED_ORDERS = ['start_time DESC', ...];
private function safeOrder(string $order): string {
    return in_array($order, self::ALLOWED_ORDERS, true) ? $order : 'start_time DESC';
}
```

### 9.6 Role-based Access

```
super_admin  → ทุกอย่าง + จัดการ admin อื่น
admin        → จัดการงาน, พนักงาน, แผนงาน
employee     → ดูงานตัวเอง, check-in, รับ/ปิดงาน

// กำหนดที่ต้นไฟล์:
requireRole(['admin', 'super_admin']);   // บล็อก employee
requireRole(['employee']);              // บล็อก admin
```

---

## 10. Work Lifecycle

```
สถานะงาน (WorkStatus):

  [สร้างงาน]
       ↓
  PLANNED ──────────────────────────────┐
  (รอเริ่ม)                            │ deleteWork()
       │ startWork()                    │ (ลบได้เฉพาะ planned)
       ↓                                │
  ACTIVE ────────────────────────────── ┘
  (กำลังทำ)
       │ endWork()
       ↓
  history table  ← ย้ายมาอยู่ที่นี่ (ลบจาก work table)
  (จบแล้ว)

Employee Status (เปลี่ยนพร้อมกับงาน):
  setWorking()  →  work_status = 'ไม่ว่าง'   (ตอน startWork)
  setFree()     →  work_status = 'ว่าง'       (ตอน endWork)
```

---

## 11. ฟังก์ชันสำคัญ

### `config.php` — Helper Functions

| Function | รับ | คืน | ใช้ที่ |
|----------|-----|-----|--------|
| `priorityBadge($p)` | string | HTML badge | ทุกหน้าที่แสดงงาน |
| `categoryBadge($c)` | string | HTML badge | ทุกหน้าที่แสดงงาน |
| `shiftBadge($code)` | string | HTML badge | index.php ตารางพนักงาน |
| `contactDisplay($name, $phone)` | string, string | HTML | history, map pages |
| `equipmentStatusBadge($s)` | string | HTML badge | map pages |
| `flashRedirect($msg, $url, $type)` | - | void | หลัง form submit |
| `getFlash()` | - | HTML alert | header.php |
| `csrfToken()` | - | string | ทุก form |
| `csrfField()` | - | HTML input | ทุก form |
| `verifyCsrf()` | - | void | ทุก POST endpoint |
| `uploadProfileImage($input, $empId)` | - | ?string | employee create/edit |

### `core/JsonResponse.php`

```php
// AJAX endpoints ใช้:
JsonResponse::success(['work_id' => $id, 'msg' => 'สำเร็จ']);
JsonResponse::error('เกิดข้อผิดพลาด', 400);

// คืน: Content-Type: application/json + exit
```

---

## 12. Assets

### `assets/js/main.js` — Global JS

```javascript
// ฟังก์ชันที่ใช้ทั่วทั้งระบบ:
getNotifIcon(type)        // คืน HTML icon สำหรับ notification
                          // type: 'assigned'|'started'|'completed'|'ot'
                          // ใช้ CSS class .notif-icon .notif-icon--{type}

// Notification polling (ดึงทุก 30 วินาที)
// Server-Sent Events (SSE) ถ้า browser รองรับ → fallback เป็น polling
```

### `assets/css/style.css` — Global CSS

```css
/* Notification icon classes */
.notif-icon { ... }           /* base */
.notif-icon--assigned  { }   /* เขียว */
.notif-icon--started   { }   /* น้ำเงิน */
.notif-icon--completed { }   /* เขียวอมน้ำเงิน */
.notif-icon--ot        { }   /* ส้ม */
.notif-icon--default   { }   /* เทา */
```

### `assets/css/index.css` — Dashboard CSS

```css
.badge-work-status { font-size: 0.72rem; }   /* badge สถานะงาน */
.work-time-label   { font-size: 0.75rem; }   /* เวลาใต้ badge */
```

---

## 13. Real-time

### ระบบ SSE (Server-Sent Events) — `work/events_stream.php`

```
ปัญหา: Admin ต้องการเห็นสถานะงานแบบ real-time โดยไม่ต้อง refresh

วิธีการ:
  Browser เปิด connection ค้างไว้กับ events_stream.php
  PHP loop ตรวจ DB ทุก 3 วินาที → ถ้าเปลี่ยน → ส่ง event กลับ

กลไก State Detection:
  getStateHash() → SELECT ทุก work ที่ planned/active
               → GROUP_CONCAT(id:status:emp_id) + count history วันนี้
               → md5(ผลลัพธ์) = fingerprint ของสถานะ
  ถ้า hash เปลี่ยน → ส่ง event 'workchange' → JS reload ข้อมูล
```

**SSE Headers ที่สำคัญ:**
```php
header('Content-Type: text/event-stream');   // บอก browser ว่าเป็น SSE
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');             // ปิด Nginx buffer (สำคัญมาก)
session_write_close();                        // ปล่อย session lock ทันที
                                              // ← ถ้าไม่ทำ: request อื่นจะถูกบล็อก
```

**Heartbeat (ทุก 25 วินาที):**
```
echo ": ping\n\n";   ← comment ใน SSE protocol
                      ← กัน proxy/load balancer ตัด idle connection
```

**Flow ใน Browser (main.js):**
```javascript
// 1. ลองใช้ SSE ก่อน
const es = new EventSource('/work/events_stream.php');
es.addEventListener('workchange', () => reloadData());

// 2. ถ้า browser ไม่รองรับ SSE → fallback เป็น polling ทุก 30 วินาที
if (!window.EventSource) {
    setInterval(reloadData, 30000);
}
```

---

## 14. Legacy vs New

### `connect.php` vs `core/Database.php`

| | connect.php | Database.php |
|---|---|---|
| Pattern | Global `$conn` | Singleton instance |
| Charset | utf8 | utf8mb4 (รองรับ emoji) |
| Query | Raw `$conn->query()` | Prepared statements |
| ใช้ใน | บางไฟล์เก่า, events_stream | Repository ทั้งหมด |
| ปัญหา | SQL injection risk ถ้าต่อ string | ปลอดภัย — params แยกเสมอ |

**ทำไม connect.php ยังอยู่?**
```
เพราะบางไฟล์เก่า (events_stream, export files) ยังใช้ $conn โดยตรง
ในอนาคตควรย้ายทั้งหมดไปใช้ Database::getInstance()
```

---

## 15. Calendar System

### ระบบตารางกะงาน (`calendar/`)

```
schedule table: emp_id, date, shift_code, activity_status

Shift codes:
  M1-M5  = กะเช้า (Morning) → badge เขียว
  OT1    = ทำงานล่วงเวลา   → badge เหลือง
  H      = หยุด             → badge แดง
  V      = พักร้อน          → badge เหลือง
  P      = ประชุม/โปรเจค   → badge เทา
```

**Auto-sync ตอนโหลด index.php:**
```php
// calendar/auto_update.php — require ทุกครั้งที่โหลด index.php
$todaySchedules = $schedRepo->getTodaySchedules($today);
foreach ($todaySchedules as $r) {
    $empRepo->updateActivityStatus($r['emp_id'], $r['status_to_update']);
}
// ← อัปเดต activity_status ของพนักงานให้ตรงกับตารางกะของวันนี้อัตโนมัติ
```

| File | หน้าที่ |
|------|--------|
| `calendar/schedule_table.php` | หน้าดูตารางกะ (admin) |
| `calendar/manage_schedule.php` | หน้าจัดการตารางกะ |
| `calendar/save_schedule_ajax.php` | บันทึก/แก้ไขกะ (AJAX) |
| `calendar/auto_update.php` | Auto-sync (require จาก index.php) |

---

## 16. Export

### Export Excel — `history/export_history_excel.php`

```
ไม่ใช้ library พิเศษ — ใช้ header trick

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="history.xls"');

จากนั้น echo HTML table → Excel เปิดได้
รับ GET params: ?date=YYYY-MM-DD&search=text

Flow:
  GET request → filter history → echo HTML table → browser download
```

### Export PDF — `history/export_history_pdf.php`

```
Routes::EXPORT_EXCEL  → history/export_history_excel.php
Routes::EXPORT_PDF    → history/export_history_pdf.php
```

---

## 17. Debug Guide

### ตามหา Bug ตาม Flow นี้

**"บันทึกงานแล้ว แต่ไม่ปรากฏ"**
```
1. Network tab → AJAX POST → add_work_ajax.php → ok:true ไหม?
2. WorkService::createWork() → return error ไหม?
3. WorkRepository::create() → SQL ถูกต้องไหม?
4. logs/app-YYYY-MM-DD.log → มี error ไหม?
```

**"ปิดงานแล้ว แต่ history ไม่มี"**
```
1. WorkService::endWork() ใช้ Transaction
2. เช็ค logs/ → "endWork failed" → transaction rollback ทั้งหมด
3. อาจเกิดจาก FK constraint / HistoryRepository SQL ผิด
```

**"Login ไม่ได้"**
```
1. $_SESSION['login_fail_xxx'] count >= 5 ไหม? → รอ 15 นาที
2. accounts.status = 'disabled' ไหม?
3. logs/ → 'Login failed' บันทึกไว้ไหม?
```

**"SSE ไม่ update"**
```
1. Network tab → events_stream.php connected ไหม?
2. session_write_close() มีใน events_stream.php ไหม?
3. ถ้า SSE ล้มเหลว → main.js fallback เป็น polling 30 วินาที
```

**Log format:**
```
/logs/app-YYYY-MM-DD.log

[2026-03-14 14:30:00] ERROR endWork failed {"work_id":51,"error":"..."}
[2026-03-14 14:31:00] INFO  Login failed {"username":"john","ip":"..."}
[2026-03-14 14:32:00] AUDIT delete_work admin01 {"work_id":51}
```

---

## 18. Database Schema ย่อ

```sql
-- พนักงาน
employee_info
  emp_id (PK, VARCHAR)  full_name  line_id  phone_number
  profile_img  work_status ('ว่าง'|'ไม่ว่าง')
  activity_status ('ทำงาน'|'หยุด'|'ลา'|'OT')

-- บัญชีผู้ใช้
accounts
  id  emp_id (FK)  email  username  password (bcrypt)
  role ('employee'|'admin'|'super_admin')  status

-- งานปัจจุบัน
work
  id (PK)  emp_id (FK)  map_id (FK)  place_name  job_detail
  priority  category  note  start_time
  status ('planned'|'active')  checkin_photo

-- อุปกรณ์ของงาน
work_devices
  id (PK)  work_id (FK→work CASCADE DELETE)
  action  device_type  qty  device_name  note

-- งานที่จบแล้ว
history
  id (PK)  emp_id  full_name  place_name  job_detail
  priority  category  solution  start_time  end_time  map_id  checkin_photo

-- อุปกรณ์ประวัติ
history_devices
  id (PK)  history_id (FK→history)
  action  device_type  qty  device_name  note

-- สาขา
map
  id (PK)  place_name  address  contact_name  contact_phone
  google_map_link  lat  lng

-- แจ้งเตือน
notifications
  id (PK)  emp_id (FK)  work_id  type  title  message  is_read  created_at

-- ตารางกะ
schedule
  id (PK)  emp_id (FK)  date  shift_code  status_to_update
```

---

## 19. แผนการเรียน 1 วัน

### ช่วงเช้า — รากฐาน (2 ชั่วโมง)

```
1. core/Database.php       → Singleton + prepared statements + $types string
2. core/BaseRepository.php → Abstract base + proxy methods
3. core/WorkStatus.php     → constants: PLANNED, ACTIVE, DONE, Priority
4. config.php              → helper functions ทุกตัว + BASE_URL detection
5. auth_guard.php          → session + role + 8h timeout
```

**Checkpoint:** อธิบายได้ว่า Singleton คืออะไร, `"ssi"` ใน bind_param หมายความว่าอะไร, Prepared Statement ป้องกัน SQL Injection ยังไง

---

### ช่วงสาย — Repository + Service (2 ชั่วโมง)

```
6.  repositories/WorkRepository.php      → ทุก method + SQL + ALLOWED_ORDERS
7.  repositories/DeviceRepository.php   → ทำไมถึงแยกออกมา
8.  services/WorkService.php            → endWork() อย่างละเอียด (transaction)
9.  services/EmployeeService.php        → authenticate() (brute-force throttle)
10. core/JsonResponse.php               → requirePost() pattern
```

**Checkpoint:** วาด Data Flow ของ endWork() จากคลิก → AJAX → Service → 4 Repositories → DB → response ได้

---

### ช่วงบ่าย — Views + Real-time (2 ชั่วโมง)

```
11. index.php                → $workRepo, $empRepo ถูกเรียกยังไง
12. planning.php             → form + assets/js/planning.js AJAX
13. work/add_work_ajax.php   → endpoint รับ POST + เรียก WorkService
14. work/end_work_ajax.php   → endpoint เรียก WorkService::endWork
15. work/events_stream.php   → SSE loop + getStateHash() + heartbeat
16. history/history.php      → filter + pagination
```

**Checkpoint:** ติดตาม request ตั้งแต่คลิก "เริ่มงาน" ใน browser จนถึง `UPDATE work SET status='active'` ใน DB ได้

---

### ช่วงเย็น — ทบทวน + Debug (1 ชั่วโมง)

```
17. assets/js/main.js        → SSE + fallback polling + getNotifIcon()
18. calendar/auto_update.php → auto-sync กะงาน
19. วาด Architecture Diagram ด้วยมือ (ไม่ดูไฟล์)
20. ลอง trace bug: "ปิดงานแล้ว แต่ history ไม่มี"
    → logs/ → WorkService::endWork → Transaction → rollback
```

---

## สรุป 10 Pattern ต้องจำ

```
1.  Singleton     → Database: instance เดียวตลอด request ทั้งหมด
2.  Repository    → ชั้นเดียวที่เขียน SQL ไม่มี SQL ในที่อื่น
3.  Service       → รวม logic หลาย Repository + จัดการ transaction
4.  Transaction   → endWork: สำเร็จทั้งหมด หรือล้มทั้งหมด (atomic)
5.  Validator     → เรียกก่อน Service ทำงานทุกครั้ง ไม่รับ input สกปรก
6.  CSRF          → ทุก POST form ต้องมี token + ทุก AJAX ต้องมี X-CSRF-TOKEN
7.  allowlist     → ORDER BY ผ่าน safeOrder() ก่อนเสมอ
8.  MIME check    → ตรวจ content จริงจาก finfo ไม่เชื่อ extension
9.  Brute-force   → session throttle ต่อ IP: 5 ครั้ง / 15 นาที
10. Session TTL   → 8 ชั่วโมง ทุก request รีเซ็ตนาฬิกา
```

---

*สร้าง: 2026-03-14 | MinorWebsite-main | PHP 8.2 / MariaDB / Bootstrap 5.3*
