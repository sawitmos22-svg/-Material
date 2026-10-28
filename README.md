# Material Finder (Flask + Supabase ready)

เว็บตัวอย่างสำหรับค้นหาและจัดการฐานข้อมูลวัสดุ โดยใช้ Python/Flask เป็น backend และรองรับการใช้งานกับ Supabase เป็นฐานข้อมูลหลัก หากยังไม่มีค่า environment จะกลับไปใช้ SQLite local เป็น fallback

## เริ่มใช้งาน
1. ติดตั้ง Python 3.10+
2. เปิด Terminal ในโฟลเดอร์โปรเจกต์
3. สร้าง virtual environment (แนะนำ):
   - Windows: `python -m venv .venv` แล้ว `.venv\Scripts\activate`
   - macOS/Linux: `python3 -m venv .venv` แล้ว `source .venv/bin/activate`
4. ติดตั้งแพ็กเกจ: `pip install -r requirements.txt`
5. สร้างไฟล์ `.env` ด้วยค่า:
   ```env
   SUPABASE_URL=https://xxxxx.supabase.co
   SUPABASE_KEY=your-anon-or-service-role-key
   SUPABASE_TABLE=materials
   SECRET_KEY=change-this-secret-key-before-deployment
   ```
6. รันเว็บ: `python app.py`
7. เปิด `http://127.0.0.1:5000`

หากไม่มี `SUPABASE_URL` และ `SUPABASE_KEY` โปรแกรมจะใช้ SQLite local (`materials.db`) แบบอัตโนมัติ

## ฟีเจอร์
- ค้นหาจากรหัส/ชื่อวัสดุ, standard และค่าทางเคมีบางรายการ
- กรองตามมาตรฐานและประเภทวัสดุ
- เพิ่มและลบข้อมูลวัสดุผ่านหน้าเว็บ
- หน้ารายละเอียดวัสดุและคุณสมบัติเชิงกล
- API อ่านข้อมูล: `GET /api/materials?q=SA%20GRADE%20C`
- รองรับฐานข้อมูลหลักจาก Supabase พร้อม fallback สำหรับ SQLite local

## โครงสร้าง Supabase ที่ควรมี
ให้ออกแบบตาราง `materials` ให้มีคอลัมน์ต่อไปนี้ (หรือเทียบเท่า):
```sql
CREATE TABLE materials (
    id SERIAL PRIMARY KEY,
    material_code TEXT UNIQUE NOT NULL,
    material_name TEXT NOT NULL,
    standard TEXT,
    material_type TEXT,
    description TEXT,
    carbon TEXT,
    silicon TEXT,
    manganese TEXT,
    chromium TEXT,
    nickel TEXT,
    molybdenum TEXT,
    phosphorus TEXT,
    sulfur TEXT,
    tensile_strength TEXT,
    yield_strength TEXT,
    elongation TEXT,
    hardness TEXT,
    source_note TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);
```

## ข้อควรระวัง
- หากค่า `SUPABASE_URL` และ `SUPABASE_KEY` ถูกตั้งค่า โปรแกรมจะใช้ Supabase ทันที จึงควรทำ migration/schema ให้ตรงกันก่อนใช้งานจริง
- ข้อมูลเริ่มต้นใน SQLite เป็นข้อมูลตัวอย่างเพื่อทดสอบโปรแกรม ไม่ใช่การรับรองวัสดุ
- ควรตรวจสอบค่าจากมาตรฐานฉบับที่ตรงกับงานจริง, ข้อกำหนด ASME/ASTM ที่ใช้ และ MTC ก่อนใช้งานทางวิศวกรรม
- ก่อนใช้งานจริง ควรเพิ่ม login/roles, CSRF protection, validation, backup, audit log และปิด Flask debug mode
- สำหรับหลายผู้ใช้หรือระบบ production ควรตั้งค่า RLS, policies และ migration tool ที่เหมาะสมกับ Supabase
