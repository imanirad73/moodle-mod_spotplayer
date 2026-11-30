<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Persian strings for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesslimit'] = 'حد دسترسی';
$string['accesslimit_help'] = 'محتواهایی از دوره اسپات‌پلیر که لایسنس می‌تواند باز کند، بر اساس شماره‌هایی که در صفحه دوره در پنل اسپات‌پلیر نمایش داده می‌شود. نمونه‌ها: <code>0-</code> همه محتوا، <code>1-5</code> محتوای ۱ تا ۵، <code>1,4-6,10-</code> محتوای ۱، ۴ تا ۶ و از ۱۰ به بعد. اگر دانشجو محتوایی خارج از این حد را باز کند، اسپات‌پلیر او را به لینک پشتیبانی تعیین‌شده برای دوره در پنل هدایت می‌کند.

با تغییر حد دسترسی، لایسنس‌هایی که این فعالیت صادر کرده در پس‌زمینه و ظرف چند دقیقه به‌روز می‌شوند.';
$string['activitydeleted'] = 'فعالیت حذف شده';
$string['apiheading'] = 'حساب اسپات‌پلیر';
$string['apikey'] = 'کلید API';
$string['apikey_desc'] = 'کلید API که در داشبورد پنل اسپات‌پلیر نمایش داده می‌شود. با تغییر کلمه عبور پنل یا تمدید کلید، اسپات‌پلیر کلید جدیدی صادر می‌کند؛ در این صورت این تنظیم را به‌روز کنید.';
$string['app_comingsoon'] = 'به زودی';
$string['app_download'] = '۱. دانلود و نصب برنامه اسپات‌پلیر';
$string['app_heading'] = 'مشاهده در برنامه اسپات‌پلیر';
$string['app_intro'] = 'برنامه اسپات‌پلیر را برای دستگاه خود نصب کنید. آن را باز کنید، افزودن دوره جدید را انتخاب کنید، کلید لایسنس زیر را وارد کنید، محل ذخیره ویدیوها را انتخاب و تأیید کنید.';
$string['bulkissue'] = 'ساخت لایسنس برای همه دانشجویان بدون لایسنس';
$string['bulkissue_confirm'] = 'برای {$a} دانشجویی که هنوز لایسنس ندارند لایسنس اسپات‌پلیر ساخته شود؟ هر لایسنس از اعتبار حساب اسپات‌پلیر شما کم می‌کند. لایسنس‌ها در پس‌زمینه و ظرف چند دقیقه ساخته می‌شوند؛ دانشجویانی که فیلد واترمارک در پروفایلشان خالی است رد می‌شوند.';
$string['bulkissue_queued'] = 'لایسنس‌ها در پس‌زمینه و ظرف چند دقیقه ساخته می‌شوند. برای دیدن پیشرفت، این صفحه را دوباره بارگذاری کنید.';
$string['bulkissue_running'] = 'لایسنس دانشجویان بدون لایسنس در پس‌زمینه در حال ساخت است.';
$string['cannotgetlicense'] = 'شما امکان دریافت لایسنس در این فعالیت را ندارید.';
$string['copylicensekey'] = 'کپی کلید لایسنس';
$string['createlicense'] = 'ساخت لایسنس';
$string['devall'] = 'همه دستگاه‌ها';
$string['devandroid'] = 'اندروید';
$string['devicelimits'] = 'تعیین محدودیت دستگاه';
$string['devicelimits_help'] = 'هر دانشجو لایسنس خود را روی چند دستگاه می‌تواند فعال کند. اگر تعیین نشود، تنظیمات پیش‌فرض لایسنس در پنل اسپات‌پلیر اعمال می‌شود.

*همه دستگاه‌ها* سقف کل است و بر محدودیت هر سیستم‌عامل اولویت دارد. برای مثال با همه دستگاه‌ها ۲، ویندوز ۱ و پخش‌کننده وب ۱، دانشجو می‌تواند از یک رایانه ویندوزی و یک مرورگر استفاده کند.

