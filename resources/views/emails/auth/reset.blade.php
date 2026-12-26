<!doctype html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>إعادة تعيين كلمة المرور | iLink</title></head>
<body style="margin:0;background-color:#05030e">
<div style="display:none;mso-hide:all;font-size:1px;line-height:1px;color:#05030e">اختار كلمة مرور جديدة لحسابك على iLink خلال {{ $minutes }} دقيقة.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#05030e"><tr><td align="center" style="padding:24px 8px">
<!--[if mso]><table role="presentation" width="520" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#0c071a" style="max-width:520px;border:1px solid #372354;border-radius:24px">
<tr><td align="center"><img src="{{ $message->embed(resource_path('images/ilink.jpg')) }}" width="520" alt="iLink" style="display:block;width:100%;max-width:520px;height:auto;border:0;border-radius:23px 23px 0 0;color:#f7efff;font-weight:bold;font-size:28px;font-family:Arial,sans-serif"></td></tr>
<tr><td align="center"><img src="{{ $message->embed(resource_path('images/lock.gif')) }}" width="288" alt="" style="display:block;width:100%;max-width:288px;height:auto;border:0"></td></tr>
<tr><td dir="rtl" align="center" style="padding:10px 24px 30px;font-family:Tahoma,Arial,sans-serif;color:#f9f5ff">
<h1 style="font-size:26px;mso-line-height-rule:exactly;line-height:38px;margin:0 0 10px">نسيت كلمة المرور؟</h1>
<table role="presentation" width="100%" align="center" border="0" cellpadding="0" cellspacing="0" style="max-width:340px"><tr><td dir="rtl" align="center" style="padding-bottom:24px;font-family:Tahoma,Arial,sans-serif;font-size:16px;mso-line-height-rule:exactly;line-height:28px;color:#d6cbe9">وصلنا طلب لتغيير كلمة مرور حسابك على <b dir="ltr">iLink</b>.<br>لو إنت اللي طلبت التغيير، اختار كلمة مرور جديدة.</td></tr></table>
<table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="#7925d5" align="center" height="52" valign="middle" style="border-radius:28px;mso-padding-alt:0 34px">
<a href="{{ $resetUrl }}" style="display:inline-block;padding:14px 34px;color:#ffffff;font-weight:bold;font-size:17px;mso-line-height-rule:exactly;line-height:24px;font-family:Tahoma,Arial,sans-serif;text-decoration:none">تغيير كلمة المرور</a></td></tr></table>
<p style="color:#bbaecf;font-size:14px;mso-line-height-rule:exactly;line-height:24px;margin:14px 0 26px">الرابط صالح لمدة <strong style="color:#d598ff">{{ $minutes }} دقيقة</strong> ويُستخدم مرة واحدة.</p>
<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0"><tr><td align="center" dir="rtl" style="font-family:Tahoma,Arial,sans-serif;border-top:1px solid #33204d;padding-top:20px;margin:0;color:#bbaecf;font-size:14px;mso-line-height-rule:exactly;line-height:24px">لو ما طلبتش التغيير، تجاهل الرسالة.<br>كلمة مرورك هتفضل زي ما هي.</td></tr></table>
</td></tr></table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table></body></html>
