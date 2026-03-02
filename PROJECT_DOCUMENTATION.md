# IT Support System - Complete Project Documentation

> เอกสารอธิบายโครงสร้างโปรเจคทั้งหมดแบบละเอียดทุกไฟล์ ทุกการเชื่อมต่อ ทุกความสัมพันธ์

---

## สารบัญ

1. [ภาพรวมระบบ](#1-ภาพรวมระบบ)
2. [เทคโนโลยีที่ใช้](#2-เทคโนโลยีที่ใช้)
3. [โครงสร้างไฟล์](#3-โครงสร้างไฟล์)
4. [ฐานข้อมูล - ทุกตาราง](#4-ฐานข้อมูล---ทุกตาราง)
5. [ความสัมพันธ์ของตาราง](#5-ความสัมพันธ์ของตาราง)
6. [ระบบ Authentication](#6-ระบบ-authentication)
7. [วงจรชีวิตของงาน (Job Lifecycle)](#7-วงจรชีวิตของงาน)
8. [ระบบพนักงาน](#8-ระบบพนักงาน)
9. [ระบบแผนงาน (Planning)](#9-ระบบแผนงาน)
10. [ระบบแจ้งเตือน](#10-ระบบแจ้งเตือน)
11. [ระบบสถานที่/แผนที่](#11-ระบบสถานที่แผนที่)
12. [ระบบตารางงาน (Calendar)](#12-ระบบตารางงาน)
13. [ระบบประวัติงาน](#13-ระบบประวัติงาน)
14. [ระบบเช็คอิน](#14-ระบบเช็คอิน)
15. [ระบบอัปโหลดไฟล์](#15-ระบบอัปโหลดไฟล์)
16. [AJAX Endpoints ทั้งหมด](#16-ajax-endpoints-ทั้งหมด)
17. [JavaScript & CSS](#17-javascript--css)
18. [Config & Helper Functions](#18-config--helper-functions)
19. [แผนภาพ Flow ทั้งหมด](#19-แผนภาพ-flow-ทั้งหมด)
20. [ทุกไฟล์ - สรุปหน้าที่](#20-ทุกไฟล์---สรุปหน้าที่)

---

## 1. ภาพรวมระบบ

ระบบ **IT Support Management** เป็นเว็บแอปจัดการงานซ่อมบำรุง IT สำหรับสาขาร้านค้า

**ผู้ใช้งาน 3 ระดับ:**

| Role | เข้าถึงอะไรได้ | หน้าแรก |
|------|---------------|---------|
| `super_admin` | ทุกอย่าง + จัดการพนักงาน | `index.php` |
| `admin` | จัดการงาน + ดูข้อมูล | `index.php` |
| `employee` | ดูงานตัวเอง + เช็คอิน + ปิดงาน | `employee_index.php` |

**ฟีเจอร์หลัก:**
- วางแผนงาน (Planned) → เริ่มงาน (Active) → ปิดงาน (History)
- เช็คอินด้วยรูปถ่ายยืนยัน
- ติดตามอุปกรณ์ที่ส่งไปกับงาน
- ดูสถานที่บนแผนที่
- ตารางกะการทำงาน
- แจ้งเตือนแบบ real-time
- ส่งออก Excel / PDF

---

## 2. เทคโนโลยีที่ใช้

| ส่วน | เทคโนโลยี |
|------|-----------|
| Backend | PHP 8.x (vanilla, ไม่ใช้ framework) |
| Database | MySQL / MariaDB 10.4 |
| Frontend | Bootstrap 5.3.2 + Font Awesome 6.5.1 |
| Server | Apache (XAMPP) |
| AJAX | Vanilla Fetch API |
| ฐานข้อมูล | MySQLi (prepared statements) |
| Timezone | Asia/Bangkok |
| Charset | UTF-8 (รองรับภาษาไทย) |

---

## 3. โครงสร้างไฟล์

```
MinorWebsite-main/
│
├── config.php              ← ตั้งค่า BASE_URL + Helper functions
├── connect.php             ← เชื่อมต่อ MySQL
├── auth_guard.php          ← ตรวจสอบ login + role
├── login.php               ← หน้า login (admin/employee)
├── logout.php              ← ทำลาย session + redirect
├── index.php               ← หน้าหลัก admin (ตาราง employee + งาน)
├── planning.php            ← วางแผนงาน (Today/Employee view)
├── employee_index.php      ← หน้าหลัก employee
├── datawebsite.sql         ← SQL schema ทั้งหมด
│
├── assets/
│   ├── css/style.css       ← CSS หลัก (ใช้ร่วมทุกหน้า)
│   └── js/main.js          ← JS หลัก (แจ้งเตือน + device rows)
│
├── layout/
│   └── navbar.php          ← Navbar ใช้ร่วมทุกหน้า (มี badge เช็คอิน + แจ้งเตือน)
│
├── work/                   ← จัดการงาน (CRUD + AJAX)
│   ├── add_work_save.php       ← สร้างงาน (form POST)
│   ├── add_work_ajax.php       ← สร้างงาน (AJAX)
│   ├── start_work.php          ← เริ่มงาน + upload check-in photo
│   ├── start_work_ajax.php     ← เริ่มงาน (AJAX version)
│   ├── end_work.php            ← ฟอร์มปิดงาน
│   ├── end_work_save.php       ← บันทึกปิดงาน → ย้ายไป history
│   ├── end_work_ajax.php       ← ปิดงาน (AJAX)
│   ├── delete_work_ajax.php    ← ลบงาน planned
│   ├── get_works_ajax.php      ← ดึงงานตาม filter (today/employee)
│   ├── get_emp_table_ajax.php  ← ดึงตารางพนักงาน real-time
│   ├── update_planned_emp.php  ← สลับพนักงาน (form)
│   ├── update_planned_emp_ajax.php ← สลับพนักงาน (AJAX)
│   └── checkins.php            ← แกลเลอรีรูปเช็คอิน
│
├── employee/               ← จัดการพนักงาน
│   ├── employee_index.php      ← รายชื่อพนักงาน (admin view)
│   ├── add_employee.php        ← เพิ่มพนักงาน + สร้าง account
│   ├── edit_employee.php       ← แก้ไขข้อมูลพนักงาน
│   ├── admin_profile.php       ← ดูโปรไฟล์ (admin)
│   ├── employee_edit_profile.php ← แก้โปรไฟล์ตัวเอง
│   ├── save_profile.php        ← บันทึกโปรไฟล์
│   ├── start_work.php          ← หน้างานของ employee (เช็คอิน)
│   ├── end_work.php            ← ปิดงานฝั่ง employee
│   ├── work_history.php        ← ประวัติงานของ employee
│   └── work_history_detail.php ← รายละเอียดงานเสร็จ
│
├── history/                ← ประวัติงานที่เสร็จ
│   ├── history.php             ← รายการทั้งหมด (search + filter)
│   ├── history_detail.php      ← รายละเอียดงาน + รูปถ่าย
│   ├── today_closed.php        ← งานที่ปิดวันนี้
│   ├── export_history_excel.php ← ส่งออก Excel
│   └── export_history_pdf.php  ← ส่งออก PDF
│
├── map/                    ← สถานที่ + อุปกรณ์
│   ├── map_overview.php        ← ภาพรวมสถานที่ (card grid)
│   ├── manage_store.php        ← จัดการสถานที่ + อุปกรณ์
│   ├── save_store_ajax.php     ← บันทึกสถานที่
│   ├── delete_store_ajax.php   ← ลบสถานที่
│   ├── save_equipment_ajax.php ← บันทึกอุปกรณ์
│   ├── get_equipment_ajax.php  ← ดึงอุปกรณ์
│   └── delete_equipment_ajax.php ← ลบอุปกรณ์
│
├── calendar/               ← ตารางกะการทำงาน
│   ├── schedule_table.php      ← ปฏิทินรายเดือน
│   ├── manage_schedule.php     ← จัดการกะ
│   ├── save_schedule_ajax.php  ← บันทึกกะ (AJAX)
│   └── auto_update.php         ← Sync สถานะจากกะวันนี้
│
├── dashboard/              ← Dashboard
│   ├── dashboard.php           ← หน้า Dashboard (stat boxes + ตาราง)
│   └── api_summary.php         ← API สรุปสถิติ (JSON)
│
├── notifications/          ← ระบบแจ้งเตือน
│   ├── get_notifications.php   ← ดึง 50 รายการล่าสุด
│   ├── mark_read.php           ← อ่านแล้ว (1 รายการ)
│   ├── mark_all_read.php       ← อ่านทั้งหมด
│   └── delete_notification.php ← ลบ (soft delete)
│
├── uploads/                ← เก็บไฟล์ที่อัปโหลด
│   ├── checkin/                ← รูปเช็คอิน
│   └── work_reports/           ← รูปปิดงาน (stamp + work)
│
└── vendor/                 ← Composer packages (PDF export)
```

---

## 4. ฐานข้อมูล - ทุกตาราง

### 4.1 `account` — ข้อมูลเข้าสู่ระบบ

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK AUTO | - |
| `emp_id` | varchar(20) FK | เชื่อมกับ employee_info |
| `email` | varchar(100) UNIQUE | อีเมล |
| `username` | varchar(50) UNIQUE | ชื่อผู้ใช้ |
| `password` | varchar(255) | รหัสผ่าน (plaintext) |
| `role` | enum | `super_admin` / `admin` / `employee` |
| `status` | enum | `pending` / `active` / `disabled` |

**ใช้โดย:** `login.php` ตรวจสอบ username + password → set session

---

### 4.2 `employee_info` — ข้อมูลพนักงาน (ตารางหลัก)

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `emp_id` | varchar(20) PK | รหัสพนักงาน เช่น "EMP001" |
| `full_name` | varchar(100) | ชื่อ-นามสกุล |
| `line_id` | varchar(50) | Line ID |
| `phone_number` | varchar(15) | เบอร์โทร |
| `profile_img` | varchar(255) | ไฟล์รูปโปรไฟล์ |
| `work_status` | enum | `ว่าง` / `ไม่ว่าง` |
| `activity_status` | enum | `ทำงาน` / `OT` / `หยุด` / `ลา` |
| `created_at` | date | วันที่สร้าง |

**ถูกอ้างอิงจาก:** `account`, `work`, `employee_schedule`, `notifications`

**work_status เปลี่ยนเมื่อ:**
- `ว่าง → ไม่ว่าง` : เมื่อเริ่มงาน (start_work.php)
- `ไม่ว่าง → ว่าง` : เมื่อปิดงาน (end_work_save.php) ถ้าไม่มีงาน active อื่น

**activity_status เปลี่ยนเมื่อ:**
- auto_update.php sync จาก employee_schedule ทุกครั้งที่โหลด index.php

---

### 4.3 `work` — งานปัจจุบัน (planned + active)

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK AUTO | - |
| `emp_id` | varchar(20) FK | พนักงานที่รับผิดชอบ |
| `map_id` | int FK | สถานที่ (เชื่อม map.id) |
| `place_name` | varchar(255) | ชื่อสถานที่ (cache จาก map) |
| `job_detail` | text | รายละเอียดงาน |
| `start_time` | datetime | เวลาเริ่ม/กำหนด |
| `status` | enum | `planned` / `active` |
| `priority` | varchar(50) | `normal` / `low` / `high` / `critical` |
| `category` | varchar(100) | `Hardware` / `Software` / `Network` / `ติดตั้ง` / `บำรุงรักษา` |
| `note` | text | หมายเหตุจาก admin |
| `checkin_photo` | varchar(255) | ชื่อไฟล์รูปเช็คอิน |

**สำคัญ:** เมื่องานเสร็จ → ข้อมูลถูก **ย้าย** ไปตาราง `history` แล้ว **ลบ** ออกจากตาราง `work`

---

### 4.4 `work_devices` — อุปกรณ์ที่ส่งไปกับงาน

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK | - |
| `work_id` | int FK | เชื่อม work.id |
| `action` | enum | `spare` (สำรอง) / `replace` (เปลี่ยน) / `return` (คืน) |
| `device_type` | varchar(255) | ชนิด เช่น "Router", "Switch" |
| `qty` | int | จำนวน |
| `device_name` | varchar(255) | ยี่ห้อ/รุ่น |
| `note` | text | หมายเหตุ |

**ลบพร้อม work:** เมื่อปิดงาน จะ copy ไป `history_devices` แล้วลบ

---

### 4.5 `history` — งานที่เสร็จแล้ว

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK AUTO | - |
| `emp_id` | varchar(20) | snapshot จาก work |
| `full_name` | varchar(100) | snapshot ชื่อพนักงาน |
| `place_name` | varchar(255) | snapshot สถานที่ |
| `job_detail` | text | รายละเอียดงาน |
| `priority` | varchar(50) | ระดับความสำคัญ |
| `category` | varchar(100) | ประเภทงาน |
| `solution` | text | **วิธีแก้ปัญหา** (กรอกตอนปิดงาน) |
| `start_time` | datetime | เวลาเริ่มงาน |
| `end_time` | datetime | เวลาปิดงาน |
| `map_id` | int | สถานที่ |
| `checkin_photo` | varchar(255) | รูปเช็คอิน (copy มา) |

---

### 4.6 `history_devices` — อุปกรณ์ของงานที่เสร็จ

โครงสร้างเหมือน `work_devices` แต่ FK ชี้ไป `history.id` แทน

---

### 4.7 `work_photos` — รูปถ่ายประกอบงาน

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK | - |
| `history_id` | int FK | เชื่อม history.id |
| `photo_type` | enum | `stamp` (ใบเสร็จ) / `work` (รูปงาน) |
| `file_name` | varchar(255) | ชื่อไฟล์ใน /uploads/work_reports/ |
| `uploaded_at` | datetime | - |

---

### 4.8 `map` — สถานที่/สาขา

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK AUTO | - |
| `place_name` | varchar(255) | ชื่อสถานที่ |
| `lat` | decimal(10,7) | ละติจูด |
| `lng` | decimal(10,7) | ลองจิจูด |
| `google_map_link` | text | ลิงก์ Google Maps |
| `contact_name` | varchar(255) | ชื่อผู้ติดต่อสาขา |
| `contact_phone` | varchar(50) | เบอร์ติดต่อ |

---

### 4.9 `store_equipment` — อุปกรณ์ประจำสาขา

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK | - |
| `map_id` | int FK | สถานที่ |
| `group_name` | varchar | กลุ่มอุปกรณ์ เช่น "POS#1" |
| `equipment_type` | varchar | ชนิด เช่น "Monitor" |
| `brand_model` | varchar | ยี่ห้อ/รุ่น |
| `serial_number` | varchar | S/N |
| `qty` | int | จำนวน |
| `status` | enum | `active` / `inactive` / `maintenance` |
| `sort_order` | int | ลำดับแสดง |

---

### 4.10 `notifications` — แจ้งเตือน

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK | - |
| `emp_id` | varchar(20) FK | เจ้าของ notification |
| `work_id` | int nullable | งานที่เกี่ยวข้อง |
| `type` | enum | `assigned` / `started` / `completed` / `ot` / `near_deadline` |
| `title` | varchar(255) | หัวข้อ |
| `message` | text | รายละเอียด |
| `is_read` | tinyint | 0=ยังไม่อ่าน, 1=อ่านแล้ว |
| `deleted_at` | datetime nullable | soft delete |
| `created_at` | datetime | - |

---

### 4.11 `employee_schedule` — ตารางกะ

| Column | Type | คำอธิบาย |
|--------|------|----------|
| `id` | int PK | - |
| `emp_id` | varchar(50) FK | พนักงาน |
| `work_date` | date | วันที่ |
| `status_to_update` | enum | `ทำงาน` / `หยุด` / `ลา` / `OT` |
| `shift_code` | varchar(10) FK | รหัสกะ เชื่อม shift_settings |
| `job_location_link` | text | ลิงก์สถานที่ |
| `job_name` | varchar(255) | ชื่องาน |

**UNIQUE KEY:** (`emp_id`, `work_date`) — พนักงาน 1 คน มีได้ 1 กะ/วัน

---

### 4.12 `shift_settings` — ตั้งค่ากะ

| shift_code | เวลา | สี | ความหมาย |
|-----------|------|-----|----------|
| M1 | 07:00-16:00 | #28a745 | กะเช้า 1 |
| M2 | 08:00-17:00 | #007bff | กะเช้า 2 |
| M3 | 09:00-18:00 | #17a2b8 | กะเช้า 3 |
| M4 | 10:00-19:00 | #6f42c1 | กะสาย |
| M5 | 11:00-20:00 | #e83e8c | กะบ่าย |
| OT1 | 07:00-17:00 | #fd7e14 | ล่วงเวลา |
| H | - | #6c757d | หยุด |
| V | - | #dc3545 | ลาพักร้อน |
| P | - | #ffc107 | ลากิจ |

---

## 5. ความสัมพันธ์ของตาราง

```
account ──────────┐
  emp_id (FK) ────┤
                  ▼
           employee_info (PK: emp_id)
                  │
    ┌─────────────┼──────────────┬───────────────┐
    │             │              │               │
    ▼             ▼              ▼               ▼
  work     employee_schedule  notifications   history
  emp_id(FK)  emp_id(FK)      emp_id(FK)     emp_id
  map_id(FK)  shift_code(FK)  work_id        map_id
    │             │
    │             ▼
    │        shift_settings (PK: shift_code)
    │
    ├─────────────────┐
    ▼                 ▼
work_devices        map (PK: id)
  work_id(FK)         │
                      ▼
                 store_equipment
                   map_id(FK)

history ──────┐
    │         ▼
    │    history_devices
    │      history_id(FK)
    │
    ▼
work_photos
  history_id(FK)
```

**สรุปง่าย:**
- `employee_info` เป็นศูนย์กลาง — ทุกตารางอ้างถึง `emp_id`
- `work` เชื่อม `employee_info` + `map`
- `work` → ปิดงาน → copy เป็น `history` + `history_devices`
- `map` → มี `store_equipment` อุปกรณ์ประจำสาขา
- `notifications` เชื่อม emp_id + work_id

---

## 6. ระบบ Authentication

### login.php — หน้าเข้าสู่ระบบ

```
ผู้ใช้กรอก username + password
        │
        ▼
  SELECT * FROM account WHERE username = ?
        │
        ▼
  ตรวจ password ตรงไหม? (plaintext compare)
        │
   ┌────┴────┐
  ไม่ตรง   ตรง
   │         │
   ▼         ▼
  แสดง    ตรวจ status = 'active'?
  error       │
         ┌────┴────┐
        ไม่       ใช่
         │         │
         ▼         ▼
       แสดง    SET SESSION:
       error   - $_SESSION['username']
               - $_SESSION['role']
               - $_SESSION['emp_id']
                    │
               ┌────┴────┐
            employee    admin/super_admin
               │              │
               ▼              ▼
        employee_index.php  index.php
```

### auth_guard.php — ตัวป้องกัน

```php
requireRole(['admin','super_admin'])
// ตรวจ:
// 1. มี session username ไหม? → ถ้าไม่ redirect login.php
// 2. role ตรงกับที่กำหนดไหม?
//    - employee พยายามเข้าหน้า admin → redirect employee_index.php
//    - ไม่มี role ที่ถูกต้อง → redirect login.php
```

**ทุกหน้า PHP เรียก `requireRole()` เป็นบรรทัดแรก**

---

## 7. วงจรชีวิตของงาน (Job Lifecycle)

นี่คือหัวใจของระบบทั้งหมด:

```
┌─────────────────────────────────────────────────────────┐
│                    1. สร้างงาน                           │
│                                                         │
│  planning.php → form submit                             │
│       │                                                 │
│       ▼                                                 │
│  work/add_work_save.php                                 │
│       │                                                 │
│       ├── INSERT INTO work (status='planned')           │
│       ├── INSERT INTO work_devices (ถ้ามีอุปกรณ์)       │
│       ├── INSERT INTO notifications (type='assigned')   │
│       └── UPDATE employee_info SET work_status          │
│            (ถ้าเลือก status='active' ตั้งแต่แรก)        │
└─────────────────────────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────┐
│                    2. เริ่มงาน                           │
│                                                         │
│  กดปุ่ม Start (admin) หรือ เช็คอิน (employee)            │
│       │                                                 │
│       ▼                                                 │
│  work/start_work.php                                    │
│       │                                                 │
│       ├── UPDATE work SET status='active',              │
│       │        start_time=NOW(),                        │
│       │        checkin_photo=? (ถ้ามี)                   │
│       ├── UPDATE employee_info SET                      │
│       │        work_status='ไม่ว่าง',                    │
│       │        activity_status='ทำงาน'                   │
│       └── INSERT INTO notifications (type='started')    │
└─────────────────────────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────┐
│              3. งานกำลังดำเนินการ (Active)                │
│                                                         │
│  แสดงใน: index.php, planning.php, map_overview.php      │
│  มี: duration counter (เวลาที่ผ่านไป)                    │
│  มี: รูปเช็คอิน (ถ้ามี) → แสดงใน checkins.php           │
└─────────────────────────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────┐
│                   4. ปิดงาน                              │
│                                                         │
│  กดปุ่ม End → กรอก solution + อัปรูป                     │
│       │                                                 │
│       ▼                                                 │
│  work/end_work_save.php                                 │
│       │                                                 │
│       ├── INSERT INTO history (copy จาก work)           │
│       ├── INSERT INTO history_devices                   │
│       │        (copy จาก work_devices)                  │
│       ├── INSERT INTO work_photos                       │
│       │        (stamp_photos + work_photos)             │
│       ├── DELETE FROM work_devices WHERE work_id=?      │
│       ├── DELETE FROM work WHERE id=?                   │
│       ├── UPDATE employee_info SET work_status='ว่าง'   │
│       │        (ถ้าไม่มี active job อื่น)                │
│       └── INSERT INTO notifications                     │
│                (type='completed')                       │
└─────────────────────────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────────┐
│                 5. ประวัติงาน (History)                   │
│                                                         │
│  แสดงใน: history/history.php                            │
│  ดูรายละเอียด: history/history_detail.php               │
│  ส่งออก: export_history_excel.php / pdf                 │
└─────────────────────────────────────────────────────────┘
```

**สิ่งสำคัญ:** งานจะถูก **ลบ** ออกจากตาราง `work` เมื่อปิดงาน และ **ย้าย** ไปตาราง `history` พร้อมอุปกรณ์

---

## 8. ระบบพนักงาน

### สถานะ 2 ระดับ

```
work_status (ว่าง/ไม่ว่าง)
├── เปลี่ยนอัตโนมัติเมื่อ เริ่มงาน/ปิดงาน
└── ใช้แสดงใน index.php ว่าพนักงานว่างไหม

activity_status (ทำงาน/OT/หยุด/ลา)
├── เปลี่ยนจาก calendar/auto_update.php
├── Sync จาก employee_schedule ทุกครั้งที่โหลด index.php
└── ใช้แสดงกิจกรรมปัจจุบัน
```

### การ Sync สถานะจากตารางกะ (auto_update.php)

```
index.php โหลด
    │
    ▼
include auto_update.php
    │
    ▼
SELECT * FROM employee_schedule WHERE work_date = วันนี้
    │
    ▼
แต่ละ record:
  UPDATE employee_info
  SET activity_status = status_to_update
  WHERE emp_id = ?
```

---

## 9. ระบบแผนงาน (Planning)

### planning.php — 2 มุมมอง

**Today Planning (`?view=today`):**
- กรองตามวันที่
- ตารางแสดงงานทั้งหมดของวัน
- สามารถ: สร้าง, เริ่ม, ปิด, ลบ, สลับพนักงาน

**Employee Planning (`?view=employee`):**
- จัดกลุ่มตามพนักงาน
- แต่ละคนมี card แยก
- แสดงงาน planned + active ของคนนั้น

**ข้อมูลโหลดผ่าน AJAX:**

```
planning.php (Frontend)
    │
    │ fetch()
    ▼
work/get_works_ajax.php
    │
    ├── view=today → SELECT ... WHERE DATE(start_time)=?
    │   return: { works: [...], summary: {...} }
    │
    └── view=employee → SELECT ... GROUP BY emp_id
        return: { employees: [{ info:{}, works:[...] }] }
```

### Employee Overview Grid (เพิ่มใหม่)

อยู่ใต้ส่วน header ใน Today view แสดง card พนักงานทุกคนพร้อมจำนวนงาน
กดแล้วสลับไป Employee view + กรอง search ด้วยชื่อพนักงาน

```
PHP: SELECT ei.emp_id, ei.full_name,
       SUM(w.status = 'active') AS active_count,
       SUM(w.status = 'planned') AS planned_count
     FROM employee_info ei
     LEFT JOIN work w ON ei.emp_id = w.emp_id
     GROUP BY ei.emp_id

กดที่ card → goToEmployee(name)
    → switchView('employee')
    → filterSearch.value = name
    → refreshTable()
```

---

## 10. ระบบแจ้งเตือน

### สร้าง Notification เมื่อไหร่

| เหตุการณ์ | type | สร้างที่ไฟล์ |
|----------|------|-------------|
| มอบหมายงาน | `assigned` | work/add_work_save.php |
| เริ่มงาน/เช็คอิน | `started` | work/start_work.php |
| ปิดงาน | `completed` | work/end_work_save.php |
| OT | `ot` | (manual) |

### การแสดงผล (assets/js/main.js)

```
DOMContentLoaded
    │
    ▼
loadNotifications()
    │ fetch notifications/get_notifications.php
    ▼
แสดงใน dropdown bell (navbar)
    │
    ▼
Poll ทุก 30 วินาที (setInterval)
```

**Admin:** เห็นทุก notification
**Employee:** เห็นเฉพาะของตัวเอง (WHERE emp_id = ?)

### Click Handler

```
กด notification
    │
    ▼
notifClick(id, type, workId)
    │
    ├── markRead(id)
    │
    └── redirect ตาม type:
        ├── completed → history_detail.php?id={id}
        ├── assigned/started → index.php
        └── other → reload
```

---

## 11. ระบบสถานที่/แผนที่

### map_overview.php — ภาพรวม

```php
// ดึงข้อมูล
$allStores    ← SELECT * FROM map (สถานที่ทั้งหมด)
$activeJobs   ← SELECT work + employee WHERE status='active'
$plannedJobs  ← SELECT work + employee WHERE status='planned'

// จัดกลุ่ม
$activeByStore[map_id]  = งาน active ของแต่ละสถานที่
$plannedByStore[map_id] = งาน planned ของแต่ละสถานที่
```

**แสดงเป็น Card Grid** พร้อม:
- Filter chips (ทั้งหมด / Active / Planned / ว่าง)
- Search bar ค้นหาสถานที่
- Worker tags แสดงพนักงานที่ทำงานอยู่

### manage_store.php — จัดการ

```
สถานที่                          อุปกรณ์ประจำสาขา
─────────                       ──────────────────
save_store_ajax.php             save_equipment_ajax.php
  INSERT/UPDATE map               INSERT/UPDATE store_equipment

delete_store_ajax.php           delete_equipment_ajax.php
  DELETE FROM map                  DELETE FROM store_equipment

                                get_equipment_ajax.php
                                  SELECT * WHERE map_id = ?
```

---

## 12. ระบบตารางงาน (Calendar)

### schedule_table.php — ปฏิทินรายเดือน

```
┌──────────┬────┬────┬────┬────┬────┬─── ... ───┬────┐
│ พนักงาน  │ 1  │ 2  │ 3  │ 4  │ 5  │           │ 31 │
├──────────┼────┼────┼────┼────┼────┼─── ... ───┼────┤
│ สมชาย    │ M1 │ M1 │ H  │ M2 │ OT │           │ V  │
│ สมหญิง   │ M2 │ M3 │ M1 │ H  │ M1 │           │ M1 │
└──────────┴────┴────┴────┴────┴────┴─── ... ───┴────┘
       ↑                 ↑
    สีตาม              กดเพื่อแก้ไข
  shift_settings      manage_schedule.php
```

**Flow การบันทึกกะ:**

```
กดที่ช่อง → manage_schedule.php
    │
    ▼
เลือก shift_code + ข้อมูลเพิ่มเติม
    │
    ▼
save_schedule_ajax.php
    │
    ├── INSERT INTO employee_schedule
    │     ON DUPLICATE KEY UPDATE
    │
    └── ถ้าเป็นวันนี้:
          UPDATE employee_info
          SET activity_status = status_to_update
```

---

## 13. ระบบประวัติงาน

### ข้อมูลที่เก็บเมื่อปิดงาน

```
work ──copy──▶ history
  │               │
  ├── emp_id      ├── emp_id
  ├── place_name  ├── place_name + full_name (snapshot)
  ├── job_detail  ├── job_detail
  ├── priority    ├── priority + category
  ├── start_time  ├── start_time + end_time
  └── checkin_photo └── solution (วิธีแก้ปัญหา)

work_devices ──copy──▶ history_devices

รูปถ่ายใหม่ ──▶ work_photos (stamp + work)
```

### history_detail.php — แสดงรายละเอียด

```
SELECT history + JOIN map
    │
    ├── ข้อมูลงาน (สถานที่, พนักงาน, เวลา)
    ├── duration คำนวณ (end_time - start_time)
    ├── solution (วิธีแก้)
    ├── history_devices (อุปกรณ์)
    ├── work_photos WHERE photo_type='stamp' (ใบเสร็จ)
    ├── work_photos WHERE photo_type='work' (รูปงาน)
    └── ข้อมูลติดต่อสาขา (จาก map)
```

---

## 14. ระบบเช็คอิน

### Flow เช็คอิน (ฝั่ง Employee)

```
employee/start_work.php (หน้างานของพนักงาน)
    │
    ▼
กดปุ่ม "เช็คอิน - เริ่มงาน"
    │
    ▼
เปิด Modal: ถ่ายรูป/เลือกรูป
    │ (capture="environment" = กล้องหลัง)
    ▼
กด "ยืนยันเช็คอิน"
    │
    ▼
fetch('../work/start_work.php', FormData)
    │
    ├── validate MIME type (jpg/png/webp/heic)
    ├── validate size (max 10MB)
    ├── save to /uploads/checkin/
    ├── UPDATE work SET checkin_photo = filename
    ├── UPDATE work SET status = 'active'
    └── CREATE notification type='started'
```

### work/checkins.php — แกลเลอรีเช็คอิน (Admin)

```
SELECT work WHERE status='active'
  AND checkin_photo IS NOT NULL
    │
    ▼
แสดงเป็น Card Grid:
  ┌─────────────────┐
  │   [รูปเช็คอิน]   │  ← กดดูรูปใหญ่ใน Modal
  │                 │
  │  👤 ชื่อพนักงาน  │
  │  📍 สถานที่     │
  │  🔧 รายละเอียด  │
  │  ⏱ 2:30        │  ← duration
  │─────────────────│
  │  [โทร] [แผนที่]  │  ← action buttons
  └─────────────────┘
```

**Navbar Badge:** ไอคอนกล้อง + ตัวเลขสีเขียว = จำนวนงานที่เช็คอินอยู่

---

## 15. ระบบอัปโหลดไฟล์

### โฟลเดอร์

| โฟลเดอร์ | เก็บอะไร | อัปจากไหน |
|---------|---------|----------|
| `/uploads/` | รูปโปรไฟล์พนักงาน | employee/save_profile.php |
| `/uploads/checkin/` | รูปเช็คอิน | work/start_work.php |
| `/uploads/work_reports/` | รูปใบเสร็จ + รูปงาน | work/end_work_save.php |

### รูปแบบชื่อไฟล์

```
เช็คอิน:     checkin_{work_id}_{YmdHis}.{ext}
ใบเสร็จ:     stamp_{history_id}_{YmdHis}_{index}.{ext}
รูปงาน:      work_{history_id}_{YmdHis}_{index}.{ext}
โปรไฟล์:     {emp_id}.{ext}
```

### Validation

```
เช็คอิน (เข้มงวด):
  ├── ตรวจ MIME type ด้วย finfo
  ├── อนุญาต: jpeg, png, webp, heic, heif
  └── Max size: 10MB

รูปปิดงาน (ปกติ):
  ├── ตรวจ extension เท่านั้น
  ├── อนุญาต: jpg, jpeg, png
  └── ไม่จำกัด size (ควรเพิ่ม)
```

---

## 16. AJAX Endpoints ทั้งหมด

### งาน (Work)

| Endpoint | Method | Input | Output | ใช้ที่ |
|----------|--------|-------|--------|-------|
| `work/get_works_ajax.php` | GET | view, date, search | `{works[], summary}` | planning.php |
| `work/add_work_ajax.php` | POST | form data | `{ok, msg}` | planning.php |
| `work/delete_work_ajax.php` | POST | work_id | `{ok, msg}` | planning.php |
| `work/start_work.php` | POST | work_id, photo | `{ok, msg}` | planning.php, employee |
| `work/end_work_ajax.php` | POST | work_id | `{ok, msg}` | planning.php |
| `work/update_planned_emp_ajax.php` | POST | work_id, new_emp_id | `{ok, msg}` | planning.php |
| `work/get_emp_table_ajax.php` | GET | - | `{employees[]}` | index.php |

### แจ้งเตือน (Notifications)

| Endpoint | Method | Input | Output |
|----------|--------|-------|--------|
| `notifications/get_notifications.php` | GET | - | `{ok, notifications[], unread}` |
| `notifications/mark_read.php` | POST | id | `{ok}` |
| `notifications/mark_all_read.php` | POST | - | `{ok}` |
| `notifications/delete_notification.php` | POST | id | `{ok}` |

### สถานที่ (Map)

| Endpoint | Method | Input | Output |
|----------|--------|-------|--------|
| `map/save_store_ajax.php` | POST | form data | `{ok, msg}` |
| `map/delete_store_ajax.php` | POST | id | `{ok, msg}` |
| `map/save_equipment_ajax.php` | POST | form data | `{ok, msg}` |
| `map/get_equipment_ajax.php` | GET | map_id | `{ok, data[]}` |
| `map/delete_equipment_ajax.php` | POST | id | `{ok, msg}` |

### ตารางกะ (Calendar)

| Endpoint | Method | Input | Output |
|----------|--------|-------|--------|
| `calendar/save_schedule_ajax.php` | POST | emp_id, date, shift_code | `{ok, shift_code, color}` |

### Dashboard

| Endpoint | Method | Output |
|----------|--------|--------|
| `dashboard/api_summary.php` | GET | `{active, planned, completed, employees}` |

---

## 17. JavaScript & CSS

### assets/js/main.js — ฟังก์ชันหลัก

```javascript
// 1. ระบบแจ้งเตือน
loadNotifications()     // ดึง + แสดง notification
markRead(id)            // อ่าน 1 รายการ
markAllRead()           // อ่านทั้งหมด
notifClick(id,type,wid) // กด → redirect ตาม type
getNotifIcon(type)      // ไอคอนตาม type
timeAgo(dateStr)        // "5 นาทีที่แล้ว"

// Auto-poll ทุก 30 วินาที
setInterval(loadNotifications, 30000)

// 2. Device Row (สำหรับฟอร์มเพิ่มงาน)
addDeviceRow()          // เพิ่มแถวอุปกรณ์
removeDeviceRow(idx)    // ลบแถวอุปกรณ์
```

### assets/css/style.css — สไตล์หลัก

```css
/* ใช้ร่วมทุกหน้า */
body        → font: Segoe UI, background: #f5f6fa
.card       → box-shadow, no border, radius 8px
th          → white-space: nowrap
.badge      → font-size: 0.85em
#map        → border-radius: 0 0 8px 8px
.notif-bell → position relative + badge counter
.device-row → bg #f8f9fa, radius 4px
@print      → hide navbar + .no-print
```

### Bootstrap + Font Awesome (CDN)

```html
Bootstrap 5.3.2: layout, grid, components
Font Awesome 6.5.1: icons ทุกที่ในระบบ
```

---

## 18. Config & Helper Functions

### config.php

```php
// คำนวณ BASE_URL อัตโนมัติ
// ถ้า path = /MinorWebsite-main/index.php
// → BASE_URL = "/MinorWebsite-main"

// Helper Functions:
priorityBadge('critical')
// → <span class="badge bg-danger">ด่วนมาก</span>

categoryBadge('Hardware')
// → <span class="badge bg-dark">Hardware</span>

contactDisplay('สมชาย', '0891234567')
// → <i class="fas fa-user-tie"></i> สมชาย ...

equipmentStatusBadge('active')
// → <span class="badge bg-success">ใช้งาน</span>
```

### connect.php

```php
$host = "localhost";
$user = "root";
$pass = "";           // ไม่มี password
$db   = "datawebsite";

$conn = new mysqli(...)  // ใช้ MySQLi
$conn->set_charset("utf8");
date_default_timezone_set('Asia/Bangkok');
```

---

## 19. แผนภาพ Flow ทั้งหมด

### A. Flow หลัก — Admin จัดการงาน

```
Admin login
    │
    ▼
index.php (หน้าหลัก)
    │
    ├── ดูตารางพนักงาน (real-time refresh)
    ├── ดูงาน active/planned
    │
    ▼
planning.php (วางแผน)
    │
    ├── สร้างงาน → add_work_save.php
    │     └── work INSERT + notification
    │
    ├── เริ่มงาน → start_work.php
    │     └── planned → active + notification
    │
    ├── ปิดงาน → end_work_save.php
    │     └── work → history + DELETE work
    │
    ├── ลบงาน → delete_work_ajax.php
    │     └── DELETE planned work only
    │
    └── สลับพนักงาน → update_planned_emp_ajax.php
          └── UPDATE emp_id on work
```

### B. Flow Employee — ทำงาน

```
Employee login
    │
    ▼
employee_index.php (หน้าหลัก employee)
    │
    ▼
employee/start_work.php (ดูงานที่ได้รับ)
    │
    ├── งาน Planned: กด "เช็คอิน"
    │     ├── ถ่ายรูป (กล้อง/gallery)
    │     ├── fetch work/start_work.php
    │     └── planned → active + photo saved
    │
    └── งาน Active: กด "ปิดงาน"
          ├── employee/end_work.php
          ├── กรอก solution
          ├── อัปรูป (stamp + work)
          └── work → history
```

### C. Flow ตารางกะ

```
Admin เปิด calendar/schedule_table.php
    │
    ▼
ดูปฏิทิน (เดือน x พนักงาน)
    │
    ▼
กดที่ช่อง → manage_schedule.php
    │
    ▼
เลือก shift_code
    │
    ▼
save_schedule_ajax.php
    │
    ├── INSERT/UPDATE employee_schedule
    └── ถ้าวันนี้ → UPDATE activity_status
```

### D. Flow แจ้งเตือน

```
เหตุการณ์เกิดขึ้น (สร้าง/เริ่ม/ปิดงาน)
    │
    ▼
INSERT INTO notifications
    │
    ▼
main.js poll ทุก 30 วิ
    │
    ▼
navbar bell แสดง badge + dropdown
    │
    ▼
กดอ่าน → mark_read → redirect ตาม type
```

---

## 20. ทุกไฟล์ — สรุปหน้าที่

### Root Files

| ไฟล์ | หน้าที่ | เชื่อมกับ |
|------|--------|----------|
| `config.php` | BASE_URL + helper functions | ทุกไฟล์ require |
| `connect.php` | เชื่อม MySQL | ทุกไฟล์ require |
| `auth_guard.php` | ตรวจ login + role | ทุกหน้า PHP |
| `login.php` | ฟอร์ม login | account table |
| `logout.php` | ทำลาย session | redirect login.php |
| `index.php` | หน้าหลัก admin | work, employee_info, auto_update |
| `planning.php` | วางแผนงาน | work/get_works_ajax.php |
| `employee_index.php` | หน้าหลัก employee | employee_info, work |

### work/ — จัดการงาน

| ไฟล์ | หน้าที่ | ตารางที่แตะ |
|------|--------|-----------|
| `add_work_save.php` | สร้างงาน (POST) | work, work_devices, notifications, employee_info |
| `add_work_ajax.php` | สร้างงาน (AJAX) | work, work_devices, notifications |
| `start_work.php` | เริ่มงาน + เช็คอิน | work, employee_info, notifications |
| `start_work_ajax.php` | เริ่มงาน (AJAX) | work, employee_info |
| `end_work.php` | ฟอร์มปิดงาน (UI) | work (read only) |
| `end_work_save.php` | บันทึกปิดงาน | history, history_devices, work_photos, work, work_devices, employee_info, notifications |
| `end_work_ajax.php` | ปิดงาน (AJAX) | history, work, employee_info, notifications |
| `delete_work_ajax.php` | ลบงาน planned | work_devices, work |
| `get_works_ajax.php` | ดึงงานตาม filter | work, employee_info, map, work_devices |
| `get_emp_table_ajax.php` | ตาราง employee | employee_info, work, work_devices |
| `update_planned_emp.php` | สลับพนักงาน (POST) | work, employee_info |
| `update_planned_emp_ajax.php` | สลับพนักงาน (AJAX) | work, employee_info |
| `checkins.php` | แกลเลอรีเช็คอิน | work, employee_info, map |

### employee/ — จัดการพนักงาน

| ไฟล์ | หน้าที่ | ตารางที่แตะ |
|------|--------|-----------|
| `employee_index.php` | รายชื่อ (admin) | employee_info, account |
| `add_employee.php` | เพิ่มพนักงาน | employee_info, account |
| `edit_employee.php` | แก้ไขข้อมูล | employee_info, account |
| `admin_profile.php` | ดูโปรไฟล์ | employee_info |
| `employee_edit_profile.php` | แก้โปรไฟล์ตัวเอง | employee_info |
| `save_profile.php` | บันทึกโปรไฟล์ | employee_info |
| `start_work.php` | หน้างาน employee | work, work_devices, map, store_equipment |
| `end_work.php` | ปิดงาน employee | work → history |
| `work_history.php` | ประวัติงาน employee | history |
| `work_history_detail.php` | รายละเอียดงาน | history, history_devices, work_photos |

### history/ — ประวัติ

| ไฟล์ | หน้าที่ | ตารางที่แตะ |
|------|--------|-----------|
| `history.php` | รายการทั้งหมด | history |
| `history_detail.php` | รายละเอียด + รูป | history, history_devices, work_photos, map |
| `today_closed.php` | งานเสร็จวันนี้ | history |
| `export_history_excel.php` | ส่งออก Excel | history |
| `export_history_pdf.php` | ส่งออก PDF | history |

### map/ — สถานที่

| ไฟล์ | หน้าที่ | ตารางที่แตะ |
|------|--------|-----------|
| `map_overview.php` | ภาพรวม (card grid) | map, work, employee_info |
| `manage_store.php` | จัดการสถานที่ | map, store_equipment |
| `save_store_ajax.php` | CRUD สถานที่ | map |
| `delete_store_ajax.php` | ลบสถานที่ | map |
| `save_equipment_ajax.php` | CRUD อุปกรณ์ | store_equipment |
| `get_equipment_ajax.php` | ดึงอุปกรณ์ | store_equipment |
| `delete_equipment_ajax.php` | ลบอุปกรณ์ | store_equipment |

### calendar/ — ตารางกะ

| ไฟล์ | หน้าที่ | ตารางที่แตะ |
|------|--------|-----------|
| `schedule_table.php` | ปฏิทินรายเดือน | employee_schedule, shift_settings, employee_info |
| `manage_schedule.php` | จัดการกะ | employee_schedule |
| `save_schedule_ajax.php` | บันทึกกะ | employee_schedule, employee_info |
| `auto_update.php` | Sync สถานะจากกะ | employee_schedule, employee_info |

### notifications/ — แจ้งเตือน

| ไฟล์ | หน้าที่ |
|------|--------|
| `get_notifications.php` | ดึง 50 รายการล่าสุด |
| `mark_read.php` | อ่านแล้ว (1 รายการ) |
| `mark_all_read.php` | อ่านทั้งหมด |
| `delete_notification.php` | ลบ (soft delete) |

### dashboard/

| ไฟล์ | หน้าที่ |
|------|--------|
| `dashboard.php` | หน้า Dashboard (stat + ตาราง active/planned) |
| `api_summary.php` | JSON สรุปสถิติ |

### layout/

| ไฟล์ | หน้าที่ |
|------|--------|
| `navbar.php` | Navbar ทุกหน้า (menu + badge เช็คอิน + bell แจ้งเตือน + user dropdown) |

---

> สร้างโดย Claude — เอกสารนี้ครอบคลุมทุกไฟล์ ทุกตาราง ทุกการเชื่อมต่อในระบบ IT Support Management
