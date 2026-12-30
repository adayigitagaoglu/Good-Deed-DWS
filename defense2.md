# önceden var olanlar: 
mysql, www, .gitignore, database.sql ve docker-compose.yml



--- 
./www:/var/www/html/ (docker compose'da bu satır olduğu için www klasörümdeki her şey otomatik olarak docker'daki web sunucusuna gidiyor)
--- 

# www klasörüne eklemeler: 

# db.php
php'yi mysql'e bağlıyor

# header.php
en üst yeşil menü çubuğunu oluşturur

# organizations.php
organizasyonları listeler + yenilerini ekleme formunu çalıştırır

# style.css
sayfa düzeni

---

# index.php eklemeler:
görevleri listeler + yeni görev ekleme formunu çalıştırır


---

available tasks kısmında 4 tane database.sql ile eklediğimiz (INSERT INTO [tasks/organizations etc]) görevleri görebiliyoruz. yenileri formdan eklenebiliyor. 

* silme --> get yerine POST kullanarak yanlış verilerin silinmesini engelledik + prepare() ve execute() kullanarak sql injection'u engelledik.

- bir organizasyonu sildiğimizde ona bağlı bütün veriler silinir (ON DELETE CASCADE)


---
# defense checklist:
- arayüz --> css dosyası. tasks/organizations sekmeleri

- veritabanından veri okuma --> (READ/SELECT) zaten var olan görevlerin good_deed veritabanından çekildiğini göster

- veritabanına veri yazma --> (WRITE/INSERT) formdan veri ekleyip php'ye geç veritabanını yenile ve oraya eklendiğini göster

- kod incelemesi --> 
db.php (mysqli değil pdo kullandık ve docker ağı üzerinden host=database ile bağlandık)
---
Inside the PHP container, localhost refers to the container itself, not MySQL. Since MySQL runs in a separate container with the hostname database, we use database to connect over the Docker network

PDO supports multiple database drivers, is object-oriented, and allows readable named placeholders like :description. The try/catch block catches connection errors, logs the real technical error safely with error_log(), and shows a generic message so the app doesn't crash or expose sensitive info
---
index.php (INSERT veriyi doğrudan sqle yapıştırmıyor sql injection (!!!) önlemek için prepare() ve execute() (prepared statements) kullandık)
---
Prepared statements prevent SQL injection by separating the SQL query structure (prepare) from the user data (execute), so user input is never executed as an SQL command
---

# e(...) prevents XSS (Cross-Site Scripting) attacks. If someone submits HTML or JavaScript like <script>, htmlspecialchars() escapes the characters so the browser displays it as plain text instead of running it

---
After inserting data with POST, we redirect to a GET request so that refreshing the page doesn't resubmit the form and create duplicate records 

---
# CRUD (create read delete hazır)

---
Because the database is normalized, the task table only stores the fk_project ID, not the project or organization names. We use INNER JOIN to connect task, project, and organization via their foreign keys so we can display the actual names instead of just ID numbers
---



# TO-DO
* volunteer-organization vs login (şu an admin pov görünüyor) eklenecek
* project map eklenecek 
* search, sort ve filter eklenecek

