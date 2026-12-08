# Material Finder (PHP + SQL)

เว็บสำหรับค้นหาและจัดการฐานข้อมูลวัสดุ ใช้ PHP PDO เชื่อมต่อ SQLite (`materials.db`) หรือ MySQL/MariaDB ที่จัดการผ่าน phpMyAdmin ได้

## เริ่มใช้งานในเครื่องด้วย MAMP
1. ใช้ PHP 8.1+ ที่เปิด PDO SQLite; `extension_dir` ต้องชี้ไปยังโฟลเดอร์ `ext` ของ PHP เวอร์ชันที่เลือก
2. วางโฟลเดอร์โปรเจกต์ไว้ใน document root ของ Apache (เช่น `C:\MAMP\htdocs\material_finder_flask_project`)
3. ตรวจสอบว่า `materials.db` อยู่ในโฟลเดอร์โปรเจกต์และ PHP อ่าน/เขียนไฟล์นี้ได้
4. คัดลอก `.env.example` เป็น `.env` แล้วตั้งชื่อผู้ใช้และรหัสผ่าน
5. เปิด Apache ใน MAMP แล้วเข้า `http://localhost/material_finder_flask_project/`
6. ใช้ `SESSION_COOKIE_SECURE=false` เมื่อทดสอบผ่าน HTTP ในเครื่อง

### ใช้ MySQL/MariaDB ผ่าน phpMyAdmin
1. เปิด MySQL ใน MAMP แล้วเข้า phpMyAdmin
2. สร้างฐานข้อมูลใหม่ เลือกฐานข้อมูลนั้น แล้ว Import ไฟล์ `database/schema.mysql.sql`
3. คัดลอก `.env.example` เป็น `.env` และตั้ง `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` และ `DB_PASSWORD` ตามค่าจาก MAMP/ผู้ให้บริการโฮสต์
4. phpMyAdmin เป็นหน้าจัดการฐานข้อมูล; แอปเชื่อมต่อ MySQL โดยใช้ชื่อฐานข้อมูลและบัญชี MySQL ไม่จำเป็นต้องเป็นบัญชีล็อกอิน phpMyAdmin

## ขึ้นโฮสต์ (Apache/cPanel)
1. เลือกโฮสต์ที่รองรับ PHP 8.1+, PDO MySQL (หากใช้ MySQL) หรือ PDO SQLite (หากใช้ SQLite), Apache 2.4 `mod_rewrite` และ `.htaccess`
2. อัปโหลด `index.php`, `.htaccess`, โฟลเดอร์ `php/`, `static/` และ `.env.example` ไปยัง document root หรือโฟลเดอร์ย่อยของเว็บ
3. สำหรับ MySQL ให้สร้างฐานข้อมูล/ผู้ใช้จากแผงควบคุมโฮสต์และ Import `database/schema.mysql.sql` ผ่าน phpMyAdmin; ตั้ง `DB_DRIVER=mysql` พร้อมค่าเชื่อมต่อใน environment variables หรือ `.env`
4. สำหรับ SQLite ให้อัปโหลด `materials.db` และกำหนด `DATABASE_PATH` ได้ตามต้องการ
5. ตั้ง `APP_ENV=production`, `LOGIN_USERNAME`, `LOGIN_PASSWORD` และ `SESSION_COOKIE_SECURE=true`; ห้ามใช้รหัสผ่านตัวอย่าง
6. ให้ PHP เข้าถึงฐานข้อมูลได้ หากใช้ SQLite ต้องเขียนได้ทั้งไฟล์และโฟลเดอร์ หากโฮสต์รองรับให้ย้ายไฟล์ไว้นอก public web directory
7. เปิด HTTPS และทดสอบ `https://โดเมนของคุณ/healthz`, หน้าค้นหา และการเข้าสู่ระบบ

phpMyAdmin ใช้สร้างฐานข้อมูลและ import schema เท่านั้น; PHP PDO เป็นตัวเชื่อมต่อจากแอป ไม่ต้องติดตั้ง Composer หรือ SDK เพิ่ม หากใช้ Nginx หรือโฮสต์ที่ไม่รองรับ `.htaccess` ต้องตั้งค่า URL rewrite และกฎป้องกันไฟล์ฐานข้อมูลในเว็บเซิร์ฟเวอร์นั้นเอง

`database/schema.mysql.sql` สร้างตารางเปล่าเท่านั้น ไม่ได้นำข้อมูลจาก `materials.db` เข้า MySQL อัตโนมัติ หากต้องการใช้ข้อมูลเดิม ให้ใช้ SQLite ต่อไป หรือย้ายข้อมูลเข้าตาราง MySQL ก่อนเปลี่ยน `DB_DRIVER`

หากต้องแก้ค่า environment โดยตรง ตัวอย่างไฟล์ `.env` คือ:
   ```env
   APP_ENV=production
   LOGIN_USERNAME=your-username
   LOGIN_PASSWORD=replace-with-a-strong-password
   SESSION_COOKIE_SECURE=true
   ```