برنامه لینوکس و پخش‌کننده وب امکان جلوگیری از ضبط صفحه را ندارند. این محدودیت‌ها روی لایسنس‌هایی اعمال می‌شود که پس از تغییر ساخته می‌شوند؛ لایسنس‌های موجود را در پنل اسپات‌پلیر ویرایش کنید.';
$string['devicesheading'] = 'دستگاه‌ها';
$string['devios'] = 'آی‌اواس';
$string['devlinux'] = 'لینوکس';
$string['devmacos'] = 'مک';
$string['devweb'] = 'پخش‌کننده وب';
$string['devwindows'] = 'ویندوز';
$string['domain'] = 'دامنه ریبرندینگ';
$string['domain_desc'] = 'فقط اگر سرویس ریبرندینگ اسپات‌پلیر برای حساب شما فعال است: دامنه‌ای که در آن تنظیم کرده‌اید، برای مثال <code>app.example.com</code>. برای استفاده از دامنه خود اسپات‌پلیر خالی بگذارید.';
$string['enrolledincourse'] = 'ثبت‌نام';
$string['error_accesslimit'] = 'اعداد و بازه‌ها را با کاما جدا کنید، برای مثال 0- یا 1,4-6,10-.';
$string['error_api'] = 'اسپات‌پلیر خطا برگرداند: {$a}';
$string['error_apiconnection'] = 'اتصال به اسپات‌پلیر برقرار نشد. لطفاً بعداً دوباره تلاش کنید.';
$string['error_apinotconfigured'] = 'کلید API اسپات‌پلیر تنظیم نشده است. از مدیر سایت بخواهید آن را در تنظیمات اسپات‌پلیر وارد کند.';
$string['error_apiresponse'] = 'اسپات‌پلیر پاسخ غیرمنتظره‌ای برگرداند. لطفاً بعداً دوباره تلاش کنید. اگر این خطا تکرار شد، کلید API را در تنظیمات اسپات‌پلیر بررسی کنید.';
$string['error_devicelimit'] = 'یک عدد صحیح از {$a->min} تا {$a->max} وارد کنید.';
$string['error_duplicatewatermark'] = 'لایسنس شما ساخته نشد، چون متن واترمارک آن در لایسنس کاربر دیگری برای همین دوره اسپات‌پلیر استفاده شده است. لطفاً با مدیر سایت تماس بگیرید.';
$string['error_emptywatermark'] = 'لایسنس شما ساخته نشد، چون فیلدی از پروفایل که برای واترمارک ویدیو استفاده می‌شود خالی است. لطفاً پروفایل خود را تکمیل کنید یا با استاد درس تماس بگیرید.';
$string['error_importcourse'] = 'این لایسنس شامل دوره اسپات‌پلیری که وارد کردید نیست.';
$string['error_importexists'] = 'این کاربر از قبل برای این دوره اسپات‌پلیر لایسنس دارد.';
$string['error_importused'] = 'این لایسنس قبلاً برای کاربر دیگری ثبت شده است.';
$string['error_invalidlicenseid'] = 'شناسه لایسنس اسپات‌پلیر ۲۴ کاراکتر است و فقط شامل ارقام 0 تا 9 و حروف a تا f است.';
$string['error_locktimeout'] = 'لایسنس شما در پنجره دیگری در حال ساخت است. لطفاً کمی صبر کنید و این صفحه را دوباره بارگذاری کنید.';
$string['error_noteligible'] = 'این کاربر نمی‌تواند در این فعالیت لایسنس بگیرد: یا ثبت‌نام فعال در درس ندارد، یا اجازه دریافت لایسنس ندارد.';
$string['error_spcourseid'] = 'شناسه دوره اسپات‌پلیر ۲۴ کاراکتر است و فقط شامل ارقام 0 تا 9 و حروف a تا f است. آن را با دکمه «کپی شناسه» در صفحه دوره‌های پنل اسپات‌پلیر کپی کنید.';
$string['error_updateaccesslimit'] = '{$a} لایسنس در اسپات‌پلیر به‌روز نشد. به‌روزرسانی بعداً دوباره انجام می‌شود.';
$string['error_webdevice'] = 'پخش‌کننده وب در این فعالیت نمایش داده می‌شود، پس دست‌کم یک دستگاه برای پخش‌کننده وب مجاز کنید.';
$string['eventcoursemoduleinstancelistviewed'] = 'فهرست فعالیت‌های اسپات‌پلیر مشاهده شد';
$string['eventcoursemoduleviewed'] = 'فعالیت اسپات‌پلیر مشاهده شد';
$string['eventlicensecreated'] = 'لایسنس اسپات‌پلیر ساخته شد';
$string['filter_all'] = 'نمایش همه لایسنس‌ها';
$string['filter_notenrolled'] = 'فقط لایسنس‌های کاربرانی که دیگر ثبت‌نام ندارند';
$string['getlicense'] = 'دریافت لایسنس من';
$string['getlicense_intro'] = 'برای مشاهده این دوره به یک لایسنس اختصاصی اسپات‌پلیر نیاز دارید. {$a->field} شما ({$a->value}) به عنوان واترمارک روی ویدیوها نمایش داده می‌شود و همراه با نام شما به اسپات‌پلیر ارسال می‌شود.';
$string['getlicense_nowatermark'] = 'لایسنس ساخته نمی‌شود، چون فیلد «{$a}» در پروفایل شما خالی است. لطفاً پروفایل خود را تکمیل کنید یا با استاد درس تماس بگیرید.';
$string['import'] = 'وارد کردن لایسنس موجود';
$string['import_desc'] = 'لایسنسی را که از قبل در حساب اسپات‌پلیر شما وجود دارد (مثلاً ساخته‌شده در پنل اسپات‌پلیر یا یک وب‌سایت دیگر) به عنوان لایسنس یک کاربر ثبت کنید. کلید لایسنس از اسپات‌پلیر خوانده می‌شود و لایسنس جدیدی ساخته نمی‌شود. کاربر این لایسنس را در همه فعالیت‌های آن دوره اسپات‌پلیر می‌بیند.';
$string['importdone'] = 'لایسنس وارد شد.';
$string['licensecreated'] = 'لایسنس شما ساخته شد.';
$string['licensecreatedfor'] = 'لایسنس {$a} ساخته شد.';
$string['licensefailed'] = 'لایسنس شما ساخته نشد.';
$string['licenseheading'] = 'لایسنس‌های جدید';
$string['licenseheading_desc'] = 'قالب نام لایسنس که در پنل اسپات‌پلیر نمایش داده می‌شود. متغیرهای قابل استفاده: <code>{firstname}</code>، <code>{lastname}</code>، <code>{fullname}</code>، <code>{email}</code>، <code>{username}</code>، <code>{idnumber}</code>، <code>{phone1}</code>، <code>{phone2}</code> و <code>{profile_field_SHORTNAME}</code> برای فیلد سفارشی پروفایل. متن واترمارک در تنظیمات هر فعالیت انتخاب می‌شود.';
$string['licenseid'] = 'شناسه لایسنس اسپات‌پلیر';
$string['licensekey'] = '۲. کلید لایسنس';
$string['licensekeycopied'] = 'کلید لایسنس کپی شد.';
$string['licensepending'] = 'درخواست قبلی برای لایسنس شما کامل نشد. دوباره درخواست دهید.';
$string['licenses'] = 'لایسنس‌ها';
$string['licensestatus'] = 'لایسنس';
$string['licensetime'] = 'تاریخ ساخت';
$string['modulename'] = 'اسپات‌پلیر';
$string['modulename_help'] = 'فعالیت اسپات‌پلیر برای هر دانشجو یک لایسنس اختصاصی برای دوره‌ای که با اسپات‌پلیر (spotplayer.ir) محافظت شده صادر می‌کند. دانشجو کلید لایسنس را برای استفاده در برنامه‌های اسپات‌پلیر دریافت می‌کند و در صورت فعال بودن، می‌تواند دوره را در پخش‌کننده وب همین صفحه ببیند. روی ویدیوها واترمارکی با مشخصات دانشجو نمایش داده می‌شود.';
$string['modulenameplural'] = 'فعالیت‌های اسپات‌پلیر';
$string['nametemplate'] = 'نام لایسنس';
$string['nametemplate_desc'] = 'نام لایسنس در پنل اسپات‌پلیر. فقط به شما و برای جستجو نمایش داده می‌شود.';
$string['nolicenses_notenrolled'] = 'لایسنسی از کاربرانی که دیگر ثبت‌نام ندارند وجود ندارد.';
$string['nolicenses_site'] = 'هنوز هیچ لایسنسی ساخته نشده است.';
$string['nostudents'] = 'هنوز کسی نمی‌تواند در این فعالیت لایسنس بگیرد. دانشجویانی که در درس ثبت‌نام می‌کنند، همراه با وضعیت لایسنسشان اینجا نمایش داده می‌شوند.';
$string['openinpanel'] = 'باز کردن در پنل اسپات‌پلیر';
$string['panel'] = 'پنل اسپات‌پلیر';
$string['pluginadministration'] = 'مدیریت اسپات‌پلیر';
$string['pluginname'] = 'اسپات‌پلیر';
$string['privacy:metadata:spotplayer'] = 'برای ساخت لایسنس، افزونه اطلاعاتی از کاربر را به سرویس اسپات‌پلیر (spotplayer.ir) ارسال می‌کند.';
$string['privacy:metadata:spotplayer:course'] = 'دوره اسپات‌پلیری که لایسنس برای آن است.';
$string['privacy:metadata:spotplayer:name'] = 'نام لایسنس که از پروفایل کاربر ساخته می‌شود.';
$string['privacy:metadata:spotplayer:watermark'] = 'متن واترمارک نمایش‌داده‌شده روی ویدیوها که از پروفایل کاربر ساخته می‌شود، برای مثال شماره موبایل.';
$string['privacy:metadata:spotplayer_license'] = 'لایسنس‌های اسپات‌پلیر صادرشده برای کاربران.';
$string['privacy:metadata:spotplayer_license:lasterror'] = 'آخرین خطایی که اسپات‌پلیر هنگام ناموفق بودن ساخت لایسنس برگرداند.';
$string['privacy:metadata:spotplayer_license:licenseid'] = 'شناسه لایسنس اسپات‌پلیر.';
$string['privacy:metadata:spotplayer_license:licensekey'] = 'کلید لایسنس که در برنامه‌های اسپات‌پلیر استفاده می‌شود.';
$string['privacy:metadata:spotplayer_license:licenseurl'] = 'مسیر لایسنس روی سرور دانلود اسپات‌پلیر.';
$string['privacy:metadata:spotplayer_license:name'] = 'نام لایسنس ارسال‌شده به اسپات‌پلیر.';
$string['privacy:metadata:spotplayer_license:spcourseid'] = 'شناسه دوره اسپات‌پلیر.';
$string['privacy:metadata:spotplayer_license:status'] = 'این که لایسنس ساخته شده یا آخرین تلاش ناموفق بوده است.';
$string['privacy:metadata:spotplayer_license:test'] = 'این که لایسنس، لایسنس تستی اسپات‌پلیر است یا نه.';
$string['privacy:metadata:spotplayer_license:timecreated'] = 'زمان ساخت لایسنس.';
$string['privacy:metadata:spotplayer_license:timemodified'] = 'آخرین زمان تغییر رکورد لایسنس.';
$string['privacy:metadata:spotplayer_license:userid'] = 'کاربری که لایسنس متعلق به اوست.';
$string['privacy:metadata:spotplayer_license:watermark'] = 'متن واترمارک ارسال‌شده به اسپات‌پلیر.';
$string['revokeinfo'] = 'تغییر یا لغو لایسنس‌ها';
$string['revokeinfo_desc'] = 'لغو ثبت‌نام کاربر، حذف این فعالیت یا حذف درس، لایسنس اسپات‌پلیر کاربر را تغییر نمی‌دهد: اسپات‌پلیر امکانی برای لغو لایسنس از طریق API ارائه نمی‌کند و لایسنس در برنامه‌های اسپات‌پلیر همچنان کار می‌کند. برای تغییر یا غیرفعال کردن یک لایسنس، آن را با لینکی که در فهرست لایسنس‌ها نمایش داده می‌شود در پنل اسپات‌پلیر باز کنید.';
$string['revokeinfo_site_desc'] = 'لغو ثبت‌نام کاربر یا حذف درس، لایسنس اسپات‌پلیر کاربر را تغییر نمی‌دهد: اسپات‌پلیر امکانی برای لغو لایسنس از طریق API ارائه نمی‌کند و لایسنس در برنامه‌های اسپات‌پلیر همچنان کار می‌کند. برای تغییر یا غیرفعال کردن یک لایسنس، آن را با لینکی که در فهرست لایسنس‌ها نمایش داده می‌شود در پنل اسپات‌پلیر باز کنید.';
$string['settings'] = 'تنظیمات';
$string['sitelicenses'] = 'لایسنس‌های اسپات‌پلیر';
$string['spcourseid'] = 'شناسه دوره اسپات‌پلیر';
$string['spcourseid_help'] = 'شناسه دوره در پنل اسپات‌پلیر شما. در صفحه دوره‌های پنل، از دکمه «کپی شناسه» کنار دوره استفاده کنید. هر دانشجو برای این دوره اسپات‌پلیر فقط یک لایسنس دریافت می‌کند، حتی اگر دوره در چند فعالیت استفاده شده باشد.';
$string['spotplayer:addinstance'] = 'افزودن فعالیت اسپات‌پلیر جدید';
$string['spotplayer:getlicense'] = 'دریافت لایسنس اسپات‌پلیر';
$string['spotplayer:managelicenses'] = 'مدیریت لایسنس‌های اسپات‌پلیر کاربران دیگر';
$string['spotplayer:view'] = 'مشاهده فعالیت اسپات‌پلیر';
$string['spotplayer:viewlicenses'] = 'مشاهده لایسنس‌های اسپات‌پلیر کاربران دیگر';
$string['spotplayersettings'] = 'اسپات‌پلیر';
$string['status_failed'] = 'ناموفق';
$string['status_issued'] = 'صادر شده';
$string['status_none'] = 'هنوز لایسنس ندارد';
$string['status_pending'] = 'ناتمام';
$string['status_test'] = 'لایسنس تستی';
$string['summary_failed'] = 'ناموفق';
$string['summary_issued'] = 'لایسنس صادرشده';
$string['summary_none'] = 'بدون لایسنس';
$string['summary_students'] = 'دانشجویان';
$string['task_issuelicenses'] = 'ساخت لایسنس‌های اسپات‌پلیر یک فعالیت';
$string['task_updateaccesslimit'] = 'ارسال حد دسترسی یک فعالیت به لایسنس‌های اسپات‌پلیر آن';
$string['testlicense'] = 'این یک لایسنس تستی است و پس از یک هفته یا با ساخته شدن لایسنس تستی دیگر، از کار می‌افتد.';
$string['testmode'] = 'لایسنس‌های تستی';
$string['testmode_desc'] = 'به جای لایسنس واقعی، لایسنس تستی اسپات‌پلیر ساخته شود. هر لایسنس تستی جدید جایگزین لایسنس تستی قبلی حساب اسپات‌پلیر شما می‌شود و اسپات‌پلیر لایسنس‌های تستی را پس از یک هفته حذف می‌کند. فقط برای آزمایش افزونه استفاده کنید و پیش از شروع استفاده دانشجویان، آن را غیرفعال کنید.';
$string['tryagain'] = 'تلاش دوباره';
$string['watermarkfield'] = 'واترمارک';
$string['watermarkfield_email'] = 'آدرس ایمیل';
$string['watermarkfield_help'] = 'فیلدی از پروفایل که به عنوان واترمارک روی ویدیوهای دانشجو نمایش داده می‌شود تا در صورت انتشار، نسخه منتشرشده قابل ردیابی باشد. این مقدار هنگام ساخت لایسنس ثابت می‌شود.

