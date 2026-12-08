<?php
// คัดลอกไฟล์นี้เป็น app/config.php แล้วแก้ค่าให้ตรงกับฐานข้อมูลบน Plesk (Hostatom)
// Plesk > Databases > (ชื่อฐานข้อมูล) > Connection Info จะบอก host / database / user
return [
    // ---- MySQL / MariaDB ----
    'db_driver'   => 'mysql',          // 'mysql' บนโฮสต์ (ใช้ 'sqlite' เฉพาะทดสอบในเครื่อง)
    'db_host'     => 'localhost',
    'db_port'     => 3306,
    'db_name'     => 'your_database_name',
    'db_user'     => 'your_database_user',
    'db_pass'     => 'your_database_password',
    'db_table'    => 'materials',
    'sqlite_path' => __DIR__ . '/../../materials.db', // ใช้เมื่อ db_driver = 'sqlite' เท่านั้น

    // ---- บัญชีเข้าสู่ระบบหน้าฐานข้อมูล (เหมือน LOGIN_USERNAME / LOGIN_PASSWORD ใน .env เดิม) ----
    'login_username' => '',
    'login_password' => '',

    // ตั้ง true เมื่อเว็บเปิดผ่าน HTTPS (คุกกี้ session จะส่งเฉพาะ HTTPS); null = ตรวจอัตโนมัติ
    'session_cookie_secure' => null,

    // แสดง error ของ PHP บนหน้าเว็บ (เปิดเฉพาะตอนแก้ปัญหา)
    'debug' => false,
];
