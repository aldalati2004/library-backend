<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RegistrationCode extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'رمز تأكيد بريدك في المكتبة - '.now()->format('H:i:s'));
    }

    public function content(): Content
    {
        return new Content(htmlString: <<<HTML
            <div dir="rtl" lang="ar" style="font-family:Tahoma,Arial,sans-serif">
                <h2>تأكيد البريد الإلكتروني للمكتبة</h2>
                <p>أدخل الرمز التالي في التطبيق لإكمال التسجيل خلال 5 دقائق.</p>
                <p dir="ltr" style="font-size:28px;font-weight:bold;letter-spacing:5px;text-align:center">{$this->code}</p>
                <p>لا تشارك الرمز مع أحد. إذا لم تطلب التسجيل، تجاهل هذه الرسالة.</p>
            </div>
            HTML);
    }
}
