# SpotPlayer (`mod_spotplayer`)

An activity module that connects a Moodle course to a course protected by
[SpotPlayer](https://spotplayer.ir), so every student gets their own SpotPlayer licence with a
personal watermark, without leaving Moodle.

## Features

- Add a *SpotPlayer* activity to any course and link it to a course in your SpotPlayer panel.
- Students request their licence from the activity page and get a licence key for the SpotPlayer apps
  (Windows, macOS, Linux, Android, iOS) and, optionally, watch in the SpotPlayer web player on the same page.
- One licence per student and SpotPlayer course: a student never gets a second licence for the same
  SpotPlayer course, even if it is used in several activities or courses.
- The watermark shows the student's email address (default), mobile phone or phone number, chosen in
  each activity. The licence name is built from the student's profile with a template set by the
  administrator.
- Per-activity access limit: which items of the SpotPlayer course the licence can open.
- Teachers see which students have a licence; administrators see all licences on the site. Every licence
  links to its page in the SpotPlayer panel.
- Backup, restore and duplication of activities. The activity settings are copied; licences are not, as
  they belong to the student and the SpotPlayer course, so students keep the licence they already have.
- English and Persian interface with right-to-left support.

## Requirements

- Moodle 4.5 or later (tested up to 5.3)
- PHP 8.1 or later (as required by your Moodle version)
- A SpotPlayer account with at least one course, and its API key
- Outgoing HTTPS from the Moodle server to `panel.spotplayer.ir` and `app.spotplayer.ir`
  (or your SpotPlayer rebranding domain)
- Students' browsers load JavaScript from `app.spotplayer.ir` (or your rebranding domain) on the activity
  page: the list of SpotPlayer apps and the SpotPlayer web player, as documented by SpotPlayer
- Moodle cron running, for creating licences in bulk and for sending a changed access limit to existing
  licences

## Installation

### From the Moodle plugins directory (recommended)

1. As an administrator go to *Site administration → Plugins → Install plugins*.
2. Search for **SpotPlayer** and choose *Install now*, or upload the ZIP file downloaded from
   [marketplace.moodle.com/plugins/mod_spotplayer](https://marketplace.moodle.com/plugins/mod_spotplayer).
3. Follow the on-screen instructions to complete the installation.

### Manual installation from a ZIP file

1. Download the latest release ZIP from the
   [Releases](https://github.com/imanirad73/moodle-mod_spotplayer/releases) page.
2. Upload it in *Site administration → Plugins → Install plugins*, or extract it into
   `<moodle dirroot>/mod/spotplayer` (for Moodle 5.1 and later: `<moodle dirroot>/public/mod/spotplayer`).
3. Log in as an administrator and visit *Site administration → Notifications* to finish the installation.

### Installation with Git

```bash
cd <moodle dirroot>          # add /public for Moodle 5.1+
git clone https://github.com/imanirad73/moodle-mod_spotplayer.git mod/spotplayer
```
Then visit *Site administration → Notifications*.

## Configuration

*Site administration → Plugins → Activity modules → SpotPlayer → Settings*

| Setting | Description |
|---|---|
| API key | The API key from the dashboard of your SpotPlayer panel. SpotPlayer issues a new key when the panel password changes or the key is renewed; update the setting when that happens. |
| Rebranding domain | Only if the SpotPlayer rebranding service is active: your domain, for example `app.example.com`. |
| Test licences | Create SpotPlayer test licences instead of real ones. Each test licence replaces the previous one, and SpotPlayer deletes them after a week. Turn it off before students use the activity. |
| Licence name | Template for the licence name shown in the SpotPlayer panel. Default: `{firstname} {lastname}`. |

Placeholders for the licence name: `{firstname}`, `{lastname}`, `{fullname}`, `{email}`, `{username}`,
`{idnumber}`, `{phone1}`, `{phone2}` and `{profile_field_SHORTNAME}` for a custom profile field.

The watermark and, optionally, the device limits are set in each activity (see *Usage*). Other licence
settings (offline days, watermark position and style), and the device limits when an activity does not
set them, come from the default licence settings of your SpotPlayer panel.

## Usage

**Teacher**

1. In the SpotPlayer panel, open *Courses* and copy the ID of the course with the *Copy ID* button.
2. In Moodle, add a *SpotPlayer* activity to the course and paste the ID into *SpotPlayer course ID*.
3. Choose the *Watermark*: the profile field shown on the student's videos.
4. Optionally set the *Access limit* (default `0-`, all content) and whether to show the web player.
5. Optionally set the *Device limits*: how many devices, in total and per platform (Windows, macOS,
   Linux, Android, iOS, web player), each student can activate the licence on. Without them, the
   defaults of your SpotPlayer panel apply. If the web player is shown, allow at least one web player
   device, and set *All devices* high enough for the app and the browser together.

**Choosing the watermark.** The watermark lets you trace a leaked copy of a video to the student, so it
must be a value the student cannot fake. The value is fixed when the licence is created.

- *Email address* (default, recommended): Moodle identifies users by it, and by default a new email
  address only takes effect after the user confirms it.
- *Mobile phone* or *Phone*: recommended only if users cannot change the number freely, for example when
  your sign-in method identifies users by their mobile number, or when the field is locked in the
  authentication settings (*Site administration → Plugins → Authentication*, *Lock user fields*).
  Otherwise a user can enter a wrong number, or someone else's, before getting the licence.

Two licences of the same SpotPlayer course cannot have the same watermark text: the plugin refuses such a
request, as SpotPlayer would. If a student already has a licence for the SpotPlayer course from another activity,
that licence is shown, and the access limit, watermark and device settings of the second activity do not
change it.
Watermark and device settings apply to licences created after they are saved; to change an existing
licence, open it in the SpotPlayer panel.

**Student**

1. Open the activity and request the licence.
2. Copy the licence key into the SpotPlayer app, or watch in the web player if it is enabled.

**Licence list (teachers)**

Teachers see, below the activity, how many students have a licence and a list of the students with the
status of their licence, the watermark text and a link to the licence in the SpotPlayer panel. The list
can be downloaded (CSV, Excel and other formats). Teachers with *Manage SpotPlayer licences* can create
the licence of a student, try again after a failed attempt, or create the licences of all students who do
not have one yet; the bulk creation runs in the background and asks for confirmation first, as every
licence uses credit of your SpotPlayer account. Teachers never see licence keys.

When the *Access limit* of an activity is changed, the licences issued by that activity are updated in
SpotPlayer in the background.

**Site licence list (administrators)**

*Site administration → Plugins → Activity modules → SpotPlayer → SpotPlayer licences* lists all licences
of the site with their course and activity, whether the user is still enrolled, and a link to the
SpotPlayer panel. Licences of deleted users stay listed. Use *Show only licences that may need attention*
to find licences you may want to change or disable in the panel: their user is deleted or no longer
enrolled, or they are no longer linked to an activity (deleted activity or course, or imported).

*Import an existing licence*, on the same page, records a licence that already exists in your
SpotPlayer account (for example one created in the panel or by another website) as the licence of a
user, so that it is shown to them in Moodle. Enter the user, the SpotPlayer licence ID and the SpotPlayer
course ID; the licence key is read from SpotPlayer.

## Changing or revoking licences

Unenrolling a student, deleting the activity or deleting the course **does not change the student's
SpotPlayer licence**. SpotPlayer offers no way to revoke a licence through its API, so the licence keeps
working in the SpotPlayer apps. To change or disable a licence, open it in the SpotPlayer panel with the
link shown next to it in the licence list of the activity or in
*Site administration → Plugins → Activity modules → SpotPlayer → SpotPlayer licences*.
The link opens `https://panel.spotplayer.ir/license/edit/<licence ID>` and requires a login to the
SpotPlayer panel.

**When SpotPlayer does not answer clearly**

If a licence request times out or SpotPlayer's answer cannot be read, SpotPlayer may still have created
(and charged) the licence. Such a licence is marked *Unknown*: the student cannot request it again and is
asked to contact the teacher. Check the SpotPlayer panel: if the licence exists, record it with *Import an
existing licence*; if not, a teacher with *Manage SpotPlayer licences* can use *Try again anyway*. A clear
refusal by SpotPlayer (for example not enough credit) can be retried by the student.

**Who can choose the SpotPlayer course**

Any teacher who can add the activity can enter the ID of any course of your SpotPlayer account, and teachers
who can enrol users can then have licences created for that course. Give these permissions only to people
you trust with your SpotPlayer courses and credit. Once an activity has issued licences, its SpotPlayer
course can no longer be changed.

## Capabilities

| Capability | Description | Default roles |
|---|---|---|
| `mod/spotplayer:addinstance` | Add a SpotPlayer activity | Editing teacher, Manager |
| `mod/spotplayer:view` | Open the activity | Student, Teacher, Editing teacher, Manager |
| `mod/spotplayer:getlicense` | Request a licence for oneself (uses SpotPlayer account credit) | Student |
| `mod/spotplayer:viewlicenses` | See the licences of other users in the activity | Teacher, Editing teacher, Manager |
| `mod/spotplayer:managelicenses` | Issue licences for other users and retry failed ones | Editing teacher, Manager |

## Privacy

The plugin stores, for each licence: the user, the SpotPlayer course ID, the licence ID, key and download
path, the licence name, the watermark text, whether it is a test licence, its status, the last error
returned by SpotPlayer, and when it was created and changed. To create a licence it sends the licence
name, the watermark text and the SpotPlayer course ID to SpotPlayer (spotplayer.ir). When a student opens
the web player, the SpotPlayer cookie of their browser is sent to `app.spotplayer.ir` to renew it.
It implements the Moodle Privacy API, so data stored in Moodle can be exported and deleted through the
standard data-privacy tools. Data held by SpotPlayer must be removed in the SpotPlayer panel.

## Languages

English and Persian (فارسی) are included, with full right-to-left support.
Further translations are welcome via [AMOS](https://lang.moodle.org/).

## Upgrading

Replace the plugin folder with the new version (or `git pull`) and visit
*Site administration → Notifications*. See [CHANGES.md](CHANGES.md) for what changed.

## Uninstalling

*Site administration → Plugins → Plugins overview → Uninstall*. All SpotPlayer activities and the
licence records stored in Moodle are deleted. Licences in your SpotPlayer account are not changed.

## Support and bug reports

Please report bugs and request features in the
[issue tracker](https://github.com/imanirad73/moodle-mod_spotplayer/issues).
For security issues, do not open a public issue — email airid73@gmail.com instead.

This plugin is not developed by SpotPlayer. For questions about your SpotPlayer account, courses
or apps, contact SpotPlayer support. The SpotPlayer name and logo, used as the activity icon with
SpotPlayer's permission, belong to SpotPlayer.

## Moodle release support

| Plugin version | Moodle versions |
|---|---|
| 1.0 | 4.5 – 5.3 |

## Author

Ali Imanirad — [imanirad.ir](https://imanirad.ir)

## License

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See [LICENSE](LICENSE).

© 2026 Ali Imanirad

## راهنمای فارسی

<div dir="rtl">

### معرفی

این افزونه یک فعالیت به Moodle اضافه می‌کند که درس Moodle را به یک دوره محافظت‌شده در
[اسپات‌پلیر](https://spotplayer.ir) متصل می‌کند. هر دانشجو یک لایسنس اختصاصی با واترمارک شخصی دریافت
می‌کند، بدون این که از Moodle خارج شود.

### امکانات

- افزودن فعالیت *اسپات‌پلیر* به درس و اتصال آن به یک دوره در پنل اسپات‌پلیر.
- دریافت لایسنس توسط دانشجو از صفحه فعالیت، نمایش کلید لایسنس برای برنامه‌های اسپات‌پلیر و در صورت فعال بودن، پخش‌کننده وب در همان صفحه.
- برای هر دانشجو و هر دوره اسپات‌پلیر فقط یک لایسنس، حتی اگر دوره در چند فعالیت یا درس استفاده شده باشد.
- نمایش آدرس ایمیل (پیش‌فرض)، تلفن همراه یا تلفن دانشجو به عنوان واترمارک، به انتخاب استاد در هر فعالیت. نام لایسنس با قالبی که مدیر تعیین می‌کند از پروفایل دانشجو ساخته می‌شود.
- حد دسترسی برای هر فعالیت: کدام محتواهای دوره اسپات‌پلیر با لایسنس باز می‌شوند.
- فهرست لایسنس‌ها برای استاد و مدیر سایت، با لینک هر لایسنس به صفحه آن در پنل اسپات‌پلیر.
- پشتیبان‌گیری، بازیابی و کپی فعالیت. تنظیمات فعالیت کپی می‌شود ولی لایسنس‌ها نه، چون متعلق به دانشجو و دوره اسپات‌پلیر هستند؛ پس دانشجو همان لایسنس قبلی خود را دارد.
- رابط انگلیسی و فارسی با پشتیبانی کامل از راست‌به‌چپ.

### پیش‌نیازها

- Moodle نسخه ۴.۵ یا بالاتر (آزمایش‌شده تا ۵.۳)
- PHP نسخه ۸.۱ یا بالاتر (طبق نیاز نسخه Moodle شما)
- حساب اسپات‌پلیر با دست‌کم یک دوره و کلید API آن
- دسترسی HTTPS خروجی از سرور Moodle به `panel.spotplayer.ir` و `app.spotplayer.ir` (یا دامنه ریبرندینگ شما)
- مرورگر دانشجو در صفحه فعالیت، جاوااسکریپت را از `app.spotplayer.ir` (یا دامنه ریبرندینگ شما) بارگذاری می‌کند: فهرست برنامه‌های اسپات‌پلیر و پخش‌کننده وب، طبق مستندات اسپات‌پلیر
- اجرای cron مودل، برای ساخت گروهی لایسنس و ارسال حد دسترسی تغییرکرده به لایسنس‌های موجود

### نصب

**از مخزن افزونه‌های Moodle (پیشنهادی):**

1. با حساب مدیر سایت به *مدیریت سایت ← افزونه‌ها ← نصب افزونه‌ها* بروید.
2. عبارت **SpotPlayer** را جستجو کنید و «نصب» را بزنید، یا فایل ZIP دریافت‌شده از
   [marketplace.moodle.com/plugins/mod_spotplayer](https://marketplace.moodle.com/plugins/mod_spotplayer) را بارگذاری کنید.
3. مراحل نصب را تا پایان دنبال کنید.

**نصب دستی از فایل ZIP:**

1. فایل ZIP آخرین نسخه را از صفحه [Releases](https://github.com/imanirad73/moodle-mod_spotplayer/releases) دریافت کنید.
2. با حساب مدیر سایت به *مدیریت سایت ← افزونه‌ها ← نصب افزونه‌ها* بروید و فایل ZIP را بارگذاری کنید
   (یا آن را در مسیر `mod/spotplayer` از پوشه Moodle استخراج کنید؛ در Moodle ۵.۱ به بعد `public/mod/spotplayer`
   و سپس به *مدیریت سایت ← اعلان‌ها* بروید).
3. مراحل نصب را تا پایان دنبال کنید.

### تنظیمات

*مدیریت سایت ← افزونه‌ها ← فعالیت‌ها ← اسپات‌پلیر ← تنظیمات*

- **کلید API:** از داشبورد پنل اسپات‌پلیر. با تغییر کلمه عبور پنل یا تمدید کلید، کلید جدید را اینجا وارد کنید.
- **دامنه ریبرندینگ:** فقط در صورت فعال بودن سرویس ریبرندینگ، مثلاً `app.example.com`.
- **لایسنس‌های تستی:** فقط برای آزمایش؛ هر لایسنس تستی جایگزین قبلی می‌شود و پس از یک هفته حذف می‌شود. پیش از استفاده دانشجویان غیرفعال کنید.
- **نام لایسنس:** قالبی با متغیرهای `{firstname}`، `{lastname}`، `{fullname}`، `{email}`، `{username}`، `{idnumber}`، `{phone1}`، `{phone2}` و `{profile_field_SHORTNAME}`.

### واترمارک

واترمارک در تنظیمات هر فعالیت انتخاب می‌شود و هنگام ساخت لایسنس ثابت می‌ماند. چون هدف آن ردیابی نسخه منتشرشده است، باید مقداری باشد که دانشجو نتواند آن را جعل کند:

- **آدرس ایمیل** (پیش‌فرض و توصیه‌شده): مودل کاربران را با آن شناسایی می‌کند و به طور پیش‌فرض ایمیل جدید فقط پس از تأیید کاربر اعمال می‌شود.
- **تلفن همراه** یا **تلفن**: فقط وقتی توصیه می‌شود که کاربر نتواند شماره را آزادانه تغییر دهد؛ برای مثال وقتی روش ورود سایت کاربران را با شماره موبایل شناسایی می‌کند، یا آن فیلد در *مدیریت سایت ← افزونه‌ها ← احراز هویت* (قفل کردن فیلدهای کاربر) قفل شده است. در غیر این صورت کاربر می‌تواند پیش از دریافت لایسنس، شماره اشتباه یا شماره شخص دیگری را وارد کند.

اگر دانشجو از فعالیت دیگری برای همان دوره اسپات‌پلیر لایسنس داشته باشد، همان لایسنس نمایش داده می‌شود و تنظیمات واترمارک و دستگاه فعالیت دوم آن را تغییر نمی‌دهد. این تنظیمات روی لایسنس‌هایی اعمال می‌شوند که پس از ذخیره ساخته می‌شوند؛ برای تغییر لایسنس موجود، آن را در پنل اسپات‌پلیر باز کنید.

### دستگاه‌ها

در تنظیمات هر فعالیت می‌توانید تعیین کنید هر دانشجو لایسنس را روی چند دستگاه فعال کند: سقف کل و سقف هر سیستم‌عامل (ویندوز، مک، لینوکس، اندروید، آی‌اواس و پخش‌کننده وب). اگر تعیین نشود، پیش‌فرض پنل اسپات‌پلیر اعمال می‌شود. اگر پخش‌کننده وب نمایش داده می‌شود، دست‌کم یک دستگاه وب مجاز کنید و «همه دستگاه‌ها» را آن‌قدر بگذارید که برنامه و مرورگر هر دو جا شوند.

سایر تنظیمات لایسنس (روزهای پخش آفلاین، مکان و ظاهر واترمارک، و محدودیت دستگاه وقتی فعالیت آن را تعیین نکرده) از تنظیمات پیش‌فرض لایسنس در پنل اسپات‌پلیر گرفته می‌شود.

### فهرست لایسنس‌ها

استاد زیر فعالیت، تعداد دانشجویان دارای لایسنس و فهرست دانشجویان را با وضعیت لایسنس، متن واترمارک و لینک لایسنس در پنل اسپات‌پلیر می‌بیند و می‌تواند آن را دانلود کند (CSV، اکسل و قالب‌های دیگر). استادی که اجازه «مدیریت لایسنس‌ها» را دارد، می‌تواند برای دانشجو لایسنس بسازد یا پس از خطا دوباره تلاش کند، یا برای همه دانشجویان بدون لایسنس یکجا لایسنس بسازد؛ ساخت گروهی در پس‌زمینه انجام می‌شود و چون هر لایسنس از اعتبار حساب اسپات‌پلیر کم می‌کند، ابتدا تأیید می‌خواهد. کلید لایسنس هرگز به استاد نمایش داده نمی‌شود. با تغییر «حد دسترسی» یک فعالیت، لایسنس‌هایی که آن فعالیت صادر کرده در پس‌زمینه در اسپات‌پلیر به‌روز می‌شوند.

مدیر سایت در *مدیریت سایت ← افزونه‌ها ← فعالیت‌ها ← اسپات‌پلیر ← لایسنس‌های اسپات‌پلیر* همه لایسنس‌های سایت را با درس و فعالیت، وضعیت ثبت‌نام کاربر و لینک پنل اسپات‌پلیر می‌بیند. لایسنس کاربران حذف‌شده هم در فهرست می‌ماند. با گزینه «فقط لایسنس‌هایی که ممکن است نیاز به رسیدگی داشته باشند» لایسنس‌هایی را پیدا کنید که کاربرشان حذف شده یا دیگر ثبت‌نام ندارد، یا دیگر به فعالیتی وصل نیستند (فعالیت یا درس حذف شده، یا وارد شده‌اند)، تا در صورت نیاز آن‌ها را در پنل تغییر دهید یا غیرفعال کنید.

**وقتی اسپات‌پلیر پاسخ روشنی نمی‌دهد:** اگر درخواست لایسنس با قطع ارتباط یا پاسخ نامعتبر تمام شود، ممکن است اسپات‌پلیر لایسنس را ساخته (و هزینه‌اش را کم کرده) باشد. چنین لایسنسی «نامعلوم» علامت می‌خورد؛ دانشجو نمی‌تواند دوباره درخواست دهد و از او خواسته می‌شود با استاد تماس بگیرد. پنل اسپات‌پلیر را بررسی کنید: اگر لایسنس وجود دارد، آن را با «وارد کردن لایسنس موجود» ثبت کنید؛ وگرنه استادی که اجازه مدیریت لایسنس‌ها را دارد می‌تواند «با این حال دوباره تلاش کن» را بزند. رد صریح از طرف اسپات‌پلیر (مثلاً کمبود اعتبار) را خود دانشجو می‌تواند دوباره امتحان کند.

**چه کسی دوره اسپات‌پلیر را انتخاب می‌کند:** هر استادی که بتواند این فعالیت را اضافه کند، می‌تواند شناسه هر دوره‌ای از حساب اسپات‌پلیر شما را وارد کند، و استادانی که می‌توانند کاربر ثبت‌نام کنند، می‌توانند برای آن دوره لایسنس بسازند. این دسترسی‌ها را فقط به افراد مورد اعتماد بدهید. پس از این که فعالیت لایسنس صادر کرد، دوره اسپات‌پلیر آن دیگر قابل تغییر نیست.

با «وارد کردن لایسنس موجود» در همان صفحه، می‌توانید لایسنسی را که از قبل در حساب اسپات‌پلیر شما وجود دارد (مثلاً ساخته‌شده در پنل یا یک وب‌سایت دیگر) با وارد کردن کاربر، شناسه لایسنس و شناسه دوره اسپات‌پلیر، به عنوان لایسنس آن کاربر ثبت کنید تا در مودل به او نمایش داده شود.

### تغییر یا لغو لایسنس‌ها

لغو ثبت‌نام دانشجو، حذف فعالیت یا حذف درس، **لایسنس اسپات‌پلیر دانشجو را تغییر نمی‌دهد**؛ اسپات‌پلیر امکانی
برای لغو لایسنس از طریق API ندارد و لایسنس در برنامه‌های اسپات‌پلیر همچنان کار می‌کند. برای تغییر یا غیرفعال
کردن لایسنس، آن را با لینکی که کنارش در فهرست لایسنس‌های فعالیت یا در
*مدیریت سایت ← افزونه‌ها ← فعالیت‌ها ← اسپات‌پلیر ← لایسنس‌های اسپات‌پلیر* نمایش داده می‌شود، در پنل اسپات‌پلیر
باز کنید. این لینک به ورود به پنل اسپات‌پلیر نیاز دارد.

### پشتیبانی

مشکلات و پیشنهادها را در [بخش Issues](https://github.com/imanirad73/moodle-mod_spotplayer/issues) ثبت کنید.
برای گزارش مشکلات امنیتی، به‌جای ثبت عمومی، به airid73@gmail.com ایمیل بزنید.
این افزونه توسط اسپات‌پلیر توسعه داده نشده است؛ برای پرسش درباره حساب، دوره‌ها یا برنامه‌های اسپات‌پلیر با پشتیبانی اسپات‌پلیر تماس بگیرید. نام و لوگوی اسپات‌پلیر که با اجازه اسپات‌پلیر به عنوان آیکون فعالیت استفاده شده، متعلق به اسپات‌پلیر است.

</div>