آدرس ایمیل توصیه می‌شود: مودل کاربران را با آن شناسایی می‌کند و به طور پیش‌فرض، ایمیل جدید فقط پس از تأیید کاربر اعمال می‌شود.

تلفن همراه و تلفن توصیه نمی‌شوند، مگر این که کاربران نتوانند آن‌ها را آزادانه تغییر دهند؛ برای مثال وقتی روش ورود، کاربر را با همان شماره شناسایی می‌کند، یا آن فیلد در تنظیمات احراز هویت قفل شده است. در غیر این صورت کاربر می‌تواند پیش از دریافت لایسنس، شماره اشتباه یا شماره شخص دیگری را وارد کند و واترمارک دیگر او را مشخص نمی‌کند.

اگر دانشجو از فعالیت دیگری برای همین دوره اسپات‌پلیر لایسنس داشته باشد، همان لایسنس نمایش داده می‌شود و این تنظیم آن را تغییر نمی‌دهد.';
$string['watermarkfield_phone1'] = 'تلفن';
$string['watermarkfield_phone2'] = 'تلفن همراه';
$string['watermarktext'] = 'متن واترمارک';
$string['watermarkwarning'] = 'ویدیوهای این دوره دارای واترمارک‌های پیدا و پنهان هستند و هرگونه کپی یا انتشار آن‌ها قابل پیگیری است و پیگرد قانونی دارد.';
$string['webplayer'] = 'نمایش پخش‌کننده وب';
$string['webplayer_error'] = 'پخش‌کننده وب باز نشد. صفحه را دوباره بارگذاری کنید و دوباره تلاش کنید، یا از برنامه اسپات‌پلیر استفاده کنید.';
$string['webplayer_error_detail'] = 'پیام اسپات‌پلیر: {$a}';
$string['webplayer_heading'] = 'مشاهده در مرورگر';
$string['webplayer_help'] = 'پخش‌کننده وب اسپات‌پلیر در صفحه فعالیت نمایش داده شود تا دانشجو بتواند دوره را در مرورگر ببیند. فعال کردن لایسنس در مرورگر یکی از دستگاه‌های مجاز لایسنس را مصرف می‌کند. دانشجو همیشه می‌تواند از کلید لایسنس در برنامه‌های اسپات‌پلیر استفاده کند.';
$string['webplayer_open'] = 'باز کردن پخش‌کننده وب';
$string['webplayer_warning'] = 'باز کردن پخش‌کننده وب، لایسنس شما را در این مرورگر فعال می‌کند و یکی از دستگاه‌های مجاز لایسنس را مصرف می‌کند. پس از آن فقط در همین دستگاه و همین مرورگر می‌توانید دوره را در وب ببینید. اگر همه دستگاه‌های مجاز لایسنس شما قبلاً استفاده شده باشند (مثلاً با برنامه اسپات‌پلیر)، پخش‌کننده وب باز نمی‌شود.';
