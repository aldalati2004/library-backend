# التحقق من الإيميل عند تسجيل حساب المكتبة

الإيميل اختياري. رقم الموبايل مطلوب متل قبل، وما في إرسال SMS أو WhatsApp بهالتعديل. الحسابات القديمة وتسجيل الدخول ما بيتغيروا. إذا غيّر المسؤول إيميل مستخدم، بتنمسح علامة التحقق السابقة. التحقق من البريد عند تعديل الملف الشخصي خارج نطاق هالتعديل.

## إعداد Laravel محلياً

استخدم حساب Gmail مخصص للمكتبة. فعّل [التحقق بخطوتين](https://myaccount.google.com/signinoptions/two-step-verification) وأنشئ [كلمة مرور تطبيق](https://myaccount.google.com/apppasswords) باسم University Library إذا الحساب بيدعمها. عدّل الحقول في ملف .env بمشروع المكتبة فقط. احذف أي MAIL_URL قديم إذا كان عم يتجاوز إعدادات SMTP. استبدل القيم التجريبية محلياً واحذف فراغات العرض من كلمة مرور التطبيق. لا تستخدم كلمة مرور الحساب العادية ولا تشارك ملف .env أو ترفعه على GitHub ولا تحط المفتاح بـ Flutter.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=replace-with-library-account@gmail.com
MAIL_PASSWORD=replace-with-app-password
MAIL_FROM_ADDRESS=replace-with-library-account@gmail.com
MAIL_FROM_NAME="University Library"
MAIL_TIMEOUT=15
```

الرمز بيستخدم smtp بشكل صريح لمنع تسجيل محتواه عبر log. حافظ على APP_KEY الحالي واستخدم Cache دائم بيدعم الأقفال مثل database أو redis. إذا كنت تستخدم database تأكد أن جدولي cache وcache_locks موجودين. ما في migration جديدة. شغّل من جذر مشروع المكتبة.

```powershell
php85 artisan config:clear
php85 artisan route:list --path=api/register
php85 artisan test --filter=RegistrationEmailOtpTest
```

الاختبارات بتستخدم Mail::fake وبتحتاج بيئة testing منفصلة. تأكد إن phpunit.xml بيحدد SQLite :memory: وما في متغيرات خارجية بتفرض قاعدة فعلية. لا تستخدم بيانات الإنتاج للاختبار. لتجربة وصول حقيقية استخدم بريد تاني إلك عبر Swagger أو Postman والطلبات التالية. لتحديث Swagger بعد التطبيق شغّل php85 artisan l5-swagger:generate إذا المشروع بيعتمد ملف مولّد.

## Flutter

استخدم POST /api/register مع Accept وContent-Type بقيمة application/json. ما في Bearer token بهالخطوة. ابعت الطلب لما المستخدم يضغط تسجيل فقط. لا تبعته عند كل حرف.

```json
{
    "first_name": "Rami",
    "last_name": "Test",
    "phone": "0912345678",
    "password": "Example123!",
    "password_confirmation": "Example123!",
    "email": "reader@example.org"
}
```

استخدم بيانات اختبار غير مسجلة وبريد حقيقي بتملكه بدل المثال. إذا حذفت email وotp أو خليت الإيميل فارغ بيرجع 201 وبيتم إنشاء حساب member بدون تأكيد بريد. إذا أرسلت إيميل صالح مع بقية الحقول بدون otp بيرجع HTTP 202 بعد قبول خادم البريد للإرسال. ما بينحفظ مستخدم قبل التأكيد.

```json
{ "verification_required": true, "expires_in": 300, "resend_after": 60 }
```

لما ترجع 202 افتح شاشة الرمز. احتفظ ببيانات الفورم مؤقتاً بالذاكرة فقط. ابعت نفس الطلب لنفس المسار مع otp كنص من 6 أرقام للحفاظ على الصفر بالبداية. مثال شكل الحقل فقط "otp": "012345". بعد 201 انتقل لتسجيل الدخول. الرد متل قبل فيه message وuser من دون access_token. لا تعتبر 202 نجاح تسجيل. إذا تغير البريد أو الموبايل اطلب رمز جديد. إعادة الإرسال بتتم بنفس الطلب من دون otp بعد 60 ثانية.

| HTTP | شو يعمل التطبيق                                                                          |
| ---- | ---------------------------------------------------------------------------------------- |
| 201  | الحساب اتسجل. انتقل لتسجيل الدخول.                                                       |
| 202  | اعرض إدخال الرمز والعد التنازلي.                                                         |
| 422  | اعرض أخطاء الحقول. errors.otp يعني الرمز غير صالح أو منتهي. بعد 5 أخطاء لازم رمز جديد.    |
| 429  | انتظر مدة Retry-After. الحد 5 طلبات إرسال للعنوان بالساعة و20 طلب تسجيل للـ IP بالدقيقة. |
| 503  | تعذر الإرسال أو حفظ طلب التحقق. أعد المحاولة لاحقاً.                                        |

تسجيل بريد جديد بيحتاج إصدار Flutter بيفهم 202. لا تحفظ كلمة المرور أو الكود بسجلات الطلبات. الإرسال متزامن ومناسب للاستخدام المحدود. إذا ما وصل البريد بعد 202 راجع Spam وحالة حساب الإرسال. نجاح SMTP ما بيضمن وصول الرسالة لصندوق الوارد.