ระบบใช้ SQLite (`materials.db`) ผ่าน PDO และเก็บข้อมูลเดิมไว้ ไม่ต้องนำเข้าหรือสร้างฐานข้อมูลใหม่

## โครงสร้างไฟล์สำหรับ deploy
```text
index.php               จุดเริ่มต้น PHP, routes และหน้าเว็บ
php/app.php             การเชื่อมต่อ SQL, ค้นหา, วิเคราะห์ และจัดอันดับวัสดุ
materials.db            ฐานข้อมูล SQLite เดิม (ห้ามเผยแพร่หรือดาวน์โหลดจากเว็บ)
.htaccess               routes และข้อกำหนดการเข้าถึงไฟล์
php/config.php          การตั้งค่า PDO สำหรับ SQLite/MySQL จาก environment
database/schema.mysql.sql schema สำหรับ import ผ่าน phpMyAdmin
.env.example            ตัวอย่างการตั้งค่า (คัดลอกเป็น .env)
static/
  style.css             รูปแบบทุกหน้า
```

ห้าม commit `.env` หรือรหัสผ่านลง Git; `.env` ถูกป้องกันด้วย `.htaccess` แต่การตั้ง environment variables ในหน้า hosting ปลอดภัยกว่า

## ฟีเจอร์
- หน้าแรกสำหรับค้นหาวัสดุและแสดงผลลัพธ์/รายละเอียดในหน้าเดียว รวมถึงค้นหาจากค่าคุณสมบัติ เช่น Carbon หรือ Tensile strength; หน้า `/database` สำหรับดู/กรอง/จัดการฐานข้อมูล
- หน้าค้นหา เปรียบเทียบวัสดุ และหาวัสดุใกล้เคียงใช้งานได้โดยไม่ต้องล็อกอิน ส่วนหน้าฐานข้อมูล, API อ่านข้อมูล และฟังก์ชันจัดการวัสดุต้องเข้าสู่ระบบ; ตั้งค่าบัญชีผ่าน `LOGIN_USERNAME` และ `LOGIN_PASSWORD`
- แบบฟอร์ม POST ใช้ CSRF token; ตั้ง `SESSION_COOKIE_SECURE=true` เมื่อให้บริการผ่าน HTTPS (อย่าตั้งค่านี้เมื่อทดสอบผ่าน HTTP ในเครื่อง)
- ค้นหาจากรหัส/ชื่อวัสดุ, standard และค่าทางเคมีบางรายการ
- แต่ละคุณสมบัติมีช่องค้นหาเดียว รองรับทั้งข้อความ ค่าเดี่ยว และช่วงตัวเลข; กรอกหลายคุณสมบัติร่วมกันเพื่อคัดผลให้แคบลง ค่าตัวเลขค้นได้ทั้งช่วงมาตรฐานและค่า Cast/Product analysis จริงจาก MTC ถ้าเอกสารระบุช่วง min–max ค่าค้นต้องอยู่ในช่วงนั้น ส่วน max อย่างเดียวจะเทียบขอบ max ด้วย tolerance ตามหลักทศนิยมที่กรอก
- แสดงข้อกำหนดเคมีแยกจาก Cast analysis และ Product analysis ที่มีอยู่ใน MTC; ไม่เติมค่าจริงที่ไม่มีเอกสารรองรับ
- กรองตามมาตรฐานและประเภทวัสดุ
- เพิ่มและลบข้อมูลวัสดุผ่านหน้าเว็บ
- เลือกวัสดุ 2–4 รายการจากหน้าค้นหาหรือหน้าฐานข้อมูลเพื่อเปรียบเทียบองค์ประกอบทางเคมี คุณสมบัติเชิงกล และข้อมูล MTC
- คัดกรองวัสดุที่มีคุณสมบัติเชิงกลใกล้เคียง โดยจัดอันดับจาก tensile strength, yield strength และ elongation (ต้องมีข้อมูลเทียบกันได้อย่างน้อย 2 ค่า); เป็นเพียงตัวช่วยค้นหา ไม่ใช่การรับรองว่าสามารถใช้ทดแทนกันได้
- หน้ารายละเอียดวัสดุและคุณสมบัติเชิงกล
- API อ่านข้อมูล: `GET /api/materials?q=SA%20GRADE%20C`
- รองรับ SQLite (`materials.db`) และ MySQL/MariaDB; ค่าเริ่มต้นคือ SQLite

## ข้อควรระวัง
- ข้อมูลเริ่มต้นใน SQLite เป็นข้อมูลตัวอย่างเพื่อทดสอบโปรแกรม ไม่ใช่การรับรองวัสดุ
- ควรตรวจสอบค่าจากมาตรฐานฉบับที่ตรงกับงานจริง, ข้อกำหนด ASME/ASTM ที่ใช้ และ MTC ก่อนใช้งานทางวิศวกรรม
- ก่อนใช้งานจริง ควรเพิ่ม roles, validation, backup, audit log และปิดการแสดง PHP errors ต่อผู้ใช้
- ควรสำรองไฟล์ `materials.db` เป็นประจำและจำกัดสิทธิ์เขียนไฟล์ให้กับ PHP
