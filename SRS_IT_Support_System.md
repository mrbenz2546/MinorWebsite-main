# Software Requirements Specification (SRS)
# ระบบจัดการงาน IT Support
**IT Support Work Management System**

---

| รายการ | รายละเอียด |
|--------|------------|
| **ชื่อโปรเจค** | IT Support Work Management System |
| **เวอร์ชัน** | 1.0 |
| **วันที่จัดทำ** | 23 กุมภาพันธ์ 2026 |
| **ผู้จัดทำ** | ทีมพัฒนา |
| **สถานะ** | Draft |

---

## สารบัญ

1. [บทนำ (Introduction)](#1-บทนำ-introduction)
2. [ภาพรวมของระบบ (System Overview)](#2-ภาพรวมของระบบ-system-overview)
3. [ผู้ใช้งานและบทบาท (Users & Roles)](#3-ผู้ใช้งานและบทบาท-users--roles)
4. [Functional Requirements](#4-functional-requirements)
5. [Non-Functional Requirements](#5-non-functional-requirements)
6. [โครงสร้างฐานข้อมูล (Database Schema)](#6-โครงสร้างฐานข้อมูล-database-schema)
7. [User Flows & Business Rules](#7-user-flows--business-rules)
8. [API Endpoints](#8-api-endpoints)
9. [โครงสร้างไฟล์ (File Structure)](#9-โครงสร้างไฟล์-file-structure)
10. [Technology Stack](#10-technology-stack)

---

## 1. บทนำ (Introduction)

### 1.1 วัตถุประสงค์ (Purpose)

ระบบจัดการงาน IT Support เป็นเว็บแอปพลิเคชันสำหรับบริหารจัดการงานซ่อมบำรุง/ติดตั้งอุปกรณ์ IT ในสาขาต่างๆ โดยครอบคลุมตั้งแต่การวางแผนงาน, มอบหมายงานให้พนักงาน, ติดตามสถานะงานแบบ Real-time, บันทึกประวัติงาน, จัดการตารางเวรพนักงาน, จัดการข้อมูลสาขาและอุปกรณ์ รวมถึงระบบแจ้งเตือน

### 1.2 ขอบเขตของระบบ (Scope)

ระบบนี้ออกแบบมาเพื่อ:
- จัดการ Work Order สำหรับงาน IT Support (ซ่อม, ติดตั้ง, บำรุงรักษา)
- ติดตามสถานะงานแบบ Real-time (Planned → Active → Completed)
- จัดการข้อมูลพนักงานช่าง IT
- จัดการตารางเวรการทำงานรายเดือน
- จัดการข้อมูลสาขา/สถานที่ พร้อมพิกัด GPS
- จัดการอุปกรณ์ IT ในแต่ละสาขา (Inventory)
- บันทึกประวัติการทำงานทั้งหมด พร้อมรูปถ่ายและวิธีแก้ไข
- ระบบแจ้งเตือนอัตโนมัติ
- Export ข้อมูลเป็น Excel และ PDF

### 1.3 กลุ่มผู้ใช้เป้าหมาย (Target Users)

| กลุ่มผู้ใช้ | คำอธิบาย |
|-------------|----------|
| ผู้ดูแลระบบ (Admin) | หัวหน้าทีม IT ที่มอบหมายงานและดูภาพรวม |
| Super Admin | ผู้ดูแลระบบระดับสูง มีสิทธิ์ทุกอย่าง |
| พนักงาน (Employee) | ช่าง IT ที่ปฏิบัติงานตามที่ได้รับมอบหมาย |

### 1.4 คำนิยามและคำย่อ (Definitions)

| คำศัพท์ | ความหมาย |
|---------|----------|
| **Work Order** | ใบสั่งงาน/คำสั่งงานที่สร้างขึ้นเพื่อมอบหมายให้พนักงาน |
| **Planned** | สถานะงานที่วางแผนไว้แล้ว แต่ยังไม่เริ่มทำ |
| **Active** | สถานะงานที่กำลังดำเนินการอยู่ |
| **Completed** | สถานะงานที่เสร็จสมบูรณ์แล้ว (ย้ายไปตาราง History) |
| **Shift Code** | รหัสกะการทำงาน เช่น H=หยุด, V=ลา, OT=ทำงานล่วงเวลา |
| **Store/Branch** | สาขาหรือสถานที่ที่ต้องไปปฏิบัติงาน |
| **Equipment** | อุปกรณ์ IT ที่ติดตั้งอยู่ที่สาขา |

---

## 2. ภาพรวมของระบบ (System Overview)

### 2.1 แผนภาพระบบ (System Architecture)

```
┌─────────────────────────────────────────────────────────────────────┐
│                        IT Support Management System                  │
├───────────────┬──────────────┬───────────────┬──────────────────────┤
│   Frontend    │   Backend    │   Database    │     External         │
│               │              │               │                      │
│ Bootstrap 5   │ PHP 8.x      │ MySQL         │ Leaflet.js (Map)     │
│ Font Awesome  │ MySQLi       │ Database:     │ OpenStreetMap        │
│ Fetch API     │ Session Auth │ datawebsite   │ Google Maps Link     │
│ Vanilla JS    │ File Upload  │               │                      │
└───────────────┴──────────────┴───────────────┴──────────────────────┘
```

### 2.2 Work Flow หลักของระบบ

```
Admin สร้าง Work Order
        │
        ▼
   ┌──────────┐     พนักงานได้รับ
   │ PLANNED  │ ──→ Notification
   └────┬─────┘     "งานใหม่ถูกมอบหมาย"
        │
   กดเริ่มงาน
        │
        ▼
   ┌──────────┐     อัพเดทสถานะพนักงาน
   │  ACTIVE  │ ──→ work_status = 'ไม่ว่าง'
   └────┬─────┘     Notification "เริ่มงานแล้ว"
        │
   กดจบงาน + กรอกวิธีแก้ไข
        │
        ▼
   ┌──────────┐     อัพเดทสถานะพนักงาน
   │ HISTORY  │ ──→ work_status = 'ว่าง'
   └──────────┘     Notification "งานเสร็จสิ้น"
                    บันทึกรูปถ่าย + อุปกรณ์
```

### 2.3 Module Map

```
┌──────────────────────────────────────────────────────────┐
│                    IT Support System                      │
├──────────┬───────────┬──────────┬───────────┬────────────┤
│ Auth     │ Work Mgmt │ Employee │ Location  │ Reporting  │
│          │           │          │           │            │
│ • Login  │ • Create  │ • CRUD   │ • Store   │ • History  │
│ • Logout │ • Assign  │ • Profile│ • Map     │ • Export   │
│ • Guard  │ • Start   │ • Status │ • Equip   │ • PDF      │
│ • Roles  │ • End     │ • Schedule│• GPS     │ • Excel    │
│          │ • Swap    │          │           │            │
│          │ • Delete  │          │           │            │
│          │ • Devices │          │           │            │
├──────────┴───────────┴──────────┴───────────┴────────────┤
│ Support: Notifications │ Dashboard │ Navigation │ Search  │
└────────────────────────┴───────────┴────────────┴─────────┘
```

---

## 3. ผู้ใช้งานและบทบาท (Users & Roles)

### 3.1 ตารางสิทธิ์การเข้าถึง (Access Control Matrix)

| ฟีเจอร์ | Super Admin | Admin | Employee |
|---------|:-----------:|:-----:|:--------:|
| **Dashboard (ภาพรวม)** | ✅ | ✅ | ❌ |
| **หน้าหลัก (ตารางพนักงาน)** | ✅ | ✅ | ❌ |
| **วางแผนงาน (Planning)** | ✅ | ✅ | ❌ |
| **สร้าง Work Order** | ✅ | ✅ | ❌ |
| **เริ่มงาน** | ✅ | ✅ | ✅ (เฉพาะงานตัวเอง) |
| **จบงาน** | ✅ | ✅ | ✅ (เฉพาะงานตัวเอง) |
| **สลับพนักงาน (Swap)** | ✅ | ✅ | ❌ |
| **ลบงาน** | ✅ | ✅ | ❌ |
| **ดูประวัติงาน** | ✅ | ✅ | ✅ (เฉพาะตัวเอง) |
| **Export Excel/PDF** | ✅ | ✅ | ❌ |
| **จัดการพนักงาน (CRUD)** | ✅ | ✅ | ❌ |
| **แก้ไขโปรไฟล์ตัวเอง** | ✅ | ✅ | ✅ |
| **จัดการตารางเวร** | ✅ | ✅ | ❌ |
| **จัดการสาขา** | ✅ | ✅ | ❌ |
| **จัดการอุปกรณ์สาขา** | ✅ | ✅ | ❌ |
| **ดูแผนที่** | ✅ | ✅ | ❌ |
| **รับแจ้งเตือน** | ✅ | ✅ | ✅ |

### 3.2 Authentication Flow

```
ผู้ใช้เข้าหน้า Login
        │
        ├── เลือก Mode: Admin / Employee
        │
        ▼
กรอก Username + Password
        │
        ▼
ตรวจสอบ account table
        │
        ├── ❌ ไม่พบ → แสดง "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง"
        ├── ❌ status = disabled → แสดง "บัญชีถูกระงับ"
        │
        ▼ ✅ สำเร็จ
สร้าง Session (username, role, emp_id)
        │
        ├── Role: employee → redirect → employee_index.php
        └── Role: admin/super_admin → redirect → index.php
```

---

## 4. Functional Requirements

### 4.1 โมดูลที่ 1: ระบบยืนยันตัวตน (Authentication Module)

#### FR-AUTH-001: เข้าสู่ระบบ (Login)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ผู้ใช้สามารถเข้าสู่ระบบด้วย Username และ Password |
| **ข้อมูลนำเข้า** | username (string, required), password (string, required), mode (admin/employee) |
| **เงื่อนไข** | ต้องมี account ที่ status = 'active' ในระบบ |
| **ผลลัพธ์** | สร้าง Session และ Redirect ไปหน้าที่เหมาะสมตาม Role |
| **ข้อผิดพลาด** | แสดงข้อความ "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง" หรือ "บัญชีถูกระงับ" |

#### FR-AUTH-002: ออกจากระบบ (Logout)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ผู้ใช้สามารถออกจากระบบได้ |
| **ผลลัพธ์** | ลบ Session ทั้งหมดและ Redirect ไปหน้า Login |

#### FR-AUTH-003: ควบคุมสิทธิ์ (Access Control)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ทุกหน้าต้องตรวจสอบ Session และ Role ก่อนเข้าถึง |
| **เงื่อนไข** | ใช้ `auth_guard.php` ตรวจสอบ requireLogin() และ requireRole() |
| **ผลลัพธ์** | ถ้าไม่มีสิทธิ์ → Redirect ไปหน้า Login หรือหน้าที่เหมาะสม |

---

### 4.2 โมดูลที่ 2: จัดการงาน (Work Management Module)

#### FR-WORK-001: สร้าง Work Order
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | Admin สามารถสร้างใบสั่งงานใหม่ |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลนำเข้า** | |
| - สถานที่ (map_id) | **จำเป็น** - เลือกจาก dropdown สาขา |
| - พนักงาน (emp_id) | **จำเป็น** - เลือกจาก dropdown พนักงาน |
| - วันเวลาเริ่ม (start_time) | **จำเป็น** - datetime-local |
| - สถานะเริ่มต้น (work_status) | planned หรือ active (default: planned) |
| - ความเร่งด่วน (priority) | normal / low / high / critical (default: normal) |
| - หมวดหมู่ (category) | Hardware / Software / Network / ติดตั้ง / บำรุงรักษา / อื่นๆ |
| - รายละเอียดงาน (job_detail) | text (optional) |
| - หมายเหตุ (note) | text (optional) |
| - อุปกรณ์ (devices[]) | array of objects (optional) |
| **กระบวนการ** | 1. ดึง place_name จาก map table |
| | 2. INSERT ลง work table |
| | 3. INSERT อุปกรณ์ลง work_devices table |
| | 4. สร้าง Notification (type: assigned) |
| | 5. ถ้า status=active → อัพเดท employee work_status='ไม่ว่าง' |
| **ผลลัพธ์** | Work Order ถูกสร้างพร้อม work_id |

#### FR-WORK-002: เริ่มงาน (Start Work)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | เปลี่ยนสถานะงานจาก Planned → Active |
| **สิทธิ์** | admin, super_admin, employee (เฉพาะงานตัวเอง) |
| **เงื่อนไข** | งานต้องมี status = 'planned' |
| **กระบวนการ** | 1. UPDATE work: status='active', start_time=NOW() |
| | 2. UPDATE employee_info: work_status='ไม่ว่าง', activity_status='ทำงาน' |
| | 3. สร้าง Notification (type: started) |
| **ผลลัพธ์** | งานเปลี่ยนเป็น Active, พนักงานเปลี่ยนเป็นไม่ว่าง |

#### FR-WORK-003: จบงาน (End Work)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ปิดงานที่กำลังดำเนินการ ย้ายข้อมูลไปประวัติ |
| **สิทธิ์** | admin, super_admin, employee (เฉพาะงานตัวเอง) |
| **ข้อมูลนำเข้า** | work_id (required), solution (required - วิธีแก้ไข) |
| **เงื่อนไข** | งานต้องมี status = 'active' |
| **กระบวนการ** | 1. ดึงข้อมูลงานจาก work table |
| | 2. INSERT ลง history table (รวม solution + end_time=NOW()) |
| | 3. คัดลอก work_devices → history_devices |
| | 4. DELETE work_devices ที่เกี่ยวข้อง |
| | 5. DELETE work record |
| | 6. UPDATE employee_info: work_status='ว่าง' |
| | 7. สร้าง Notification (type: completed) |
| **ผลลัพธ์** | งานถูกย้ายไป History, พนักงานว่างพร้อมรับงานใหม่ |

#### FR-WORK-004: สลับพนักงาน (Swap Employee)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | เปลี่ยนพนักงานที่รับผิดชอบงาน |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลนำเข้า** | work_id (required), emp_id ใหม่ (required) |
| **กระบวนการ** | 1. UPDATE work: emp_id = พนักงานใหม่ |
| | 2. ถ้างาน Active: อัพเดท work_status ของพนักงานเก่า→ว่าง, พนักงานใหม่→ไม่ว่าง |
| **เงื่อนไข** | ตรวจสอบว่าพนักงานเก่ายังมีงาน Active อื่นหรือไม่ (ถ้ามีไม่เปลี่ยนเป็นว่าง) |

#### FR-WORK-005: ลบงาน (Delete Work)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ลบ Work Order ที่ยังไม่ได้เริ่มทำ |
| **สิทธิ์** | admin, super_admin |
| **เงื่อนไข** | งานต้องไม่ใช่ status = 'active' (ลบได้เฉพาะ planned) |
| **กระบวนการ** | 1. DELETE work_devices ที่เกี่ยวข้อง → 2. DELETE work record |

#### FR-WORK-006: จัดการอุปกรณ์ในงาน (Work Devices)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แนบรายการอุปกรณ์กับ Work Order |
| **ข้อมูลอุปกรณ์** | |
| - action | spare (สำรอง) / replace (เปลี่ยน) / return (คืน) |
| - device_type | ประเภทอุปกรณ์ (CPU, Monitor, Printer, etc.) |
| - device_name | ชื่อ/รุ่นอุปกรณ์ |
| - qty | จำนวน |
| - note | หมายเหตุ |
| **แหล่งเลือกอุปกรณ์** | 1. Item Picker (12 ประเภทสำเร็จรูป) |
| | 2. จากคลังสาขา (store_equipment) |
| | 3. กรอกเอง (Custom) |

**ประเภทอุปกรณ์สำเร็จรูป (12 รายการ):**

| # | อุปกรณ์ | Icon |
|---|---------|------|
| 1 | CPU | fa-microchip |
| 2 | Monitor | fa-desktop |
| 3 | Printer | fa-print |
| 4 | Barcode Scanner | fa-barcode |
| 5 | UPS | fa-car-battery |
| 6 | Cash Drawer | fa-cash-register |
| 7 | Cash Reader | fa-money-bill-wave |
| 8 | Router | fa-wifi |
| 9 | HUB Switch | fa-network-wired |
| 10 | Access Point | fa-broadcast-tower |
| 11 | Keyboard | fa-keyboard |
| 12 | Mouse | fa-mouse |

---

### 4.3 โมดูลที่ 3: หน้าวางแผน (Planning Module)

#### FR-PLAN-001: มุมมองวางแผน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | หน้าจอหลักสำหรับวางแผนและจัดการงานทั้งหมด |
| **สิทธิ์** | admin, super_admin |
| **2 มุมมอง** | |
| - Today View | แสดงงานทั้งหมดตามวันที่เลือก (default: วันนี้) |
| - Employee View | แสดงงานจัดกลุ่มตามพนักงาน |
| **Summary Cards** | จำนวน Planned, Active, Completed วันนี้, Total |
| **ค้นหา/กรอง** | ค้นหาตาม สถานที่/พนักงาน/รายละเอียด |
| **Auto-refresh** | รีเฟรชข้อมูลทุก 30 วินาที |

#### FR-PLAN-002: ตารางงาน (Work Table)
| คอลัมน์ | คำอธิบาย |
|---------|----------|
| # | ลำดับ |
| สถานที่ | ชื่อสาขา + ลิงก์ Google Maps (ถ้ามี) |
| ผู้ติดต่อ | ชื่อ + เบอร์โทรผู้ติดต่อสาขา |
| พนักงาน | ชื่อพนักงานที่รับผิดชอบ |
| เวลา | วัน-เวลาเริ่มงาน |
| ความเร่งด่วน | Badge สี: Critical(แดง), High(ส้ม), Normal(น้ำเงิน), Low(เทา) |
| หมวดหมู่ | Badge หมวดงาน |
| รายละเอียด | เนื้อหางาน + หมายเหตุ |
| สถานะ | Planned(เหลือง) / Active(เขียว) |
| อุปกรณ์ | รายการอุปกรณ์ที่แนบมา |
| รูป Check-in | Thumbnail รูปถ่ายหน้างาน (ถ้ามี) |
| จัดการ | ปุ่ม: สลับพนักงาน, เริ่มงาน, จบงาน, ลบ |

---

### 4.4 โมดูลที่ 4: Dashboard

#### FR-DASH-001: Dashboard ภาพรวม (Admin)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | หน้าสรุปสถิติภาพรวมของระบบ |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลแสดง** | |
| **กล่องสถิติ (4 กล่อง)** | |
| - งานกำลังดำเนินการ | นับจาก work WHERE status='active' (สีน้ำเงิน) |
| - แผนงานรอเริ่ม | นับจาก work WHERE status='planned' (สีส้ม) |
| - งานเสร็จวันนี้ | นับจาก history WHERE DATE(end_time)=วันนี้ (สีเขียว) |
| - พนักงานทั้งหมด | นับจาก employee_info (สีแดง) |
| **ตารางงาน Active** | แสดงงานที่กำลังทำ: พนักงาน, สถานที่, เวลาเริ่ม, ระยะเวลา, ปุ่มจบงาน |
| **ตารางแผนงานรอ** | แสดงงาน Planned: พนักงาน, สถานที่, เวลา, ปุ่มเริ่มงาน |

#### FR-DASH-002: หน้าหลัก - ตารางพนักงานวันนี้
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงพนักงานที่ทำงานวันนี้พร้อมสถานะงาน |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลแสดง** | |
| - รหัสพนักงาน | emp_id |
| - ชื่อพนักงาน | full_name |
| - สถานะ | OT (สีส้ม) / ทำงาน (สีเขียว) |
| - งานล่าสุด | สถานที่ + สถานะ (Planned/Active/Done) + อุปกรณ์ |
| - งานที่เหลือ | จำนวน Planned + Active |
| **ปุ่มจัดการ** | เริ่มงาน, จบงาน, สลับพนักงาน (ตามสถานะ) |
| **Auto-refresh** | อัพเดทอัตโนมัติทุก 15 วินาที |

---

### 4.5 โมดูลที่ 5: จัดการพนักงาน (Employee Management)

#### FR-EMP-001: เพิ่มพนักงาน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | เพิ่มพนักงานใหม่เข้าระบบ |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลพนักงาน** | |
| - emp_id | **จำเป็น** - รหัสพนักงาน (auto-suggest: EMP001, EMP002...) |
| - full_name | **จำเป็น** - ชื่อ-นามสกุล |
| - line_id | Line ID |
| - phone_number | เบอร์โทรศัพท์ |
| - profile_img | รูปโปรไฟล์ (upload file) |
| **ข้อมูลบัญชี** | |
| - username | **จำเป็น** - ชื่อผู้ใช้ (ห้ามซ้ำ) |
| - email | **จำเป็น** - อีเมล |
| - password | **จำเป็น** - รหัสผ่าน (ขั้นต่ำ 4 ตัวอักษร) |
| - confirm_password | **จำเป็น** - ยืนยันรหัสผ่าน |
| - role | employee / admin |
| **Validation** | emp_id ห้ามซ้ำ, username ห้ามซ้ำ, password ต้องตรงกัน |
| **ค่าเริ่มต้น** | work_status='ว่าง', activity_status='ทำงาน', account status='active' |

#### FR-EMP-002: แก้ไขพนักงาน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แก้ไขข้อมูลพนักงานที่มีอยู่ |
| **สิทธิ์** | admin, super_admin |
| **แก้ไขได้** | full_name, line_id, phone_number, profile_img, username, email, password, role |

#### FR-EMP-003: ลบพนักงาน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ลบพนักงานและบัญชีออกจากระบบ |
| **สิทธิ์** | admin, super_admin |
| **กระบวนการ** | ลบจาก employee_info และ account |

#### FR-EMP-004: แก้ไขโปรไฟล์ตัวเอง
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | พนักงาน/admin แก้ไขข้อมูลของตัวเอง |
| **สิทธิ์** | ทุก Role |
| **แก้ไขได้** | full_name, line_id, phone_number, profile_img |
| **แก้ไขไม่ได้** | emp_id (readonly) |

---

### 4.6 โมดูลที่ 6: หน้าพนักงาน (Employee Interface)

#### FR-EMPI-001: หน้าหลักพนักงาน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | Dashboard สำหรับพนักงาน |
| **สิทธิ์** | employee |
| **ข้อมูลแสดง** | |
| - Hero Section | รูปโปรไฟล์, ชื่อ, รหัสพนักงาน |
| - สรุปจำนวน | งานรอ (Planned), งานกำลังทำ (Active), ประวัติงาน |
| - Quick Links | งานของฉัน, ประวัติงาน, โปรไฟล์ |

#### FR-EMPI-002: งานของฉัน (My Works)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงงานทั้งหมดที่มอบหมายให้พนักงาน |
| **ข้อมูลแต่ละงาน** | |
| - ข้อมูลหลัก | สถานที่, ความเร่งด่วน, หมวดหมู่, เวลาเริ่ม, รายละเอียด, หมายเหตุ |
| - อุปกรณ์ | รายการอุปกรณ์ที่ต้องนำไป (action + type + qty) |
| - ข้อมูลติดต่อ | ชื่อผู้ติดต่อ + เบอร์โทร (กดโทรได้) |
| - อุปกรณ์สาขา | อุปกรณ์ที่ติดตั้งอยู่ที่สาขา (จัดกลุ่มตาม POS#) |
| - Google Maps | ลิงก์ไปแผนที่ (ถ้ามี) |
| **ปุ่ม Active** | จบงาน (form → end_work.php) |
| **ปุ่ม Planned** | เริ่มงาน (form → start_work.php) |

#### FR-EMPI-003: ประวัติงานพนักงาน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดง 50 งานล่าสุดที่เสร็จสิ้น |
| **ข้อมูลแสดง** | สถานที่, ความเร่งด่วน, หมวดหมู่, ระยะเวลา, วิธีแก้ไข (ย่อ 80 ตัว) |
| **ปุ่ม** | ดูรายละเอียด → แสดงข้อมูลเต็ม + รูปถ่าย + อุปกรณ์ |

---

### 4.7 โมดูลที่ 7: ตารางเวร (Schedule Module)

#### FR-SCHED-001: ปฏิทินตารางเวร
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงปฏิทินรายเดือนของพนักงานทุกคน |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลแสดง** | ตาราง Grid: แถว=พนักงาน, คอลัมน์=วัน, เซลล์=Shift Code (มีสี) |
| **Shift Codes** | |
| - (ว่าง/ปกติ) | ทำงานปกติ → activity_status = 'ทำงาน' |
| - H | หยุด (Holiday) → activity_status = 'หยุด' |
| - V | ลาพักร้อน (Vacation) → activity_status = 'ลา' |
| - P | ไม่มาทำงาน → activity_status = 'ลา' |
| - OT | ทำงานล่วงเวลา → activity_status = 'OT' |

#### FR-SCHED-002: จัดการตารางเวร
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | กำหนด/แก้ไข Shift Code สำหรับพนักงานในวันที่ระบุ |
| **ข้อมูลนำเข้า** | emp_id, work_date, shift_code |
| **กระบวนการ** | INSERT/UPDATE employee_schedule (ON DUPLICATE KEY) |
| **Side Effect** | ถ้า work_date = วันนี้ → อัพเดท employee_info.activity_status ทันที |
| **ลบตารางเวร** | ส่ง shift_code ว่าง → DELETE record |

#### FR-SCHED-003: อัพเดทสถานะอัตโนมัติ
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | sync activity_status ของพนักงานตามตารางเวรวันนี้ |
| **Trigger** | เรียกอัตโนมัติเมื่อโหลดหน้า index.php |
| **กระบวนการ** | ดึง employee_schedule ของวันนี้ → UPDATE employee_info.activity_status ตาม status_to_update |

---

### 4.8 โมดูลที่ 8: จัดการสาขา/แผนที่ (Map & Store Module)

#### FR-MAP-001: แผนที่ภาพรวม
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงแผนที่แบบ Interactive พร้อม Marker |
| **สิทธิ์** | admin, super_admin |
| **เทคโนโลยี** | Leaflet.js + OpenStreetMap |
| **Default Center** | กรุงเทพฯ (13.7563, 100.5018) |
| **Markers** | |
| - สีเขียว | งาน Active (กำลังทำ) |
| - สีส้ม | งาน Planned (รอเริ่ม) |
| - สีน้ำเงิน | สาขาทั้งหมด |
| **Sidebar Tabs** | Active Jobs / Planned Jobs / All Stores |
| **Popup** | ชื่อสถานที่, พนักงาน, รายละเอียดงาน |

#### FR-MAP-002: จัดการสาขา (CRUD)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | เพิ่ม/แก้ไข/ลบ ข้อมูลสาขา |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลสาขา** | |
| - place_name | **จำเป็น** - ชื่อสาขา |
| - lat, lng | พิกัด GPS (ละติจูด, ลองจิจูด) |
| - google_map_link | ลิงก์ Google Maps |
| - contact_name | ชื่อผู้ติดต่อสาขา |
| - contact_phone | เบอร์โทรผู้ติดต่อ |

#### FR-MAP-003: จัดการอุปกรณ์สาขา (Store Equipment)
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | จัดการข้อมูลอุปกรณ์ IT ที่ติดตั้งในแต่ละสาขา |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูลอุปกรณ์** | |
| - group_name | กลุ่ม เช่น POS#1, POS#2, Server |
| - equipment_type | ประเภท: CPU, Monitor, Printer, Scanner, UPS, etc. |
| - brand_model | ยี่ห้อ/รุ่น |
| - serial_number | Serial Number |
| - qty | จำนวน |
| - status | active / inactive / maintenance |
| - note | หมายเหตุ |
| - sort_order | ลำดับการแสดงผล |
| **การจัดกลุ่ม** | แสดงอุปกรณ์จัดกลุ่มตาม group_name |

---

### 4.9 โมดูลที่ 9: ประวัติงาน (History & Reporting Module)

#### FR-HIST-001: ประวัติงานทั้งหมด
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงประวัติงานที่เสร็จสิ้นทั้งหมด |
| **สิทธิ์** | admin, super_admin |
| **ค้นหา** | ค้นหาตามชื่อสถานที่ หรือ ชื่อพนักงาน |
| **ตาราง** | #, รหัสพนักงาน, ชื่อ, สถานที่, ความเร่งด่วน, หมวดหมู่, วิธีแก้ไข, เวลาเริ่ม, เวลาจบ |
| **เรียงลำดับ** | end_time DESC (ล่าสุดก่อน) |

#### FR-HIST-002: รายละเอียดประวัติงาน
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงข้อมูลเต็มของงานที่เสร็จสิ้น |
| **ข้อมูลแสดง** | ข้อมูลงาน, ระยะเวลา (ชม:นาที), วิธีแก้ไข, อุปกรณ์ที่ใช้, รูปถ่าย, ข้อมูลผู้ติดต่อ |
| **รูปถ่าย** | แสดง Gallery + Modal ดูเต็มจอ (stamp photos + work photos) |

#### FR-HIST-003: งานเสร็จวันนี้
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | แสดงเฉพาะงานที่เสร็จสิ้นในวันนี้ |
| **สิทธิ์** | admin, super_admin |

#### FR-HIST-004: Export Excel
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ส่งออกข้อมูลประวัติงานเป็นไฟล์ Excel |
| **สิทธิ์** | admin, super_admin |
| **ข้อมูล** | ข้อมูลประวัติงานทั้งหมดตาม filter ที่ค้นหา |

#### FR-HIST-005: Export PDF
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ส่งออกข้อมูลประวัติงานเป็นไฟล์ PDF |
| **สิทธิ์** | admin, super_admin |

---

### 4.10 โมดูลที่ 10: ระบบแจ้งเตือน (Notification Module)

#### FR-NOTI-001: สร้างแจ้งเตือนอัตโนมัติ
| รายการ | รายละเอียด |
|--------|------------|
| **คำอธิบาย** | ระบบสร้าง Notification อัตโนมัติเมื่อเกิดเหตุการณ์ |
| **ประเภทแจ้งเตือน** | |
| - assigned | งานใหม่ถูกมอบหมาย (สร้างเมื่อ: create work) |
| - started | งานเริ่มดำเนินการ (สร้างเมื่อ: start work) |
| - completed | งานเสร็จสิ้น (สร้างเมื่อ: end work) |
| **ข้อมูล** | emp_id, work_id, type, title, message, is_read=0, created_at=NOW() |

#### FR-NOTI-002: แสดงแจ้งเตือน
| รายการ | รายละเอียด |
|--------|------------|
| **ตำแหน่ง** | กระดิ่ง (Bell icon) ที่ Navbar |
| **Badge** | แสดงจำนวนที่ยังไม่อ่าน |
| **Dropdown** | แสดง 10 รายการล่าสุด |
| **ข้อมูลแสดง** | Icon ตาม type, title, message, เวลา (relative: "5 นาทีที่แล้ว") |
| **Admin** | เห็นทุก Notification |
| **Employee** | เห็นเฉพาะ Notification ของตัวเอง |
| **Auto-refresh** | ดึงข้อมูลใหม่ทุก 30 วินาที |

#### FR-NOTI-003: จัดการแจ้งเตือน
| รายการ | รายละเอียด |
|--------|------------|
| **อ่านแล้ว (ทีละอัน)** | คลิกที่ Notification → is_read = 1 |
| **อ่านทั้งหมด** | คลิก "Mark all read" → อัพเดททุก Notification |
| **ลบ** | Soft delete → set deleted_at |

---

### 4.11 โมดูลที่ 11: Navigation & Layout

#### FR-NAV-001: Navbar
| รายการ | รายละเอียด |
|--------|------------|
| **แสดงสำหรับ Admin/Super Admin** | |
| - Home | หน้าหลัก (index.php) |
| - Dashboard | สถิติภาพรวม (dashboard/dashboard.php) |
| - Planning (Dropdown) | Planning (planning.php), Today Closed (history/today_closed.php) |
| - Map (Dropdown) | Map Overview (map_overview.php), Manage Stores (manage_store.php) |
| - History | ประวัติงาน (history/history.php) |
| - Schedule | ตารางเวร (calendar/schedule_table.php) |
| - Employees | จัดการพนักงาน (employee/employee_index.php) |
| **แสดงสำหรับ Employee** | |
| - Home | หน้าหลักพนักงาน |
| - My Works | งานของฉัน |
| - History | ประวัติงาน |
| **ทุก Role** | |
| - Notification Bell | กระดิ่งแจ้งเตือน + Badge |
| - User Dropdown | Edit Profile, Logout |

---

## 5. Non-Functional Requirements

### 5.1 ประสิทธิภาพ (Performance)

| รหัส | Requirement | รายละเอียด |
|------|-------------|------------|
| NFR-PERF-001 | Page Load | หน้าเว็บต้องโหลดเสร็จภายใน 3 วินาที |
| NFR-PERF-002 | AJAX Response | API endpoints ต้องตอบกลับภายใน 1 วินาที |
| NFR-PERF-003 | Auto-refresh | Dashboard refresh ทุก 15 วินาที, Notifications ทุก 30 วินาที |
| NFR-PERF-004 | Concurrent Users | รองรับผู้ใช้พร้อมกันอย่างน้อย 20 คน |

### 5.2 ความปลอดภัย (Security)

| รหัส | Requirement | รายละเอียด |
|------|-------------|------------|
| NFR-SEC-001 | Authentication | ทุกหน้าต้องตรวจสอบ Session ก่อนเข้าถึง |
| NFR-SEC-002 | Authorization | ตรวจสอบ Role-based access ทุก endpoint |
| NFR-SEC-003 | XSS Prevention | ใช้ htmlspecialchars() ในการแสดงผลข้อมูล |
| NFR-SEC-004 | SQL Injection | ใช้ Prepared Statements สำหรับทุก query |
| NFR-SEC-005 | File Upload | ตรวจสอบประเภทไฟล์ก่อนอัพโหลด |

### 5.3 ความสามารถใช้งาน (Usability)

| รหัส | Requirement | รายละเอียด |
|------|-------------|------------|
| NFR-USE-001 | ภาษา | รองรับภาษาไทยเต็มรูปแบบ (UTF-8) |
| NFR-USE-002 | Responsive | รองรับหน้าจอ Desktop, Tablet, Mobile |
| NFR-USE-003 | UI Framework | ใช้ Bootstrap 5 เป็นหลัก |
| NFR-USE-004 | Icons | ใช้ Font Awesome 6.5 |
| NFR-USE-005 | Confirmation | ทุก action ที่สำคัญต้องมี Confirm Dialog |

### 5.4 ความน่าเชื่อถือ (Reliability)

| รหัส | Requirement | รายละเอียด |
|------|-------------|------------|
| NFR-REL-001 | Transaction | การย้ายข้อมูล work → history ต้องใช้ Transaction |
| NFR-REL-002 | Data Integrity | ตรวจสอบข้อมูลซ้ำ (emp_id, username) ก่อน INSERT |
| NFR-REL-003 | Error Handling | แสดงข้อความ Error ที่เข้าใจง่ายให้ผู้ใช้ |

---

## 6. โครงสร้างฐานข้อมูล (Database Schema)

### 6.1 ER Diagram (Text)

```
account ──────┐
              │ emp_id (FK)
              ▼
        employee_info ◄──── employee_schedule
              │                    │
              │ emp_id (FK)        │ shift_code (FK)
              ▼                    ▼
            work ◄──────── shift_settings
              │
              ├── work_devices
              │
              │ map_id (FK)
              ▼
             map ──── store_equipment
              │
              │ (เมื่อจบงาน: work → history)
              ▼
           history
              │
              ├── history_devices
              └── work_photos

        notifications (standalone, FK: emp_id, work_id)
```

### 6.2 รายละเอียดตาราง

#### ตาราง: `account`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัสบัญชี |
| emp_id | VARCHAR | FK → employee_info.emp_id | รหัสพนักงาน |
| username | VARCHAR | UNIQUE, NOT NULL | ชื่อผู้ใช้ |
| password | VARCHAR | NOT NULL | รหัสผ่าน |
| email | VARCHAR | NOT NULL | อีเมล |
| role | ENUM | 'employee','admin','super_admin' | บทบาท |
| status | ENUM | 'active','disabled' | สถานะบัญชี |

#### ตาราง: `employee_info`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| emp_id | VARCHAR | PK | รหัสพนักงาน (เช่น EMP001) |
| full_name | VARCHAR | NOT NULL | ชื่อ-นามสกุล |
| line_id | VARCHAR | | Line ID |
| phone_number | VARCHAR | | เบอร์โทร |
| profile_img | VARCHAR | | path รูปโปรไฟล์ |
| work_status | ENUM | 'ว่าง','ไม่ว่าง' | สถานะงานปัจจุบัน |
| activity_status | VARCHAR | | สถานะกิจกรรม (ทำงาน/หยุด/ลา/OT) |

#### ตาราง: `work`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัสงาน |
| emp_id | VARCHAR | FK → employee_info.emp_id | พนักงานที่รับผิดชอบ |
| map_id | INT | FK → map.id | สถานที่ปฏิบัติงาน |
| place_name | VARCHAR | | ชื่อสถานที่ (denormalized) |
| job_detail | TEXT | | รายละเอียดงาน |
| priority | ENUM | 'critical','high','normal','low' | ความเร่งด่วน |
| category | VARCHAR | | หมวดหมู่งาน |
| note | TEXT | | หมายเหตุ |
| start_time | DATETIME | | เวลาเริ่มงาน |
| status | ENUM | 'planned','active' | สถานะ |
| checkin_photo | VARCHAR | | รูป Check-in |

#### ตาราง: `work_devices`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัส |
| work_id | INT | FK → work.id | งานที่เกี่ยวข้อง |
| action | ENUM | 'spare','replace','return' | ประเภทการดำเนินการ |
| device_type | VARCHAR | | ประเภทอุปกรณ์ |
| qty | INT | | จำนวน |
| device_name | VARCHAR | | ชื่อ/รุ่นอุปกรณ์ |
| note | TEXT | | หมายเหตุ |

#### ตาราง: `history`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัสประวัติ |
| emp_id | VARCHAR | FK | รหัสพนักงาน |
| full_name | VARCHAR | | ชื่อพนักงาน (denormalized) |
| place_name | VARCHAR | | ชื่อสถานที่ |
| job_detail | TEXT | | รายละเอียดงาน |
| priority | VARCHAR | | ความเร่งด่วน |
| category | VARCHAR | | หมวดหมู่ |
| solution | TEXT | | วิธีแก้ไข/สรุปงาน |
| start_time | DATETIME | | เวลาเริ่ม |
| end_time | DATETIME | | เวลาจบ |
| map_id | INT | FK → map.id | สถานที่ |
| checkin_photo | VARCHAR | | รูป Check-in |

#### ตาราง: `history_devices`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัส |
| history_id | INT | FK → history.id | ประวัติงาน |
| action | VARCHAR | | ประเภทการดำเนินการ |
| device_type | VARCHAR | | ประเภทอุปกรณ์ |
| qty | INT | | จำนวน |
| device_name | VARCHAR | | ชื่อ/รุ่น |
| note | TEXT | | หมายเหตุ |

#### ตาราง: `work_photos`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัส |
| history_id | INT | FK → history.id | ประวัติงาน |
| photo_type | ENUM | 'stamp','work' | ประเภทรูป |
| file_name | VARCHAR | | ชื่อไฟล์ |
| uploaded_at | DATETIME | | เวลาอัพโหลด |

#### ตาราง: `map`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัสสาขา |
| place_name | VARCHAR | NOT NULL | ชื่อสาขา |
| lat | DECIMAL | | ละติจูด |
| lng | DECIMAL | | ลองจิจูด |
| google_map_link | TEXT | | ลิงก์ Google Maps |
| contact_name | VARCHAR | | ชื่อผู้ติดต่อ |
| contact_phone | VARCHAR | | เบอร์โทรผู้ติดต่อ |

#### ตาราง: `store_equipment`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัส |
| map_id | INT | FK → map.id | สาขา |
| group_name | VARCHAR | | กลุ่ม (เช่น POS#1, POS#2) |
| equipment_type | VARCHAR | | ประเภทอุปกรณ์ |
| brand_model | VARCHAR | | ยี่ห้อ/รุ่น |
| serial_number | VARCHAR | | Serial Number |
| qty | INT | | จำนวน |
| status | ENUM | 'active','inactive','maintenance' | สถานะ |
| note | TEXT | | หมายเหตุ |
| sort_order | INT | | ลำดับแสดงผล |

#### ตาราง: `employee_schedule`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัส |
| emp_id | VARCHAR | FK, UNIQUE(emp_id, work_date) | รหัสพนักงาน |
| work_date | DATE | UNIQUE(emp_id, work_date) | วันที่ |
| shift_code | VARCHAR | FK → shift_settings.shift_code | รหัสกะ |
| status_to_update | VARCHAR | | สถานะที่จะอัพเดท |

#### ตาราง: `shift_settings`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| shift_code | VARCHAR | PK | รหัสกะ (H, V, P, OT...) |
| color_code | VARCHAR | | สีสำหรับแสดงผล |

#### ตาราง: `notifications`
| Column | Type | Constraint | คำอธิบาย |
|--------|------|-----------|----------|
| id | INT | PK, AUTO_INCREMENT | รหัส |
| emp_id | VARCHAR | FK | พนักงานเป้าหมาย |
| work_id | INT | | งานที่เกี่ยวข้อง |
| type | ENUM | 'assigned','started','completed' | ประเภท |
| title | VARCHAR | | หัวข้อ |
| message | TEXT | | เนื้อหา |
| is_read | TINYINT | DEFAULT 0 | 0=ยังไม่อ่าน, 1=อ่านแล้ว |
| created_at | DATETIME | DEFAULT NOW() | เวลาสร้าง |
| deleted_at | DATETIME | NULL | เวลาลบ (Soft Delete) |

---

## 7. User Flows & Business Rules

### 7.1 Business Rule: วงจรชีวิตงาน (Work Lifecycle)

```
                    ┌─────────────────────────────────────────┐
                    │          Work Lifecycle Rules             │
                    ├─────────────────────────────────────────┤
                    │                                          │
   สร้างงาน ──→ [PLANNED] ──เริ่มงาน──→ [ACTIVE] ──จบงาน──→ [HISTORY]
                    │                       │                   │
                    │ • ลบได้ ✅             │ • ลบไม่ได้ ❌     │ • ลบไม่ได้ ❌
                    │ • สลับพนักงานได้ ✅    │ • สลับได้ ✅      │ • แก้ไขไม่ได้ ❌
                    │ • แก้ไข start_time     │ • start_time      │ • มี solution
                    │   ตาม user กำหนด      │   = NOW()         │ • มี end_time
                    │ • ไม่กระทบ             │ • พนักงาน =       │ • มี devices
                    │   work_status          │   'ไม่ว่าง'       │ • มี photos
                    │                       │                   │ • พนักงาน = 'ว่าง'
                    └─────────────────────────────────────────┘
```

### 7.2 Business Rule: สถานะพนักงาน

```
┌──────────────────────────────────────────────────────────────┐
│                  Employee Status Rules                        │
├──────────────────────────────────────────────────────────────┤
│                                                               │
│  work_status:                                                 │
│  ├── 'ว่าง'      ← ไม่มีงาน Active / จบงานแล้ว             │
│  └── 'ไม่ว่าง'   ← มีงาน Active อย่างน้อย 1 งาน            │
│                                                               │
│  activity_status:                                             │
│  ├── 'ทำงาน'     ← กะปกติ / ไม่มีตารางเวร                   │
│  ├── 'OT'        ← ตารางเวรเป็น OT                           │
│  ├── 'หยุด'      ← ตารางเวรเป็น H (Holiday)                  │
│  └── 'ลา'        ← ตารางเวรเป็น V หรือ P                     │
│                                                               │
│  Rules:                                                       │
│  • เมื่อเริ่มงาน → work_status = 'ไม่ว่าง'                   │
│  • เมื่อจบงาน + ไม่มี Active อื่น → work_status = 'ว่าง'     │
│  • เมื่อสลับพนักงาน (Active):                                 │
│    - พนักงานเก่า: ตรวจว่ามี Active อื่นไหม → ถ้าไม่มี = ว่าง │
│    - พนักงานใหม่: work_status = 'ไม่ว่าง'                     │
│  • ตารางเวร sync activity_status ทุกวันอัตโนมัติ              │
└──────────────────────────────────────────────────────────────┘
```

### 7.3 Business Rule: การย้ายข้อมูลจบงาน

```
เมื่อจบงาน (End Work):
┌──────────────────────────────────────────────────────────┐
│ 1. อ่านข้อมูลจาก work table                              │
│ 2. INSERT ลง history table (+ solution + end_time)       │
│ 3. ได้ history_id ใหม่                                   │
│ 4. คัดลอก work_devices → history_devices                 │
│    (เปลี่ยน work_id → history_id)                        │
│ 5. DELETE work_devices WHERE work_id = ?                  │
│ 6. DELETE work WHERE id = ?                               │
│ 7. UPDATE employee_info SET work_status = 'ว่าง'         │
│ 8. INSERT notification (type: completed)                  │
│                                                          │
│ ⚠️ ทั้งหมดควรอยู่ใน Transaction เดียว                    │
└──────────────────────────────────────────────────────────┘
```

### 7.4 Business Rule: ตารางเวร → สถานะพนักงาน

```
Shift Code Mapping:
┌─────────────┬────────────────┬──────────────────────┐
│ Shift Code  │ status_to_update │ ความหมาย            │
├─────────────┼────────────────┼──────────────────────┤
│ H           │ หยุด            │ วันหยุดประจำ         │
│ V           │ ลา              │ ลาพักร้อน           │
│ P           │ ลา              │ ไม่มาทำงาน          │
│ *OT*        │ OT              │ ทำงานล่วงเวลา       │
│ (อื่นๆ)     │ ทำงาน           │ ทำงานปกติ            │
│ (ว่าง)      │ - (ลบ record)   │ ไม่มีตารางเวร        │
└─────────────┴────────────────┴──────────────────────┘

Auto-sync:
• ทุกครั้งที่โหลด index.php → เรียก auto_update.php
• ดึง employee_schedule ของวันนี้
• UPDATE employee_info.activity_status ตาม status_to_update
```

---

## 8. API Endpoints

### 8.1 Work Management APIs

| Method | Endpoint | คำอธิบาย | Auth |
|--------|----------|----------|------|
| POST | `/work/add_work_ajax.php` | สร้าง Work Order ใหม่ | admin/super_admin |
| POST | `/work/start_work_ajax.php` | เริ่มงาน (planned→active) | admin/super_admin |
| POST | `/work/end_work_ajax.php` | จบงาน (active→history) | admin/super_admin |
| POST | `/work/delete_work_ajax.php` | ลบงาน planned | admin/super_admin |
| POST | `/work/update_planned_emp_ajax.php` | สลับพนักงาน | admin/super_admin |
| GET | `/work/get_works_ajax.php` | ดึงข้อมูลงาน (Today/Employee view) | admin/super_admin |
| GET | `/work/get_emp_table_ajax.php` | ดึงตารางพนักงานวันนี้ | admin/super_admin |

### 8.2 Schedule APIs

| Method | Endpoint | คำอธิบาย | Auth |
|--------|----------|----------|------|
| POST | `/calendar/save_schedule_ajax.php` | บันทึก/ลบตารางเวร | admin/super_admin |

### 8.3 Map & Store APIs

| Method | Endpoint | คำอธิบาย | Auth |
|--------|----------|----------|------|
| POST | `/map/save_store_ajax.php` | เพิ่ม/แก้ไขสาขา | admin/super_admin |
| POST | `/map/delete_store_ajax.php` | ลบสาขา | admin/super_admin |
| GET | `/map/get_equipment_ajax.php` | ดึงอุปกรณ์ของสาขา | admin/super_admin |
| POST | `/map/save_equipment_ajax.php` | เพิ่ม/แก้ไขอุปกรณ์ | admin/super_admin |
| POST | `/map/delete_equipment_ajax.php` | ลบอุปกรณ์ | admin/super_admin |

### 8.4 Notification APIs

| Method | Endpoint | คำอธิบาย | Auth |
|--------|----------|----------|------|
| GET | `/notifications/get_notifications.php` | ดึงแจ้งเตือน (50 ล่าสุด) | all roles |
| POST | `/notifications/mark_read.php` | อ่านแจ้งเตือน | all roles |
| POST | `/notifications/mark_all_read.php` | อ่านทั้งหมด | all roles |
| POST | `/notifications/delete_notification.php` | ลบแจ้งเตือน (soft delete) | all roles |

### 8.5 Dashboard APIs

| Method | Endpoint | คำอธิบาย | Auth |
|--------|----------|----------|------|
| GET | `/dashboard/api_summary.php` | ดึงสถิติสรุป Dashboard | admin/super_admin |

### 8.6 API Response Format

ทุก AJAX endpoint ใช้ JSON response format เดียวกัน:

```json
// สำเร็จ
{
  "ok": true,
  "msg": "ข้อความสำเร็จ",
  "data": { ... }
}

// ล้มเหลว
{
  "ok": false,
  "msg": "ข้อความแสดงข้อผิดพลาด"
}
```

---

## 9. โครงสร้างไฟล์ (File Structure)

```
MinorWebsite-main/
│
├── index.php                    # หน้าหลัก Admin (ตารางพนักงานวันนี้)
├── login.php                    # หน้า Login (Admin/Employee mode)
├── logout.php                   # ออกจากระบบ
├── config.php                   # การตั้งค่า, Helper Functions
├── connect.php                  # เชื่อมต่อ MySQL
├── auth_guard.php               # ตรวจสอบสิทธิ์
├── planning.php                 # หน้าวางแผนงาน
├── dashboard.php                # Redirect → dashboard/dashboard.php
├── employee_index.php           # หน้าหลักพนักงาน
├── insert_data.php              # เพิ่มพนักงาน (POST handler)
├── update_data.php              # แก้ไขพนักงาน (POST handler)
├── delete_data.php              # ลบพนักงาน
├── SRS_IT_Support_System.md     # เอกสารนี้
│
├── assets/
│   ├── css/
│   │   └── style.css            # CSS หลัก
│   └── js/
│       └── main.js              # JavaScript หลัก (Notifications, Devices)
│
├── layout/
│   └── navbar.php               # Navigation Bar (รวม Notifications)
│
├── dashboard/
│   ├── dashboard.php            # Dashboard สถิติภาพรวม
│   └── api_summary.php          # API สรุปสถิติ
│
├── work/
│   ├── add_work_ajax.php        # AJAX: สร้างงาน
│   ├── add_work_save.php        # POST: สร้างงาน (form submit)
│   ├── start_work.php           # POST: เริ่มงาน (form submit)
│   ├── start_work_ajax.php      # AJAX: เริ่มงาน
│   ├── end_work_save.php        # POST: จบงาน (form submit)
│   ├── end_work_ajax.php        # AJAX: จบงาน
│   ├── delete_work_ajax.php     # AJAX: ลบงาน
│   ├── update_planned_emp_ajax.php # AJAX: สลับพนักงาน
│   ├── get_works_ajax.php       # AJAX: ดึงข้อมูลงาน
│   └── get_emp_table_ajax.php   # AJAX: ดึงตารางพนักงาน
│
├── employee/
│   ├── employee_index.php       # รายชื่อพนักงาน (Admin view)
│   ├── add_employee.php         # ฟอร์มเพิ่มพนักงาน
│   ├── edit_employee.php        # ฟอร์มแก้ไขพนักงาน
│   ├── employee_edit_profile.php # พนักงานแก้ไขโปรไฟล์
│   ├── admin_profile.php        # Admin แก้ไขโปรไฟล์
│   ├── save_profile.php         # บันทึกโปรไฟล์
│   ├── start_work.php           # หน้างานของพนักงาน (My Works)
│   ├── end_work.php             # จบงาน (Employee view)
│   ├── work_history.php         # ประวัติงานพนักงาน
│   └── work_history_detail.php  # รายละเอียดประวัติงาน
│
├── calendar/
│   ├── schedule_table.php       # ปฏิทินตารางเวร
│   ├── manage_schedule.php      # จัดการตารางเวร
│   ├── save_schedule.php        # บันทึกตารางเวร (POST)
│   ├── save_schedule_ajax.php   # บันทึกตารางเวร (AJAX)
│   └── auto_update.php          # Sync สถานะพนักงานตามตารางเวร
│
├── map/
│   ├── map_overview.php         # แผนที่ภาพรวม (Leaflet)
│   ├── manage_store.php         # จัดการสาขา
│   ├── save_store_ajax.php      # AJAX: บันทึกสาขา
│   ├── delete_store_ajax.php    # AJAX: ลบสาขา
│   ├── get_equipment_ajax.php   # AJAX: ดึงอุปกรณ์สาขา
│   ├── save_equipment_ajax.php  # AJAX: บันทึกอุปกรณ์
│   └── delete_equipment_ajax.php # AJAX: ลบอุปกรณ์
│
├── history/
│   ├── history.php              # ประวัติงานทั้งหมด
│   ├── history_detail.php       # รายละเอียดประวัติ
│   ├── today_closed.php         # งานเสร็จวันนี้
│   ├── export_history_excel.php # Export Excel
│   └── export_history_pdf.php   # Export PDF
│
├── notifications/
│   ├── get_notifications.php    # ดึงแจ้งเตือน
│   ├── mark_read.php            # อ่านแจ้งเตือน
│   ├── mark_all_read.php        # อ่านทั้งหมด
│   └── delete_notification.php  # ลบแจ้งเตือน
│
└── uploads/
    ├── checkin/                  # รูป Check-in
    └── work_reports/             # รูปถ่ายงาน (stamp + work photos)
```

---

## 10. Technology Stack

| Layer | Technology | Version | Usage |
|-------|-----------|---------|-------|
| **Web Server** | Apache (XAMPP) | - | Serve PHP files |
| **Backend** | PHP | 8.x | Server-side logic |
| **Database** | MySQL | - | Data storage (via MySQLi) |
| **Frontend Framework** | Bootstrap | 5.3.0 | UI Components, Responsive layout |
| **Icons** | Font Awesome | 6.5.0 | UI Icons |
| **Map** | Leaflet.js | - | Interactive Map (OpenStreetMap tiles) |
| **JavaScript** | Vanilla JS | ES6+ | Fetch API, DOM manipulation |
| **Session** | PHP Session | - | Authentication state |
| **Timezone** | Asia/Bangkok | UTC+7 | Thai timezone |
| **Character Set** | UTF-8 | - | Thai language support |
| **Export** | PHPSpreadsheet / FPDF | - | Excel & PDF generation |

---

## ภาคผนวก

### A. Priority ระดับความเร่งด่วน

| Priority | สี Badge | ความหมาย |
|----------|---------|----------|
| critical | แดง (danger) | วิกฤต - ต้องทำทันที |
| high | ส้ม (warning) | สำคัญ - ควรทำโดยเร็ว |
| normal | น้ำเงิน (primary) | ปกติ - ตามลำดับ |
| low | เทา (secondary) | ไม่เร่งด่วน |

### B. Work Categories

| Category | ความหมาย |
|----------|----------|
| Hardware | งานเกี่ยวกับอุปกรณ์/ฮาร์ดแวร์ |
| Software | งานเกี่ยวกับซอฟต์แวร์/โปรแกรม |
| Network | งานเกี่ยวกับเครือข่าย |
| ติดตั้ง | งานติดตั้งอุปกรณ์ใหม่ |
| บำรุงรักษา | งานซ่อมบำรุงตามรอบ |
| อื่นๆ | งานอื่นที่ไม่เข้าหมวดหมู่ |

### C. Equipment Actions

| Action | สี Badge | ความหมาย |
|--------|---------|----------|
| spare | เขียว (success) | อุปกรณ์สำรองไปเปลี่ยนให้ |
| replace | ส้ม (warning) | เปลี่ยนอุปกรณ์ที่เสีย |
| return | น้ำเงิน (info) | นำอุปกรณ์กลับมา |

### D. Equipment Status

| Status | สี Badge | ความหมาย |
|--------|---------|----------|
| active | เขียว (success) | ใช้งานอยู่ |
| inactive | เทา (secondary) | ไม่ได้ใช้งาน |
| maintenance | ส้ม (warning) | กำลังซ่อม/บำรุง |

### E. Auto-Refresh Intervals

| หน้า | Interval | สิ่งที่อัพเดท |
|------|----------|--------------|
| index.php (หน้าหลัก) | 15 วินาที | ตารางพนักงาน (get_emp_table_ajax) |
| planning.php | 30 วินาที | ตารางงาน (get_works_ajax) |
| Navbar (ทุกหน้า) | 30 วินาที | แจ้งเตือน (get_notifications) |

---

*เอกสารนี้จัดทำจากการวิเคราะห์ Source Code ทั้งหมดของระบบ IT Support Work Management System*
