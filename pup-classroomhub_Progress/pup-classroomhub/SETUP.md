# PUP ClassroomHub – Setup

## 1. Supabase
1. Gumawa ng project sa https://supabase.com
2. Project Settings → Database → **Connection string** → piliin ang **Session pooler** (port 5432).
3. Ilagay ang values sa `.env`: `DB_HOST`, `DB_USERNAME` (`postgres.<project-ref>`), `DB_PASSWORD`.
   (Huwag gamitin ang "Transaction pooler" port 6543 — hindi compatible sa Laravel migrations.)

## 2. Requirements sa computer
PHP 8.2+ na naka-enable ang `pdo_pgsql` (sa `php.ini`: tanggalin ang `;` sa `extension=pdo_pgsql`), Composer.

## 3. Run
```
php artisan migrate
php artisan schedule:import   # isang beses lang sa simula (buburahin nito ang cancellations kapag inulit)
php artisan user:create admin@pup.edu.ph "Admin Name" --role=admin
php artisan serve
```
Buksan ang http://127.0.0.1:8000

## Accounts
- **Admin** (isa lang kayo ang gagawa, sa terminal):
  `php artisan user:create admin@pup.edu.ph "Admin Name" --role=admin`
- **Section accounts** (BSIT 3-1, BSENT 2-2, etc.): ginagawa na ng admin sa website → **Accounts** page.
  Doon makikita kung aling section ang may account at wala pa, pwede magdagdag ng bagong section, gumawa ng account, at mag-reset ng password.

| Account | Nakikita / kaya gawin |
|---|---|
| Section (hal. BSIT 3-1) | Room availability, mag-borrow ng available na room, mag-cancel/restore ng klase **ng sarili lang nilang section**, at makita ang status ng borrow requests nila |
| Admin | Lahat ng nasa itaas para sa kahit anong section, plus: approve/reject ng requests, Accounts, Rooms (restrictions), Edit schedule |

## Paano gumagana
- **Semester schedule** (`database/data/schedule.txt`) = permanent weekly. I-edit at i-run ulit ang `php artisan schedule:import` para palitan lahat (buburahin din nito ang mga cancellation).
- **Availability**: Occupied = may regular class; Reserved = approved na hiram o restricted ang room; Available = wala sa dalawa.
- **Cancel**: naka-save bilang override sa isang petsa lang; hindi nabubura ang schedule.
- **Borrow**: ginagawa mismo sa Room availability page. Pending hanggang i-approve ng admin; chine-check ulit bago i-approve.
- Hindi pa naka-schedule (kulang ang room sa PDF): BSENT 4-2 ENTR 401 (room TBA) at mga "online" na meeting.

## Deploy
Ilagay ang parehong `.env` values sa host, `APP_ENV=production`, `APP_DEBUG=false`, tapos:
`composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan config:cache && php artisan route:cache`
