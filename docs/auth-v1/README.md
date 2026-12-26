# iLink · Authentication V1

[دليل التشغيل](../../README.md) · [بيئة Postman النموذجية](../../postman/iLink-Example.postman_environment.json)

الصور بتوثّق تجارب محلية سابقة. حجبنا بعض بيانات الحسابات قبل النشر. املأ كلمات المرور محليًا فقط، واستخدم قاعدة تجريبية منفصلة. نسبة HTML Check تخص الرسالة المصوّرة ونسخة Mailpit وقت الاختبار.

٢٤–٢٦ ديسمبر ٢٠٢٦ · ثماني مزايا و١٣ حالة رفض. نجح ٣٤ من ٣٤ اختبارًا آليًا مع ٣٨٢ تأكيدًا، حسب تقرير التشغيل على SQLite في الذاكرة. الصور من Postman وDBeaver وMailpit في بيئة التطوير المحلية. استخدمت التجارب أكثر من حساب تجريبي.

[دليل الفريق المصوّر](https://ilink-dev-guide-26.rollinggrape32.chatgpt.site/#features) · يتطلب صلاحية الدليل. الصور أدناه محلية داخل المستودع.

المسارات تحت `/api/v1/auth`. ابدأ بـ `GET /csrf`، واحتفظ بالكوكيز وأرسل `Accept: application/json` ورمز CSRF مع طلبات POST. استخدم بيانات تجريبية فقط.

| الميزة | الطلب | الحالة الأساسية |
|---|---|---|
| [إنشاء الحساب](#register) | `POST /register` | 201 |
| [توفر اسم المستخدم](#username) | `GET /username-availability` | 200 / 422 |
| [المستخدم الحالي](#me) | `GET /me` | 200 / 401 |
| [تسجيل الخروج](#logout) | `POST /logout` | 204 / 401 |
| [تسجيل الدخول](#login) | `POST /login` | 200 / 401 |
| [تذكّر الدخول](#remember) | `POST /login · remember=true` | 200 |
| [طلب استعادة كلمة المرور](#forgot) | `POST /forgot-password` | 202 |
| [إعادة تعيين كلمة المرور](#reset) | `POST /reset-password` | 204 / 422 |
| [البريد المحلي وتصميم Violet](#mail) | `Mailpit · SMTP 1025` | 94% |

<a id="register"></a>

## إنشاء الحساب

`POST /register` · 201

حقول الطلب — `first_name, last_name, username, email, password, password_confirmation, birth_date, gender, accept_terms, terms_version, privacy_version`

ابدأ بتهيئة الجلسة ثم افحص الاسم. أرسل بيانات الحساب مع تأكيد كلمة المرور وقبول الشروط وإصداري الشروط والخصوصية المعروضين. أنشأ التسجيل حسابًا وجلسة، وسجّل الموافقة. اختبرنا تكرار التسجيل في نفس الجلسة، ثم أخطاء الحقول والإصدارات والاسم بعد الخروج.

<details>
<summary>تهيئة الجلسة وCSRF قبل أول طلب كتابة · 204</summary>

![تهيئة الجلسة وCSRF قبل أول طلب كتابة · 204](screenshots/70.webp)

</details>

<details>
<summary>التسجيل والدخول التلقائي · 201 · نجحت ٥ فحوص</summary>

![التسجيل والدخول التلقائي · 201 · نجحت ٥ فحوص](screenshots/67.webp)

</details>

<details>
<summary>سجل الحساب في users</summary>

![سجل الحساب في users](screenshots/64.webp)

</details>

<details>
<summary>ربط الموافقة بالحساب وإصداري الوثيقتين في user_agreements</summary>

![ربط الموافقة بالحساب وإصداري الوثيقتين في user_agreements](screenshots/65.webp)

</details>

<details>
<summary>رفض تسجيل حساب آخر في الجلسة نفسها · 409</summary>

![رفض تسجيل حساب آخر في الجلسة نفسها · 409](screenshots/61.webp)

</details>

<details>
<summary>حقول غير صالحة وإرسال status من العميل · 422</summary>

![حقول غير صالحة وإرسال status من العميل · 422](screenshots/35.webp)

</details>

<details>
<summary>إصدار شروط قديم مع قبول الشروط · 409</summary>

![إصدار شروط قديم مع قبول الشروط · 409](screenshots/34.webp)

</details>

<details>
<summary>اسم مستخدم مكرر · 422 مع خطأ username</summary>

![اسم مستخدم مكرر · 422 مع خطأ username](screenshots/33.webp)

</details>


<a id="username"></a>

## توفر اسم المستخدم

`GET /username-availability` · 200 / 422

مرّر username في الاستعلام. نجاح الفحص يعني أن السيرفر قدر يقيّم الاسم. اقرأ data.available لتحديد التوفر. الاسم غير الصالح يرجع خطأ في الحقل نفسه. الفحص لا يحجز الاسم، والتسجيل يفحصه مرة أخرى.

<details>
<summary>اسم متاح · 200 مع true</summary>

![اسم متاح · 200 مع true](screenshots/69.webp)

</details>

<details>
<summary>اسم محجوز admin · 200 مع false</summary>

![اسم محجوز admin · 200 مع false](screenshots/39.webp)

</details>

<details>
<summary>اسم مسجّل بالفعل · 200 مع false</summary>

![اسم مسجّل بالفعل · 200 مع false](screenshots/38.webp)

</details>

<details>
<summary>نقطتان متتاليتان في bad..name · 422</summary>

![نقطتان متتاليتان في bad..name · 422](screenshots/37.webp)

</details>


<a id="me"></a>

## المستخدم الحالي

`GET /me` · 200 / 401

أرسل كوكي الجلسة دون معرّف في الطلب. راجع data.user وحقول public_id والاسم وusername وemail_verified. ظهرت قيمة التحقق false للحساب التجريبي. أعدنا الفحص بعد الخروج للتأكد من انتهاء الوصول.

<details>
<summary>الجلسة صالحة · 200 ونجحت ٤ فحوص</summary>

![الجلسة صالحة · 200 ونجحت ٤ فحوص](screenshots/51.webp)

</details>

<details>
<summary>انتهت الجلسة · 401 مع رسالة Unauthorized</summary>

![انتهت الجلسة · 401 مع رسالة Unauthorized](screenshots/41.webp)

</details>


<a id="logout"></a>

## تسجيل الخروج

`POST /logout` · 204 / 401

مع جلسة نشطة ورمز CSRF صالح يرجع الخروج ردًا فارغًا. بعد الخروج افحص /me. اختبرنا الخروج مرة أخرى دون جلسة مصادقة مع الاحتفاظ بتهيئة CSRF.

<details>
<summary>خروج بعد الدخول باسم المستخدم · 204</summary>

![خروج بعد الدخول باسم المستخدم · 204](screenshots/50.webp)

</details>

<details>
<summary>خروج بعد التذكّر · 204</summary>

![خروج بعد التذكّر · 204](screenshots/42.webp)

</details>

<details>
<summary>خروج دون جلسة مصادقة · 401</summary>

![خروج دون جلسة مصادقة · 401](screenshots/29.webp)

</details>


<a id="login"></a>

## تسجيل الدخول

`POST /login` · 200 / 401

حقول الطلب — `identifier, password, remember (optional)`

أرسل identifier باسم المستخدم أو البريد مع password. غياب remember يعني عدم طلب التذكّر. استخدم قيمة منطقية عند إرساله. راجع حالة HTTP ونتيجة فحوص Postman معًا، فالرفض هو المطلوب في الحالات السلبية.

<details>
<summary>دخول باسم المستخدم دون تذكّر · 200</summary>

![دخول باسم المستخدم دون تذكّر · 200](screenshots/54.webp)

</details>

<details>
<summary>دخول بالبريد مع التذكّر · 200</summary>

![دخول بالبريد مع التذكّر · 200](screenshots/48.webp)

</details>

<details>
<summary>كلمة مرور خاطئة · 401 برسالة عامة</summary>

![كلمة مرور خاطئة · 401 برسالة عامة](screenshots/32.webp)

</details>

<details>
<summary>تمرير remember كنص · 422</summary>

![تمرير remember كنص · 422](screenshots/31.webp)

</details>

<details>
<summary>رمز CSRF غير مطابق · 419</summary>

![رمز CSRF غير مطابق · 419](screenshots/30.webp)

</details>


<a id="remember"></a>

## تذكّر الدخول

`POST /login · remember=true` · 200

قارنّا الحساب مع التذكّر وبدونه. بعد ظهور كوكي remember_web حذفنا ilink-session وحدها ثم طلبنا /me. رجعت بيانات نفس الحساب. وجود قيمة في العمود وحده لا يكفي لإثبات استعادة الجلسة.

<details>
<summary>قبل التذكّر · has_remember_token = 0</summary>

![قبل التذكّر · has_remember_token = 0](screenshots/49.webp)

</details>

<details>
<summary>بعد تفعيل التذكّر · has_remember_token = 1</summary>

![بعد تفعيل التذكّر · has_remember_token = 1](screenshots/47.webp)

</details>

<details>
<summary>قبل حذف كوكي الجلسة · ثلاث كوكيز</summary>

![قبل حذف كوكي الجلسة · ثلاث كوكيز](screenshots/46.webp)

</details>

<details>
<summary>بقاء XSRF-TOKEN وكوكي التذكّر بعد حذف الجلسة</summary>

![بقاء XSRF-TOKEN وكوكي التذكّر بعد حذف الجلسة](screenshots/44.webp)

</details>

<details>
<summary>استعادة الحساب عند طلب /me · 200</summary>

![استعادة الحساب عند طلب /me · 200](screenshots/43.webp)

</details>


<a id="forgot"></a>

## طلب استعادة كلمة المرور

`POST /forgot-password` · 202

حقول الطلب — `email`

أرسل بريد حساب الاختبار. الرد العام 202 يؤكد قبول الطلب فقط. في المحاولة الأولى لم يظهر سجل، فراجعنا البريد وحالة الحساب وإعدادات الإرسال. بعد تجهيز Mailpit تحققنا من إنشاء السجل ووصول البريد الفعلي. لا يمكن عزل سبب غياب السجل الأول من الصور وحدها.

<details>
<summary>بريد بصيغة غير صالحة · 422 على email</summary>

![بريد بصيغة غير صالحة · 422 على email](screenshots/28.webp)

</details>

<details>
<summary>طلب الاستعادة الأولي · نجحت فحوص Postman الأربعة</summary>

![طلب الاستعادة الأولي · نجحت فحوص Postman الأربعة](screenshots/25.webp)

</details>

<details>
<summary>قبول الطلب بالرد العام · 202</summary>

![قبول الطلب بالرد العام · 202](screenshots/22.webp)

</details>

<details>
<summary>في المحاولة الأولى لم يظهر سجل في password_reset_tokens</summary>

![في المحاولة الأولى لم يظهر سجل في password_reset_tokens](screenshots/24.webp)

</details>

<details>
<summary>الحساب نشط وغير محذوف وبريده غير موثّق</summary>

![الحساب نشط وغير محذوف وبريده غير موثّق](screenshots/23.webp)

</details>

<details>
<summary>بعد تجهيز البريد ظهر سجل ووقت إصدار دون عرض قيمة الرمز</summary>

![بعد تجهيز البريد ظهر سجل ووقت إصدار دون عرض قيمة الرمز](screenshots/17.webp)

</details>

<details>
<summary>طلب الاستعادة بعد تركيب Violet V2 · 202 و٤ فحوص ناجحة</summary>

![طلب الاستعادة بعد تركيب Violet V2 · 202 و٤ فحوص ناجحة](screenshots/10.webp)

</details>

<details>
<summary>وصول رسالة الحساب التجريبي إلى Mailpit بالقالب المعتمد</summary>

![وصول رسالة الحساب التجريبي إلى Mailpit بالقالب المعتمد](screenshots/11.webp)

</details>


<a id="reset"></a>

## إعادة تعيين كلمة المرور

`POST /reset-password` · 204 / 422

حقول الطلب — `email, token, password, password_confirmation`

انسخ قيمة token وحدها من أحدث رسالة للحساب التجريبي، وتوقف قبل &email=. ضعها في reset_token. يستخدم password وpassword_confirmation نفس json_new_password. لا تحتاج كلمة المرور القديمة. بعد نجاح الطلب حدّث password محليًا قبل تجربة الدخول. مدة الصلاحية المضبوطة ٣٠ دقيقة.

<details>
<summary>رمز وهمي · 422 مع errors فارغ</summary>

![رمز وهمي · 422 مع errors فارغ](screenshots/27.webp)

</details>

<details>
<summary>التأكيد لا يطابق كلمة المرور · 422</summary>

![التأكيد لا يطابق كلمة المرور · 422](screenshots/26.webp)

</details>

<details>
<summary>المحاولة الأولى أظهرت خطأ في password</summary>

![المحاولة الأولى أظهرت خطأ في password](screenshots/9.webp)

</details>

<details>
<summary>بعد تصحيح الحقل ظهر 422 عام. كانت قيمة الرمز تحتوي جزءًا من عنوان الرابط</summary>

![بعد تصحيح الحقل ظهر 422 عام. كانت قيمة الرمز تحتوي جزءًا من عنوان الرابط](screenshots/8.webp)

</details>

<details>
<summary>بعد نسخ الرمز وحده · 204 ونجحت ٣ فحوص</summary>

![بعد نسخ الرمز وحده · 204 ونجحت ٣ فحوص](screenshots/6.webp)

</details>

<details>
<summary>بعد النجاح لم يبق سجل استعادة للبريد في MySQL</summary>

![بعد النجاح لم يبق سجل استعادة للبريد في MySQL](screenshots/5.webp)

</details>

<details>
<summary>نجاح الدخول بعد إعادة التعيين · 200</summary>

![نجاح الدخول بعد إعادة التعيين · 200](screenshots/4.webp)

</details>

<details>
<summary>جسم الطلب يربط كلمة المرور والتأكيد بنفس متغير Postman</summary>

![جسم الطلب يربط كلمة المرور والتأكيد بنفس متغير Postman](screenshots/3.webp)

</details>

<details>
<summary>ظهور 204 في الشاشة مجددًا لا يثبت وصول طلب ثانٍ. راجع التشخيص أدناه</summary>

![ظهور 204 في الشاشة مجددًا لا يثبت وصول طلب ثانٍ. راجع التشخيص أدناه](screenshots/1.webp)

</details>

### تفسير ظهور 204 مرتين

بعد النجاح يمسح سكربت Postman قيمة `reset_token`. عند غيابها يستدعي سكربت ما قبل الإرسال `pm.execution.skipRequest()`. محاكاة السكربتات أكدت التخطي. قد تكون النتيجة القديمة بقيت ظاهرة، ولا يوجد سجل للشبكة يحسم ما حدث في الجلسة الأصلية. لا تخلط بين رد `GET /csrf` ورد `POST /reset-password`.

حسب تقرير اختبار `tests/Feature/AuthTest.php` على SQLite في الذاكرة، نجح الطلب الأول ثم حُذف الرمز. بعد الدخول والخروج رفض الخادم إعادة استخدام الرمز بكلمة مختلفة برمز 422. لم تتغير بصمة كلمة المرور، وفشل الدخول بالقيمة الثانية 401 ونجح بالأولى 200. أُرسل إشعار واحد فقط. في اختبار منفصل حاكى الفريق فشل حذف الرمز، فرجع 500 وتراجع تغيير كلمة المرور وبقي الرمز صالحًا دون إشعار نجاح.

لم يتغير منطق المصادقة في معالجة هذا الالتباس. أضاف الفريق اختبارين وثبّت ساعة اختبار حد السن عند الظهر لتجنب عبور منتصف الليل. ما زال مطلوبًا تأكيد السيناريو على MySQL معزولة، ومقارنة X-Request-ID لطلبين فعليين دون نشر قيم الرموز.


<a id="mail"></a>

## البريد المحلي وتصميم Violet

`Mailpit · SMTP 1025` · 94%

انتقل الإرسال المحلي من log إلى smtp على 127.0.0.1:1025 مع QUEUE_CONNECTION=sync وFRONTEND_URL=http://127.0.0.1:8000. اختُبر إرسال رسالة عادية واستمرارها بعد إعادة التشغيل ثم إرسال استعادة. واجهة Mailpit على المنفذ 8025. لا يوجد إرسال خارجي في هذه التجربة.

### تفاصيل الدمج

القالب العربي RTL في `resources/views/emails/auth/reset.blade.php` ومعه `reset-text.blade.php`. ضُمّن شعار `ilink.jpg` والقفل المتحرك `lock.gif` من `resources/images` باستخدام CID مستقل لكل صورة. تم الربط في `AppServiceProvider.php`. تحقّق `ResetPasswordMailTest.php` من الرسالة والرابط والصلاحية ضمن 12 تأكيدًا حسب تقرير الدمج.

تحسّن عرض الزر وتباعد النص في V2. انخفض GIF من 122,831 إلى 100,175 بايت مع بقاء 61 إطارًا، وحجم الرسالة المعروضة من 266.7 إلى 237.1 كيلوبايت. النسبة تقدير لدعم تنسيقات البريد. لم يُختبر العرض الحقيقي على كل إصدارات Outlook وGmail وApple Mail.

### تشغيل محلي من جذر المشروع

```powershell
.\ilink.cmd db-start
.\ilink.cmd mail-start
.\ilink.cmd mail-status
.\ilink.cmd artisan serve
```

تعمل أوامر البريد عبر `scripts/mailpit.ps1`. نسخة Mailpit المحلية v1.35.1 تعمل في الخلفية. ملفاتها تحت `.local/mailpit/` وتخزينها منفصل عن MySQL. افتح http://127.0.0.1:8025 ثم اختر الرسالة وتبويب HTML أو Text أو HTML Check. لإيقاف الخدمات اضغط Ctrl+C ثم شغّل `.\ilink.cmd mail-stop` و`.\ilink.cmd db-stop`.

<details>
<summary>التحقق من وصول رسالة الاختبار ثم بريد الاستعادة الأول</summary>

![التحقق من وصول رسالة الاختبار ثم بريد الاستعادة الأول](screenshots/16.webp)

</details>

<details>
<summary>القالب الأصلي · 48.09% دعم كامل من 187 اختبارًا</summary>

![القالب الأصلي · 48.09% دعم كامل من 187 اختبارًا](screenshots/15.webp)

</details>

<details>
<summary>Violet · 92.44% كامل و6.43% جزئي و1.13% غير مدعوم من 186 اختبارًا</summary>

![Violet · 92.44% كامل و6.43% جزئي و1.13% غير مدعوم من 186 اختبارًا](screenshots/14.webp)

</details>

<details>
<summary>Violet V2 · مؤشر HTML Check يعرض 94% بالتقريب</summary>

![Violet V2 · مؤشر HTML Check يعرض 94% بالتقريب](screenshots/12.webp)

</details>
